<?php
/**
 * IQSkool — billing: quotes, checkout, payment confirmation, fulfilment (entitlements), ledger and plan access.
 *
 * Everything is bought for a fixed term of 3, 6 or 12 months: learner plans (Pro, Elite, Genius, Family, Family Plus),
 * EdNet courses (booked one at a time), Resource Hub eBooks and software (one-off payment for one child or adult),
 * and live tutoring (3 or 6 months). Payment is confirmed only by verifying with Paystack (redirect or signed webhook),
 * idempotently, and the amount must match the invoice. Access lives in bil_entitlements with an expiry.
 * Spec: docs/billing.md · docs/ARCHITECTURE.md §9.4 · ADR-002
 */
declare(strict_types=1);

const BILLING_TIER_RANK = ['free' => 0, 'pro' => 1, 'elite' => 2, 'genius' => 3];

function billing_terms(): array
{
    return (array) config('payments.terms');
}

/** Price for a term from a 3-month base: 3 → base, 6 → 2×base −10%, 12 → 4×base −20%. */
function billing_term_amount(int $base3Minor, int $months): int
{
    $bps = (int) (config("payments.term_discount_bps.$months") ?? 0);
    return intdiv($base3Minor * intdiv($months, 3) * (10000 - $bps), 10000);
}

function billing_add_months(string $fromUtc, int $months): string
{
    return (new DateTimeImmutable($fromUtc, new DateTimeZone('UTC')))->modify("+$months months")->format('Y-m-d H:i:s');
}

