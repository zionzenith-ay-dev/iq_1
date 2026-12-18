<?php
/**
 * IQSkool — Family & school group plans (PL-080): the builder in the right sidebar of /pricing-v2. Each student in the
 * group gets their own plan (Pro, Elite or Genius) priced for their class category, plus any add-ons (a TechKids
 * course, a Resource Hub item). A group discount by size applies to the plans (bil_group_discounts; add-ons keep
 * their price). The group is saved (bil_group_plans, …_members, …_addons) and reviewed at /group-plan?t=<token>.
 * Paying: a family links each row to one of their children, then pays online (Paystack or Flutterwave) through a
 * normal invoice — one plan line and one line per add-on per child, so the usual fulfilment grants access — or by
 * direct USD transfer (Grey or Cleva) to an account finance entered (bil_transfer_accounts), which finance confirms
 * with the bank reference (finance_invoice_mark_paid). A school asks for a quote; finance invoices it.
 * Spec: docs/billing.md §1c · Step 0.9
 */
declare(strict_types=1);

const GP_KINDS = ['family', 'school'];
const GP_TIERS = ['pro', 'elite', 'genius'];
/** Most students in one group from the builder (a bigger school sends its roster for a quote). */
const GP_MAX_MEMBERS = ['family' => 8, 'school' => 60];
const GP_PAY_ONLINE = ['paystack', 'flutterwave'];
const GP_PAY_TRANSFER = ['usd_grey' => 'grey', 'usd_cleva' => 'cleva'];

/** The group discount (basis points) for a group of $n students. */
function gp_discount_bps(string $kind, int $n): int
{
    return (int) (db_one('SELECT discount_bps FROM bil_group_discounts WHERE kind = ? AND min_learners <= ? ORDER BY min_learners DESC LIMIT 1', [$kind, $n])['discount_bps'] ?? 0);
}

/** Group discount tiers for the builder's help text: kind => [[min, bps], …]. */
function gp_discount_tiers(): array
{
    $out = ['family' => [], 'school' => []];
    foreach (db_all('SELECT kind, min_learners, discount_bps FROM bil_group_discounts ORDER BY kind, min_learners') as $r) {
        $out[$r['kind']][] = [(int) $r['min_learners'], (int) $r['discount_bps']];
    }
    return $out;
}

/**
 * Price a group from the builder's form. $in: kind, term, members: list of [name, level, tier, techkids, resource].
 * Rows without a name are skipped.
 * @return array{ok:bool, error?:string, kind?:string, term?:int, members?:list<array>, subtotal?:int, discount_bps?:int, discount?:int, addons_total?:int, total?:int}
 */