/** Price row for a product code and number of months (billing_interval month). */
function billing_price(string $code, int $months): ?array
{
    return db_one("SELECT pr.id AS price_id, pr.amount_minor, pr.currency, pr.unit, pr.discount_bps, p.code, p.name, p.kind, p.tier, p.features,
                          p.min_learners, p.max_learners
                   FROM cat_prices pr JOIN cat_products p ON p.id = pr.product_id
                   WHERE p.code = ? AND p.active = 1 AND pr.region_code = 'NG' AND pr.billing_interval = 'month' AND pr.interval_count = ?
                     AND pr.active_from <= UTC_TIMESTAMP() AND (pr.active_to IS NULL OR pr.active_to > UTC_TIMESTAMP())
                   ORDER BY pr.active_from DESC LIMIT 1", [$code, $months]);
}

/** Learner plans that can be bought at checkout. */
function billing_plan_codes(): array
{
    return ['plan.pro', 'plan.elite', 'plan.genius', 'bulk.family', 'bulk.family_plus'];
}

/**
 * Build the invoice lines for an item. $item: type (plan|course|resource|tutoring), code/slug/booking, months, learners (list).
 * @return array{ok:bool, error?:string, lines?:list<array>, total?:int, title?:string}
 */
function billing_quote(array $user, array $item): array
{
    $type = (string) ($item['type'] ?? '');
    $months = (int) ($item['months'] ?? 3);
    if ($type !== 'tutoring' && !in_array($months, billing_terms(), true)) {
        return ['ok' => false, 'error' => t('billing.bad_term')];
    }
    $learners = array_values(array_unique(array_filter((array) ($item['learners'] ?? []), 'is_string')));
    switch ($type) {
        case 'plan':
            $code = (string) ($item['code'] ?? '');
            $price = in_array($code, billing_plan_codes(), true) ? billing_price($code, $months) : null;
            if ($price === null) {
                return ['ok' => false, 'error' => t('billing.not_for_sale')];
            }
            $isBulk = $price['kind'] === 'bulk_plan';
            $min = $isBulk ? (int) $price['min_learners'] : 1;
            $max = $isBulk ? (int) $price['max_learners'] : 10;
            if (count($learners) < $min || count($learners) > $max) {
                return ['ok' => false, 'error' => t($isBulk ? 'billing.bulk_children' : 'billing.choose_learner', ['min' => $min, 'max' => $max])];
            }
            foreach ($learners as $lid) {
                if (!billing_can_pay_for($user, $lid)) {
                    return ['ok' => false, 'error' => t('billing.not_your_child')];
                }
            }
            $title = t('billing.plan_line', ['plan' => $price['name'], 'months' => $months]);
            $lines = [];
            if ($isBulk) {
                $lines[] = ['description' => $title, 'price_id' => $price['price_id'], 'quantity' => 1, 'unit' => (int) $price['amount_minor'],
                            'item_type' => 'plan', 'item_ref' => $code, 'learner_id' => null, 'term_months' => $months];
                foreach ($learners as $lid) {
                    $lines[] = ['description' => t('billing.covers', ['name' => billing_learner_name($lid)]), 'price_id' => $price['price_id'], 'quantity' => 1, 'unit' => 0,
                                'item_type' => 'plan', 'item_ref' => $code, 'learner_id' => $lid, 'term_months' => $months];
                }
            } else {
                foreach ($learners as $lid) {
                    $lines[] = ['description' => $title . ' — ' . billing_learner_name($lid), 'price_id' => $price['price_id'], 'quantity' => 1,
                                'unit' => (int) $price['amount_minor'], 'item_type' => 'plan', 'item_ref' => $code, 'learner_id' => $lid, 'term_months' => $months];
                }
            }
            break;
        case 'course':
            $slug = (string) ($item['slug'] ?? '');
            $c = cpd_course($slug);
            $price = $c && $c['status'] === 'published' ? billing_price('course.' . $slug, $months) : null;
            if ($price === null || !empty($user['is_child'])) {
                return ['ok' => false, 'error' => t('billing.not_for_sale')];
            }
            $title = t('billing.course_line', ['course' => $c['title'], 'months' => $months]);
            $lines = [['description' => $title, 'price_id' => $price['price_id'], 'quantity' => 1, 'unit' => (int) $price['amount_minor'],
                       'item_type' => 'course', 'item_ref' => $slug, 'learner_id' => null, 'term_months' => $months]];
            break;
        case 'resource':
            $r = db_one("SELECT * FROM rs_items WHERE slug = ? AND ownership = 'own' AND status = 'published' AND price_minor IS NOT NULL AND price_minor > 0", [(string) ($item['slug'] ?? '')]);
            if ($r === null) {
                return ['ok' => false, 'error' => t('billing.not_for_sale')];
            }
            $lid = $learners[0] ?? null;
            if ($lid !== null && !billing_can_pay_for($user, $lid)) {
                return ['ok' => false, 'error' => t('billing.not_your_child')];
            }
            $title = t('billing.resource_line', ['item' => $r['title'], 'months' => $months]) . ($lid ? ' — ' . billing_learner_name($lid) : '');
            $lines = [['description' => $title, 'price_id' => null, 'quantity' => 1, 'unit' => billing_term_amount((int) $r['price_minor'], $months),
                       'item_type' => 'resource', 'item_ref' => $r['slug'], 'learner_id' => $lid, 'term_months' => $months]];
            break;
        case 'tutoring':
            $b = db_one("SELECT * FROM en_bookings WHERE id = ? AND status = 'pending_payment' AND guardian_user_id = ?", [(string) ($item['booking'] ?? ''), $user['id']]);
            if ($b === null) {
                return ['ok' => false, 'error' => t('billing.not_for_sale')];
            }
            $tutor = auth_find_user($b['tutor_user_id']);
            $title = t('billing.tutoring_line', ['tutor' => $tutor['display_name'] ?? '', 'exam' => strtoupper((string) $b['exam_code']), 'months' => $b['tenure_months']]);
            $lines = [['description' => $title, 'price_id' => null, 'quantity' => 1, 'unit' => (int) $b['total_minor'], 'item_type' => 'tutoring',
                       'item_ref' => $b['id'], 'learner_id' => $b['learner_id'], 'term_months' => (int) $b['tenure_months']]];
            break;
        default:
            return ['ok' => false, 'error' => t('billing.not_for_sale')];
    }
    $total = array_sum(array_map(fn ($l) => $l['unit'] * $l['quantity'], $lines));
    return ['ok' => true, 'lines' => $lines, 'total' => $total, 'title' => $title];
}

/** Adults pay: a guardian for their child, or a learner aged 18 for themselves. */
function billing_can_pay_for(array $user, string $learnerId): bool
{
    return can($user, 'learner.pay', ['learner' => $learnerId]);
}

function billing_learner_name(string $learnerId): string
{
    return (string) (db_one('SELECT display_name FROM prf_learner_profiles WHERE id = ?', [$learnerId])['display_name'] ?? '');
}

/** Learners the user can buy for (their children, or themselves if 18+). */
function billing_payable_learners(array $user): array
{
    $out = [];
    foreach (child_list_for_guardian($user['id']) as $c) {
        $out[$c['id']] = $c['display_name'];
    }
    $self = db_one('SELECT id, display_name, birth_year, birth_month FROM prf_learner_profiles WHERE user_id = ?', [$user['id']]);
    if ($self && auth_age((int) $self['birth_year'], (int) $self['birth_month']) >= (int) config('auth.adult_age')) {
        $out[$self['id']] = $self['display_name'];
    }
    return $out;
}

/**
 * Create an open invoice and start payment with Paystack.
 * @return array{ok:bool, error?:string, redirect?:string, reference?:string}
 */
function checkout_create(array $user, array $item): array
{
    if (!empty($user['is_child'])) {
        return ['ok' => false, 'error' => t('billing.ask_parent')];
    }
    if (paystack_mode() === 'off') {
        return ['ok' => false, 'error' => t('billing.payments_off')];
    }
    $q = billing_quote($user, $item);
    if (!$q['ok']) {
        return $q;
    }
    $learner = $q['lines'][0]['learner_id'] ?? null;
    foreach ($q['lines'] as $l) { $learner ??= $l['learner_id']; }
    $org = $learner ? db_one('SELECT org_id FROM prf_learner_profiles WHERE id = ?', [$learner])['org_id'] : child_household_for($user['id']);
    $invoiceId = uuid7();
    $reference = 'iqs_' . bin2hex(random_bytes(10));
    $number = config('payments.invoice_prefix') . '-' . gmdate('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    db_tx(function () use ($invoiceId, $org, $user, $number, $reference, $q): void {
        db_exec("INSERT INTO bil_customers (org_id, billing_email, billing_name) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE billing_email = VALUES(billing_email)",
            [$org, $user['email'], $user['name']]);
        db_exec("INSERT INTO bil_invoices (id, org_id, buyer_user_id, number, status, currency, subtotal_minor, total_minor, checkout_ref, issued_at)
                 VALUES (?, ?, ?, ?, 'open', 'NGN', ?, ?, ?, CURRENT_TIMESTAMP(3))", [$invoiceId, $org, $user['id'], $number, $q['total'], $q['total'], $reference]);
        foreach ($q['lines'] as $l) {
            db_exec('INSERT INTO bil_invoice_lines (id, invoice_id, description, item_type, item_ref, learner_id, term_months, price_id, quantity, unit_amount_minor, amount_minor)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [uuid7(), $invoiceId, mb_substr($l['description'], 0, 200), $l['item_type'], $l['item_ref'], $l['learner_id'], $l['term_months'], $l['price_id'],
                 $l['quantity'], $l['unit'], $l['unit'] * $l['quantity']]);
        }
        db_exec("INSERT INTO bil_payments (id, org_id, invoice_id, provider, provider_ref, amount_minor, currency, status) VALUES (?, ?, ?, 'paystack', ?, ?, 'NGN', 'pending')",
            [uuid7(), $org, $invoiceId, $reference, $q['total']]);
    });
    audit('billing.checkout_started', 'user', $user['id'], 'invoice', $invoiceId, ['total' => $q['total'], 'type' => $item['type']], $org);
    $invoice = db_one('SELECT * FROM bil_invoices WHERE id = ?', [$invoiceId]);
    try {
        $redirect = paystack_initialize($invoice, (string) $user['email'], url('/checkout/return'));
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => t('billing.provider_down')];
    }
    return ['ok' => true, 'redirect' => $redirect, 'reference' => $reference];
}

/**
 * Confirm a payment after verifying it with the provider. Safe to call many times (redirect, webhook, retries).
 * @return string paid | already_paid | pending | failed | mismatch | unknown
 */
function billing_confirm(string $reference): string
{
    $invoice = db_one('SELECT * FROM bil_invoices WHERE checkout_ref = ?', [$reference]);
    if ($invoice === null) {
        return 'unknown';
    }
    if ($invoice['status'] === 'paid') {
        return 'already_paid';
    }
    try {
        $v = paystack_verify($reference);
    } catch (Throwable $e) {
        return 'pending';
    }
    if ($v['status'] !== 'success') {
        if (in_array($v['status'], ['failed', 'abandoned', 'reversed'], true)) {
            db_exec("UPDATE bil_payments SET status = 'failed' WHERE provider = 'paystack' AND provider_ref = ? AND status = 'pending'", [$reference]);
            return 'failed';
        }
        return 'pending';
    }
    if ($v['amount'] !== (int) $invoice['total_minor'] || $v['currency'] !== $invoice['currency']) {
        app_log('error', 'payment_amount_mismatch', ['invoice' => $invoice['number'], 'expected' => (int) $invoice['total_minor'], 'got' => $v['amount']]);
        audit('billing.amount_mismatch', 'system', null, 'invoice', $invoice['id'], ['expected' => (int) $invoice['total_minor'], 'got' => $v['amount']], $invoice['org_id']);
        return 'mismatch';
    }
    $result = db_tx(function () use ($invoice, $v): string {
        $locked = db_one('SELECT status FROM bil_invoices WHERE id = ? FOR UPDATE', [$invoice['id']]);
        if ($locked['status'] === 'paid') {
            return 'already_paid';
        }
        db_exec("UPDATE bil_invoices SET status = 'paid', paid_at = CURRENT_TIMESTAMP(3) WHERE id = ?", [$invoice['id']]);
        db_exec("UPDATE bil_payments SET status = 'succeeded', method = ? WHERE provider = 'paystack' AND provider_ref = ?", [$v['channel'], $invoice['checkout_ref']]);
        $platform = 0;
        $tutor = 0;
        foreach (db_all('SELECT * FROM bil_invoice_lines WHERE invoice_id = ? AND fulfilled_at IS NULL', [$invoice['id']]) as $line) {
            [$p, $t] = billing_fulfil_line($invoice, $line);
            $platform += $p;
            $tutor += $t;
            db_exec('UPDATE bil_invoice_lines SET fulfilled_at = CURRENT_TIMESTAMP(3) WHERE id = ?', [$line['id']]);
        }
        // Double-entry ledger: cash in = platform revenue + amounts owed to tutors.
        $txn = uuid7();
        $entries = [['cash:paystack', (int) $invoice['total_minor']], ['revenue:sales', -$platform]];
        if ($tutor > 0) {
            $entries[] = ['payable:tutors', -$tutor];
        }
        foreach ($entries as [$account, $amount]) {
            if ($amount !== 0) {
                db_exec("INSERT INTO bil_ledger_entries (id, txn_id, account, org_id, amount_minor, currency, source_type, source_id) VALUES (?, ?, ?, ?, ?, 'NGN', 'invoice', ?)",
                    [uuid7(), $txn, $account, $invoice['org_id'], $amount, $invoice['id']]);
            }
        }
        emit_event('payment.succeeded', 'invoice', $invoice['id'], ['total' => (int) $invoice['total_minor']], $invoice['org_id']);
        return 'paid';
    });
    if ($result === 'paid') {
        audit('billing.paid', 'system', null, 'invoice', $invoice['id'], ['total' => (int) $invoice['total_minor']], $invoice['org_id']);
        $buyer = $invoice['buyer_user_id'] ? auth_find_user($invoice['buyer_user_id']) : null;
        if ($buyer) {
            mail_send_template((string) $buyer['email'], 'receipt', ['name' => $buyer['display_name'], 'number' => $invoice['number'],
                'total' => format_money((int) $invoice['total_minor']), 'lines' => array_column(db_all('SELECT description FROM bil_invoice_lines WHERE invoice_id = ?', [$invoice['id']]), 'description'),
                'url' => url('/account/billing?invoice=' . $invoice['id'])]);
        }
    }
    return $result;
}