function gp_build(array $in): array
{
    $kind = in_array($in['kind'] ?? '', GP_KINDS, true) ? (string) $in['kind'] : 'family';
    $term = (int) ($in['term'] ?? 3);
    if (!in_array($term, billing_terms(), true)) {
        return ['ok' => false, 'error' => t('billing.bad_term')];
    }
    $courses = cart_course_catalogue();
    $resources = array_column(site_safe(fn () => rh_catalogue(), []), null, 'slug');
    $rows = [];
    foreach (array_values((array) ($in['members'] ?? [])) as $m) {
        $m = (array) $m;
        $name = trim(preg_replace('/\s+/', ' ', (string) ($m['name'] ?? '')) ?? '');
        if ($name === '') {
            continue;
        }
        if (mb_strlen($name) > 80) {
            return ['ok' => false, 'error' => t('pricingv2.err_name')];
        }
        $level = sm_level_param($m['level'] ?? null);
        $tier = in_array($m['tier'] ?? '', GP_TIERS, true) ? (string) $m['tier'] : null;
        if ($level === null || $tier === null) {
            return ['ok' => false, 'error' => t('pricingv2.err_row', ['name' => $name])];
        }
        $price = billing_price("plan.$tier", $term, $level);
        if ($price === null) {
            return ['ok' => false, 'error' => t('billing.not_for_sale')];
        }
        $addons = [];
        $tk = (string) ($m['techkids'] ?? '');
        if ($tk !== '') {
            if (!isset($courses[$tk])) {
                return ['ok' => false, 'error' => t('billing.not_for_sale')];
            }
            $addons[] = ['kind' => 'techkids', 'ref' => $tk, 'title' => (string) $courses[$tk]['title'], 'amount' => (int) $courses[$tk]['fee_minor']];
        }
        $rs = (string) ($m['resource'] ?? '');
        if ($rs !== '') {
            if (!isset($resources[$rs]) || (int) ($resources[$rs]['price_minor'] ?? 0) <= 0) {
                return ['ok' => false, 'error' => t('billing.not_for_sale')];
            }
            $addons[] = ['kind' => 'resource', 'ref' => $rs, 'title' => (string) $resources[$rs]['title'], 'amount' => (int) $resources[$rs]['price_minor']];
        }
        $rows[] = ['name' => $name, 'level' => $level, 'tier' => $tier, 'price_id' => (string) $price['price_id'], 'list' => (int) $price['amount_minor'], 'addons' => $addons];
    }
    $max = GP_MAX_MEMBERS[$kind];
    $min = $kind === 'family' ? 2 : 1;
    if (count($rows) < $min || count($rows) > $max) {
        return ['ok' => false, 'error' => t('pricingv2.err_count', ['min' => $min, 'max' => $max])];
    }
    $bps = gp_discount_bps($kind, count($rows));
    $subtotal = 0;
    $discount = 0;
    $addonsTotal = 0;
    foreach ($rows as &$r) {
        $off = intdiv($r['list'] * $bps, 10000);
        $r['amount'] = $r['list'] - $off;
        $subtotal += $r['list'];
        $discount += $off;
        $addonsTotal += array_sum(array_column($r['addons'], 'amount'));
    }
    unset($r);
    return ['ok' => true, 'kind' => $kind, 'term' => $term, 'members' => $rows, 'subtotal' => $subtotal, 'discount_bps' => $bps, 'discount' => $discount,
            'addons_total' => $addonsTotal, 'total' => $subtotal - $discount + $addonsTotal];
}