/**
 * Grant what a paid line bought. Returns [platform revenue, tutor share] in kobo.
 * @return array{0:int,1:int}
 */
function billing_fulfil_line(array $invoice, array $line): array
{
    $months = (int) $line['term_months'];
    $amount = (int) $line['amount_minor'];
    $now = gmdate('Y-m-d H:i:s');
    switch ($line['item_type']) {
        case 'plan':
            if ($line['learner_id'] === null) {
                return [$amount, 0];   // bulk plan header line; the child lines carry the access
            }
            $product = db_one('SELECT code, name, tier, features FROM cat_products WHERE code = ?', [$line['item_ref']]);
            $features = json_decode((string) $product['features'], true) ?: [];
            $tier = $product['tier'] ?? ($features['learner_tier'] ?? 'pro');
            // Extend from the end of the same plan if it is still running; otherwise start now.
            $current = db_one("SELECT MAX(expires_at) AS e FROM bil_entitlements WHERE learner_id = ? AND feature = 'plan' AND JSON_VALUE(limits, '$.product') = ? AND expires_at > ?",
                [$line['learner_id'], $product['code'], $now]);
            $start = $current['e'] ?? $now;
            $end = billing_add_months($start, $months);
            if ($amount === 0) {   // a child covered by a family plan: share the plan price between the children
                $header = (int) (db_one("SELECT amount_minor FROM bil_invoice_lines WHERE invoice_id = ? AND item_type = 'plan' AND learner_id IS NULL LIMIT 1", [$invoice['id']])['amount_minor'] ?? 0);
                $kids = (int) (db_one("SELECT COUNT(*) AS n FROM bil_invoice_lines WHERE invoice_id = ? AND item_type = 'plan' AND learner_id IS NOT NULL", [$invoice['id']])['n'] ?? 1);
                $monthly = intdiv($header, max(1, $kids) * max(1, $months));
            } else {
                $monthly = intdiv($amount, max(1, $months));
            }
            db_exec("INSERT INTO bil_entitlements (id, org_id, learner_id, feature, limits, source, invoice_id, starts_at, expires_at) VALUES (?, ?, ?, 'plan', ?, 'purchase', ?, ?, ?)",
                [uuid7(), $invoice['org_id'], $line['learner_id'], json_encode(['product' => $product['code'], 'name' => $product['name'], 'tier' => $tier,
                 'modules' => $features['modules'] ?? [], 'tutor_subjects' => !empty($features['tutor_subjects']), 'monthly_revenue_minor' => $monthly]), $invoice['id'], $start, $end]);
            $subId = uuid7();
            db_exec("INSERT INTO bil_subscriptions (id, org_id, status, provider, provider_ref, current_period_start, current_period_end) VALUES (?, ?, 'active', 'paystack', ?, ?, ?)",
                [$subId, $invoice['org_id'], $invoice['checkout_ref'], $start, $end]);
            if ($line['price_id'] !== null) {
                db_exec('INSERT INTO bil_subscription_items (id, subscription_id, price_id, quantity, learner_id) VALUES (?, ?, ?, 1, ?)', [uuid7(), $subId, $line['price_id'], $line['learner_id']]);
            }
            return [$amount, 0];
        case 'course':
            $c = cpd_course((string) $line['item_ref']);
            $current = db_one("SELECT MAX(expires_at) AS e FROM bil_entitlements WHERE educator_id = ? AND feature = ? AND expires_at > ?", [$invoice['buyer_user_id'], 'course:' . $line['item_ref'], $now]);
            $start = $current['e'] ?? $now;
            db_exec("INSERT INTO bil_entitlements (id, org_id, educator_id, feature, limits, source, invoice_id, starts_at, expires_at) VALUES (?, ?, ?, ?, '{}', 'purchase', ?, ?, ?)",
                [uuid7(), $invoice['org_id'], $invoice['buyer_user_id'], 'course:' . $line['item_ref'], $invoice['id'], $start, billing_add_months($start, $months)]);
            if ($c) {
                db_exec("INSERT INTO en_cpd_enrollments (educator_id, course_id, org_id, status) VALUES (?, ?, ?, 'active') ON DUPLICATE KEY UPDATE status = IF(status = 'withdrawn', 'active', status)",
                    [$invoice['buyer_user_id'], $c['id'], $invoice['org_id']]);
            }
            return [$amount, 0];
        case 'resource':
            $item = db_one('SELECT id FROM rs_items WHERE slug = ?', [$line['item_ref']]);
            $end = billing_add_months($now, $months);
            db_exec("INSERT INTO rs_library_items (id, org_id, learner_id, user_id, item_id, source, granted_by, expires_at) VALUES (?, ?, ?, ?, ?, 'purchase', ?, ?)",
                [uuid7(), $invoice['org_id'], $line['learner_id'], $line['learner_id'] ? null : $invoice['buyer_user_id'], $item['id'], $invoice['buyer_user_id'], $end]);
            db_exec("INSERT INTO bil_entitlements (id, org_id, learner_id, educator_id, feature, limits, source, invoice_id, starts_at, expires_at) VALUES (?, ?, ?, ?, ?, '{}', 'purchase', ?, ?, ?)",
                [uuid7(), $invoice['org_id'], $line['learner_id'], $line['learner_id'] ? null : $invoice['buyer_user_id'], 'resource:' . $line['item_ref'], $invoice['id'], $now, $end]);
            return [$amount, 0];
        case 'tutoring':
            return marketplace_activate_booking((string) $line['item_ref'], $invoice);
    }
    return [$amount, 0];
}

// --- access checks -------------------------------------------------------------------------------------------------

/** The learner's best active plan (or Free). @return array{tier:string, name:string, product:string, modules:array, tutor_subjects:bool, expires_at:?string} */
function learner_plan(?string $learnerId): array
{
    static $free = null;
    $free ??= (function (): array {
        $f = db_one("SELECT features FROM cat_products WHERE code = 'plan.free'");
        return ['tier' => 'free', 'name' => 'Free', 'product' => 'plan.free', 'modules' => (json_decode((string) ($f['features'] ?? '{}'), true)['modules'] ?? []), 'tutor_subjects' => false, 'expires_at' => null];
    })();
    if ($learnerId === null) {
        return $free;
    }
    $best = $free;
    foreach (db_all("SELECT limits, expires_at FROM bil_entitlements WHERE learner_id = ? AND feature = 'plan' AND starts_at <= UTC_TIMESTAMP() AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())", [$learnerId]) as $e) {
        $l = json_decode((string) $e['limits'], true) ?: [];
        $tier = (string) ($l['tier'] ?? 'pro');
        if (BILLING_TIER_RANK[$tier] > BILLING_TIER_RANK[$best['tier']] || ($tier === $best['tier'] && $e['expires_at'] > $best['expires_at'])) {
            $best = ['tier' => $tier, 'name' => (string) ($l['name'] ?? ucfirst($tier)), 'product' => (string) ($l['product'] ?? ''), 'modules' => (array) ($l['modules'] ?? []),
                     'tutor_subjects' => !empty($l['tutor_subjects']), 'expires_at' => $e['expires_at']];
        }
    }
    // A plan bought from a later start date (renewal) extends the same plan: report the furthest expiry.
    if ($best['tier'] !== 'free') {
        $furthest = db_one("SELECT MAX(expires_at) AS e FROM bil_entitlements WHERE learner_id = ? AND feature = 'plan' AND JSON_VALUE(limits, '$.product') = ? AND expires_at > UTC_TIMESTAMP()", [$learnerId, $best['product']]);
        $best['expires_at'] = $furthest['e'] ?? $best['expires_at'];
    }
    return $best;
}