/** Save a built group as a draft; the browser keeps its token in the session. Returns the token. */
function gp_save(array $built, ?array $user, string $schoolName = ''): string
{
    $id = uuid7();
    $token = bin2hex(random_bytes(16));
    db_tx(function () use ($built, $user, $id, $token, $schoolName): void {
        db_exec('INSERT INTO bil_group_plans (id, token, kind, buyer_user_id, school_name, term_months, subtotal_minor, discount_bps, discount_minor, total_minor, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'draft\')',
            [$id, $token, $built['kind'], $user['id'] ?? null, $schoolName !== '' ? mb_substr($schoolName, 0, 160) : null, $built['term'], $built['subtotal'], $built['discount_bps'],
             $built['discount'], $built['total']]);
        foreach ($built['members'] as $i => $m) {
            $mid = uuid7();
            db_exec('INSERT INTO bil_group_plan_members (id, group_plan_id, position, student_name, level_code, tier, price_id, list_amount_minor, amount_minor)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$mid, $id, $i + 1, $m['name'], $m['level'], $m['tier'], $m['price_id'], $m['list'], $m['amount']]);
            foreach ($m['addons'] as $a) {
                db_exec('INSERT INTO bil_group_plan_addons (id, member_id, kind, ref, title, amount_minor) VALUES (?, ?, ?, ?, ?, ?)',
                    [uuid7(), $mid, $a['kind'], $a['ref'], mb_substr($a['title'], 0, 200), $a['amount']]);
            }
        }
    });
    session_boot();
    $_SESSION['gp_tokens'] = array_slice(array_merge([$token], (array) ($_SESSION['gp_tokens'] ?? [])), 0, 10);
    audit('billing.group_plan_built', $user ? 'user' : 'system', $user['id'] ?? null, 'group_plan', $id, ['kind' => $built['kind'], 'members' => count($built['members']), 'total' => $built['total']]);
    return $token;
}

/** A group plan with its members and add-ons, or null. */
function gp_load(string $token): ?array
{
    if (!preg_match('/^[0-9a-f]{32}$/', $token)) {
        return null;
    }
    $g = db_one('SELECT * FROM bil_group_plans WHERE token = ?', [$token]);
    if ($g === null) {
        return null;
    }
    $g['members'] = db_all('SELECT * FROM bil_group_plan_members WHERE group_plan_id = ? ORDER BY position', [$g['id']]);
    $addons = db_all('SELECT a.* FROM bil_group_plan_addons a JOIN bil_group_plan_members m ON m.id = a.member_id WHERE m.group_plan_id = ? ORDER BY a.created_at', [$g['id']]);
    foreach ($g['members'] as &$m) {
        $m['addons'] = array_values(array_filter($addons, fn ($a) => $a['member_id'] === $m['id']));
    }
    unset($m);
    return $g;
}

/** May this visitor see the group plan? The browser that built it, or the signed-in buyer. */
function gp_can_view(array $g, ?array $user): bool
{
    return in_array($g['token'], (array) ($_SESSION['gp_tokens'] ?? []), true) || ($user !== null && $g['buyer_user_id'] === $user['id']);
}

/**
 * Invoice lines for paying a family group plan: each row must be linked to one of the buyer's children.
 * @param array<string,string> $links member id => learner id
 * @return array{ok:bool, error?:string, lines?:list<array>}
 */
function gp_quote_lines(array $user, array $g, array $links): array
{
    if ($g['kind'] !== 'family' || !in_array($g['status'], ['draft', 'pending_payment'], true)) {
        return ['ok' => false, 'error' => t('billing.not_for_sale')];
    }
    $seen = [];
    $lines = [];
    foreach ($g['members'] as $m) {
        $lid = (string) ($links[$m['id']] ?? '');
        if ($lid === '' || isset($seen[$lid])) {
            return ['ok' => false, 'error' => t('pricingv2.err_link', ['name' => $m['student_name']])];
        }
        if (!billing_can_pay_for($user, $lid)) {
            return ['ok' => false, 'error' => t('billing.not_your_child')];
        }
        $seen[$lid] = true;
        $child = billing_learner_name($lid);
        $lines[] = ['description' => t('billing.plan_line', ['plan' => ucfirst((string) $m['tier']), 'months' => (int) $g['term_months']]) . ' · ' . t("pricingv2.level_names.{$m['level_code']}") . ' — ' . $child,
                    'price_id' => $m['price_id'], 'quantity' => 1, 'unit' => (int) $m['amount_minor'], 'item_type' => 'plan', 'item_ref' => 'plan.' . $m['tier'],
                    'learner_id' => $lid, 'term_months' => (int) $g['term_months']];
        foreach ($m['addons'] as $a) {
            if ($a['kind'] === 'techkids' && techkids_owned($lid, (string) $a['ref'])) {
                return ['ok' => false, 'error' => t('billing.course_owned', ['course' => $a['title'], 'name' => $child])];
            }
            $lines[] = ['description' => ($a['kind'] === 'techkids' ? t('billing.techkids_line', ['course' => $a['title']]) : t('billing.resource_line_once', ['item' => $a['title']])) . ' — ' . $child,
                        'price_id' => null, 'quantity' => 1, 'unit' => (int) $a['amount_minor'], 'item_type' => $a['kind'], 'item_ref' => $a['ref'], 'learner_id' => $lid, 'term_months' => null];
        }
    }
    return ['ok' => true, 'lines' => $lines];
}

/** Keep the chosen children on the rows (the plan's class category goes on each child's profile once paid). */
function gp_link_members(array $g, array $links): void
{
    foreach ($g['members'] as $m) {
        if (isset($links[$m['id']])) {
            db_exec('UPDATE bil_group_plan_members SET learner_id = ? WHERE id = ?', [$links[$m['id']], $m['id']]);
        }
    }
}

/** Active direct-transfer accounts for a method (usd_grey → grey, usd_cleva → cleva). */
function gp_transfer_account(string $method): ?array
{
    $provider = GP_PAY_TRANSFER[$method] ?? null;
    return $provider === null ? null : db_one('SELECT * FROM bil_transfer_accounts WHERE provider = ? AND active = 1 ORDER BY created_at DESC LIMIT 1', [$provider]);
}

/** The transfer account and invoice number shown on a group's review page. @return array{0:?array, 1:?array} */
function gp_payment_refs(array $g): array
{
    return [
        !empty($g['transfer_account_id']) ? db_one('SELECT * FROM bil_transfer_accounts WHERE id = ?', [$g['transfer_account_id']]) : null,
        !empty($g['invoice_id']) ? db_one('SELECT number FROM bil_invoices WHERE id = ?', [$g['invoice_id']]) : null,
    ];
}

/** Which payment methods are open now: online providers with a key, and USD transfers with an account entered. */
function gp_pay_methods(): array
{
    $out = [];
    foreach (GP_PAY_ONLINE as $p) {
        if (payment_mode($p) !== 'off') {
            $out[] = $p;
        }
    }
    foreach (array_keys(GP_PAY_TRANSFER) as $m) {
        if (gp_transfer_account($m) !== null) {
            $out[] = $m;
        }
    }
    return $out;
}

/** The USD amount (cents) for a naira amount at the site's display rate, rounded up to the next dollar. */
function gp_usd_quote(int $ngnMinor): array
{
    $rate = (float) (display_currencies()['USD'][1] ?? 0);
    if ($rate <= 0) {
        return ['ok' => false];
    }
    $usdCents = (int) (ceil($ngnMinor / 100 / $rate) * 100);
    return ['ok' => true, 'amount' => $usdCents, 'rate' => $rate];
}

/**
 * Pay a family group plan. Online: an invoice and the provider's hosted page (returns redirect). USD transfer: an
 * open invoice that finance confirms; the group waits for the transfer (returns ok with no redirect).
 * @return array{ok:bool, error?:string, redirect?:string}
 */
function gp_checkout(array $user, array $g, array $links, string $method): array
{
    if (!empty($user['is_child'])) {
        return ['ok' => false, 'error' => t('billing.ask_parent')];
    }
    if (!in_array($method, gp_pay_methods(), true)) {
        return ['ok' => false, 'error' => t('pricingv2.err_method')];
    }
    $q = gp_quote_lines($user, $g, $links);
    if (!$q['ok']) {
        return $q;
    }
    gp_link_members($g, $links);
    db_exec('UPDATE bil_group_plans SET buyer_user_id = ? WHERE id = ?', [$user['id'], $g['id']]);
    if (in_array($method, GP_PAY_ONLINE, true)) {
        $r = checkout_create($user, ['type' => 'group', 'token' => $g['token'], 'links' => $links, 'provider' => $method]);
        if ($r['ok']) {
            $inv = db_one('SELECT id FROM bil_invoices WHERE checkout_ref = ?', [$r['reference']]);
            db_exec("UPDATE bil_group_plans SET status = 'pending_payment', pay_method = ?, invoice_id = ?, pay_currency = 'NGN', pay_amount_minor = total_minor WHERE id = ?",
                [$method, $inv['id'] ?? null, $g['id']]);
        }
        return $r;
    }
    $account = gp_transfer_account($method);
    $usd = gp_usd_quote((int) $g['total_minor']);
    if ($account === null || !$usd['ok']) {
        return ['ok' => false, 'error' => t('pricingv2.err_method')];
    }
    $total = array_sum(array_map(fn ($l) => $l['unit'] * $l['quantity'], $q['lines']));
    $org = db_one('SELECT org_id FROM prf_learner_profiles WHERE id = ?', [$q['lines'][0]['learner_id']])['org_id'] ?? child_household_for($user['id']);
    $invoiceId = uuid7();
    $reference = 'iqs_' . bin2hex(random_bytes(10));
    $number = config('payments.invoice_prefix') . '-' . gmdate('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    db_tx(function () use ($invoiceId, $org, $user, $number, $reference, $q, $total, $method, $g, $account, $usd): void {
        db_exec('INSERT INTO bil_customers (org_id, billing_email, billing_name) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE billing_email = VALUES(billing_email)', [$org, $user['email'], $user['name']]);
        $vat = billing_vat_included($total);
        db_exec("INSERT INTO bil_invoices (id, org_id, buyer_user_id, number, status, currency, subtotal_minor, tax_minor, total_minor, checkout_ref, issued_at, due_at)
                 VALUES (?, ?, ?, ?, 'open', 'NGN', ?, ?, ?, ?, UTC_TIMESTAMP(3), UTC_TIMESTAMP(3) + INTERVAL 7 DAY)", [$invoiceId, $org, $user['id'], $number, $total - $vat, $vat, $total, $reference]);
        foreach ($q['lines'] as $l) {
            db_exec('INSERT INTO bil_invoice_lines (id, invoice_id, description, item_type, item_ref, learner_id, term_months, price_id, quantity, unit_amount_minor, amount_minor)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [uuid7(), $invoiceId, mb_substr($l['description'], 0, 200), $l['item_type'], $l['item_ref'], $l['learner_id'],
                     $l['term_months'], $l['price_id'], $l['quantity'], $l['unit'], $l['unit'] * $l['quantity']]);
        }
        // provider 'invoice' = confirmed by finance with the bank reference (finance_invoice_mark_paid); method says which USD account.
        db_exec("INSERT INTO bil_payments (id, org_id, invoice_id, provider, provider_ref, method, amount_minor, currency, status) VALUES (?, ?, ?, 'invoice', ?, ?, ?, 'NGN', 'pending')",
            [uuid7(), $org, $invoiceId, $reference, $method, $total]);
        db_exec("UPDATE bil_group_plans SET status = 'awaiting_transfer', pay_method = ?, invoice_id = ?, pay_currency = 'USD', pay_amount_minor = ?, fx_rate = ?, transfer_account_id = ? WHERE id = ?",
            [$method, $invoiceId, $usd['amount'], $usd['rate'], $account['id'], $g['id']]);
    });
    audit('billing.group_transfer_started', 'user', $user['id'], 'invoice', $invoiceId, ['method' => $method, 'usd' => $usd['amount'], 'total' => $total], $org);
    return ['ok' => true];
}