/** Does the learner's plan reach the required tier? */
function learner_has_tier(?string $learnerId, string $required): bool
{
    return BILLING_TIER_RANK[learner_plan($learnerId)['tier']] >= (BILLING_TIER_RANK[$required] ?? 0);
}

/** Active, unexpired course access for a user. Returns the expiry or null. */
function course_access_until(string $userId, string $slug): ?string
{
    return db_one("SELECT MAX(expires_at) AS e FROM bil_entitlements WHERE educator_id = ? AND feature = ? AND starts_at <= UTC_TIMESTAMP() AND expires_at > UTC_TIMESTAMP()",
        [$userId, 'course:' . $slug])['e'] ?? null;
}

function billing_invoices_for(string $userId): array
{
    return db_all('SELECT id, number, status, total_minor, currency, issued_at, paid_at FROM bil_invoices WHERE buyer_user_id = ? ORDER BY issued_at DESC LIMIT 50', [$userId]);
}

function billing_invoice(string $userId, string $invoiceId): ?array
{
    $inv = db_one('SELECT * FROM bil_invoices WHERE id = ? AND buyer_user_id = ?', [$invoiceId, $userId]);
    if ($inv !== null) {
        $inv['lines'] = db_all('SELECT * FROM bil_invoice_lines WHERE invoice_id = ? ORDER BY amount_minor DESC', [$invoiceId]);
    }
    return $inv;
}

/** Active access the user bought or that covers their children: plans, courses, resources. */
function billing_active_access(string $userId): array
{
    $learners = array_keys(billing_payable_learners(['id' => $userId, 'is_child' => false]) + array_column(child_list_for_guardian($userId), 'display_name', 'id'));
    $rows = db_all('SELECT feature, learner_id, educator_id, limits, starts_at, expires_at FROM bil_entitlements WHERE educator_id = ? AND expires_at > UTC_TIMESTAMP() ORDER BY expires_at', [$userId]);
    if ($learners !== []) {
        $in = implode(',', array_fill(0, count($learners), '?'));
        $rows = array_merge($rows, db_all("SELECT feature, learner_id, educator_id, limits, starts_at, expires_at FROM bil_entitlements WHERE learner_id IN ($in) AND expires_at > UTC_TIMESTAMP() ORDER BY expires_at", $learners));
    }
    return $rows;
}

/** Plan prices for showing on subject and course pages: monthly, and the 3/6/12-month totals. Null if not priced. */
function plan_price_summary(string $tier): ?array
{
    $monthly = billing_price("plan.$tier", 1);
    if ($monthly === null) {
        return null;
    }
    $terms = [];
    foreach ([3, 6, 12] as $m) {
        $p = billing_price("plan.$tier", $m);
        if ($p !== null) {
            $terms[$m] = (int) $p['amount_minor'];
        }
    }
    return ['tier' => $tier, 'name' => (string) $monthly['name'], 'monthly' => (int) $monthly['amount_minor'], 'terms' => $terms];
}

/** The buyer's invoice for a checkout reference (optionally only while still open). */
function billing_invoice_by_ref(string $userId, string $reference, bool $openOnly = false): ?array
{
    return db_one('SELECT * FROM bil_invoices WHERE checkout_ref = ? AND buyer_user_id = ?' . ($openOnly ? " AND status = 'open'" : ''), [$reference, $userId]);
}

function billing_invoice_by_id(string $invoiceId): ?array
{
    return db_one('SELECT * FROM bil_invoices WHERE id = ?', [$invoiceId]);
}

/** Display name of a purchased item for billing pages. */
function billing_item_title(string $kind, string $ref): string
{
    return $kind === 'course' ? (cpd_course($ref)['title'] ?? $ref) : (db_one('SELECT title FROM rs_items WHERE slug = ?', [$ref])['title'] ?? $ref);
}

/** Record a provider webhook once. Returns false when the event was already stored (a retry). */
function billing_webhook_store(string $provider, string $eventId, string $raw): bool
{
    return db_exec('INSERT IGNORE INTO bil_provider_events (id, provider, provider_event_id, payload) VALUES (?, ?, ?, ?)', [uuid7(), $provider, $eventId, $raw]) > 0;
}

function billing_webhook_done(string $provider, string $eventId, ?string $error = null): void
{
    $error === null
        ? db_exec('UPDATE bil_provider_events SET processed_at = CURRENT_TIMESTAMP(3) WHERE provider = ? AND provider_event_id = ?', [$provider, $eventId])
        : db_exec('UPDATE bil_provider_events SET error = ? WHERE provider = ? AND provider_event_id = ?', [mb_substr($error, 0, 500), $provider, $eventId]);
}