/** A school sends its group for a quote (finance invoices it; payment by transfer, including USD). */
function gp_request_quote(?array $user, array $g, string $schoolName, string $email): array
{
    if ($g['status'] !== 'draft') {
        return ['ok' => false, 'error' => t('billing.not_for_sale')];
    }
    if (mb_strlen(trim($schoolName)) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => t('pricingv2.err_school')];
    }
    db_exec("UPDATE bil_group_plans SET status = 'quote_requested', school_name = ?, buyer_user_id = COALESCE(buyer_user_id, ?) WHERE id = ?",
        [mb_substr(trim($schoolName), 0, 160), $user['id'] ?? null, $g['id']]);
    audit('billing.group_quote_requested', $user ? 'user' : 'system', $user['id'] ?? null, 'group_plan', $g['id'], ['school' => $schoolName, 'email_domain' => substr((string) strrchr($email, '@'), 1)]);
    return ['ok' => true];
}

/** After an invoice is paid: its group plan becomes active for the term, and each linked child keeps their category. */
function gp_invoice_paid(string $invoiceId): void
{
    $g = db_one("SELECT * FROM bil_group_plans WHERE invoice_id = ? AND status IN ('pending_payment', 'awaiting_transfer')", [$invoiceId]);
    if ($g === null) {
        return;
    }
    $now = gmdate('Y-m-d H:i:s');
    db_exec("UPDATE bil_group_plans SET status = 'active', starts_at = ?, ends_at = ? WHERE id = ?", [$now, billing_add_months($now, (int) $g['term_months']), $g['id']]);
    $ref = db_one('SELECT checkout_ref FROM bil_invoices WHERE id = ?', [$invoiceId])['checkout_ref'] ?? '';
    db_exec('UPDATE bil_subscriptions SET group_plan_id = ? WHERE provider_ref = ? AND org_id = (SELECT org_id FROM bil_invoices WHERE id = ?)', [$g['id'], $ref, $invoiceId]);
    foreach (db_all('SELECT id, learner_id, level_code FROM bil_group_plan_members WHERE group_plan_id = ?', [$g['id']]) as $m) {
        if ($m['learner_id']) {
            sm_set_learner_level((string) $m['learner_id'], (string) $m['level_code']);
        }
        db_exec('UPDATE bil_group_plan_members SET status = ? WHERE id = ?', [$m['learner_id'] ? 'active' : 'unlinked', $m['id']]);
    }
}

/** The buyer's group plans, newest first (for /account/billing). */
function gp_for_user(string $userId): array
{
    return db_all('SELECT id, token, kind, term_months, total_minor, status, pay_method, created_at FROM bil_group_plans WHERE buyer_user_id = ? ORDER BY created_at DESC LIMIT 20', [$userId]);
}

/** Every direct-transfer account (finance page /finance/transfer-accounts). */
function gp_transfer_accounts(): array
{
    return db_all('SELECT * FROM bil_transfer_accounts ORDER BY active DESC, provider, created_at DESC');
}

/**
 * Finance adds a USD (Grey or Cleva) or naira bank account that payers transfer to. Account details are entered here
 * and kept in the database only — never in code, seeds or config. @return array{ok:bool, error?:string}
 */
function gp_transfer_account_save(array $staff, array $in): array
{
    $provider = (string) ($in['provider'] ?? '');
    $currency = strtoupper((string) ($in['currency'] ?? ''));
    $f = fn (string $k, int $max) => mb_substr(trim((string) ($in[$k] ?? '')), 0, $max);
    if (!in_array($provider, ['grey', 'cleva', 'bank'], true) || !in_array($currency, ['USD', 'NGN', 'GBP', 'EUR'], true)) {
        return ['ok' => false, 'error' => t('admin.fin_ta_err_provider')];
    }
    if (mb_strlen($f('account_name', 120)) < 2 || !preg_match('/^[A-Za-z0-9 -]{4,40}$/', $f('account_number', 40))) {
        return ['ok' => false, 'error' => t('admin.fin_ta_err_account')];
    }
    $id = uuid7();
    db_exec('INSERT INTO bil_transfer_accounts (id, provider, currency, label, bank_name, account_name, account_number, routing_number, swift_code, bank_address, instructions, active, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)',
        [$id, $provider, $currency, $f('label', 80) ?: ucfirst($provider) . ' ' . $currency, $f('bank_name', 120) ?: ucfirst($provider), $f('account_name', 120), $f('account_number', 40),
         $f('routing_number', 20) ?: null, $f('swift_code', 11) ?: null, $f('bank_address', 200) ?: null, $f('instructions', 400) ?: null, $staff['id']]);
    audit('billing.transfer_account_added', 'user', $staff['id'], 'transfer_account', $id, ['provider' => $provider, 'currency' => $currency]);   // no account numbers in the audit log
    return ['ok' => true];
}

/** Switch an account on or off (an account that is off is not offered to payers). */
function gp_transfer_account_toggle(array $staff, string $id, bool $active): void
{
    db_exec('UPDATE bil_transfer_accounts SET active = ? WHERE id = ?', [$active ? 1 : 0, $id]);
    audit('billing.transfer_account_' . ($active ? 'on' : 'off'), 'user', $staff['id'], 'transfer_account', $id);
}
