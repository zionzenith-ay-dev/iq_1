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
/** Card and bank-app payment providers (bank-transfer invoices use provider "invoice"). */
const PAYMENT_PROVIDERS = ['paystack', 'flutterwave', 'stripe'];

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

/** The VAT part of a VAT-inclusive total, rounded to the nearest kobo: total × rate ÷ (1 + rate). */
function billing_vat_included(int $totalMinor): int
{
    $bps = (int) config('payments.vat_bps', 0);
    return $bps <= 0 ? 0 : intdiv($totalMinor * $bps + intdiv(10000 + $bps, 2), 10000 + $bps);
}

function billing_add_months(string $fromUtc, int $months): string
{
    return (new DateTimeImmutable($fromUtc, new DateTimeZone('UTC')))->modify("+$months months")->format('Y-m-d H:i:s');
}

/** Price row for a product code and number of months (billing_interval month). */
function billing_price(string $code, int $months, ?string $level = null): ?array
{
    // PL-080: a plan can have its own price per class category (cat_prices.level_code); the NULL row is the list
    // (Elementary) price and the fallback for any category.
    $level = $level !== null ? sm_level_param($level) : null;
    return db_one("SELECT pr.id AS price_id, pr.amount_minor, pr.currency, pr.unit, pr.discount_bps, pr.level_code, p.code, p.name, p.kind, p.tier, p.features,
                          p.min_learners, p.max_learners
                   FROM cat_prices pr JOIN cat_products p ON p.id = pr.product_id
                   WHERE p.code = ? AND p.active = 1 AND pr.region_code = 'NG' AND pr.billing_interval = 'month' AND pr.interval_count = ?
                     AND (pr.level_code IS NULL OR pr.level_code = ?)
                     AND pr.active_from <= UTC_TIMESTAMP() AND (pr.active_to IS NULL OR pr.active_to > UTC_TIMESTAMP())
                   ORDER BY pr.level_code IS NULL, pr.active_from DESC LIMIT 1", [$code, $months, $level ?? '']);
}

/** Learner plans that can be bought at checkout. */
function billing_plan_codes(): array
{
    return ['plan.pro', 'plan.elite', 'plan.genius', 'plan.super', 'bulk.family', 'bulk.family_plus'];
}

/** PL-083: plans sold for one term only (Super is annual: 12 months). */
const BILLING_ANNUAL_PLANS = ['plan.super'];

/**
 * The terms (months) a plan can be bought for: 12 only for an annual plan, otherwise every term in config.
 * @return list<int>
 */
function billing_plan_terms(?string $code): array
{
    return $code !== null && in_array($code, BILLING_ANNUAL_PLANS, true) ? [12] : array_map('intval', billing_terms());
}

/**
 * Build the invoice lines for an item. $item: type (plan|course|resource|tutoring|etutoring|mentoring), code/slug/booking, months, learners (list).
 * For etutoring, booking is the waiting en_etutor_subscriptions id (its term was chosen when the place was asked for).
 * @return array{ok:bool, error?:string, lines?:list<array>, total?:int, title?:string}
 */
function billing_quote(array $user, array $item): array
{
    $type = (string) ($item['type'] ?? '');
    $months = (int) ($item['months'] ?? 3);
    if (!in_array($type, ['tutoring', 'etutoring', 'mentoring', 'resource', 'group'], true) && !in_array($months, billing_terms(), true)) {   // resources are one-off (PL-074)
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
                foreach ($learners as $lid) {   // PL-080: each learner pays the price for their own class category
                    $lp = billing_price($code, $months, (string) ($item['level'] ?? '') !== '' && count($learners) === 1 ? (string) $item['level'] : billing_learner_level($lid)) ?? $price;
                    $lines[] = ['description' => $title . ' — ' . billing_learner_name($lid), 'price_id' => $lp['price_id'], 'quantity' => 1,
                                'unit' => (int) $lp['amount_minor'], 'item_type' => 'plan', 'item_ref' => $code, 'learner_id' => $lid, 'term_months' => $months];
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
            // One-off purchase (PL-074): price_minor is the price; no term, no expiry.
            $title = t('billing.resource_line_once', ['item' => $r['title']]) . ($lid ? ' — ' . billing_learner_name($lid) : '');
            $lines = [['description' => $title, 'price_id' => null, 'quantity' => 1, 'unit' => (int) $r['price_minor'],
                       'item_type' => 'resource', 'item_ref' => $r['slug'], 'learner_id' => $lid, 'term_months' => null]];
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
        case 'cart':
            // TechKids courses (one-off fees) and an optional plan from the cart (includes/cart_functions.php). The courses and a
            // single-learner plan are for one learner; a Family plan covers the chosen children ($item['plan_learners']).
            // PL-070: also EdNet courses (for the buyer), Resource Hub items (for the chosen child, or the buyer) and specialist sessions (for a child).
            $cartItem = (array) ($item['cart'] ?? []);
            $family = in_array($cartItem['plan'] ?? null, CART_FAMILY_PLANS, true);
            $planLearners = $family ? array_values(array_unique(array_filter((array) ($item['plan_learners'] ?? []), 'is_string'))) : [];
            $needsLearner = cart_needs_learner($cartItem);
            if (!empty($user['is_child'])) {
                return ['ok' => false, 'error' => t('billing.ask_parent')];
            }
            if (($needsLearner && count($learners) !== 1) || count($learners) > 1) {
                return ['ok' => false, 'error' => t($family ? 'billing.choose_course_learner' : 'billing.choose_learner')];
            }
            foreach (array_merge($learners, $planLearners) as $lid) {
                if (!billing_can_pay_for($user, $lid)) {
                    return ['ok' => false, 'error' => t('billing.not_your_child')];
                }
            }
            $built = cart_quote_lines($cartItem, (string) ($learners[0] ?? ''), $months, $planLearners, $user);
            if (isset($built['error'])) {
                return ['ok' => false, 'error' => $built['error']];
            }
            $lines = $built['lines'];
            $title = t('billing.cart_title', ['n' => count($lines)]);
            break;
        case 'group':   // PL-080: a family group plan from the builder (group_plan_functions.php)
            $g = gp_load((string) ($item['token'] ?? ''));
            if ($g === null) {
                return ['ok' => false, 'error' => t('billing.not_for_sale')];
            }
            $built = gp_quote_lines($user, $g, (array) ($item['links'] ?? []));
            if (!$built['ok']) {
                return $built;
            }
            $lines = $built['lines'];
            $title = t('pricingv2.group_title', ['n' => count($g['members'])]);
            break;
        case 'mentoring':
            $line = mentoring_quote_line($user, (string) ($item['booking'] ?? ''));
            if ($line === null) {
                return ['ok' => false, 'error' => t('billing.not_for_sale')];
            }
            $title = $line['description'];
            $lines = [$line];
            break;
        case 'etutoring':
            $line = etutor_quote_line($user, (string) ($item['booking'] ?? ''));
            if ($line === null) {
                return ['ok' => false, 'error' => t('billing.not_for_sale')];
            }
            $title = $line['description'];
            $lines = [$line];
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

/** The class category a learner's plan is priced for (PL-080): their StudyMate category, or the one for their age band. */
function billing_learner_level(string $learnerId): string
{
    return sm_learner_level(db_one('SELECT band, studymate_level FROM prf_learner_profiles WHERE id = ?', [$learnerId]));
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

/** The provider that takes new payments: the configured one when it has a key, else Paystack. */
function payment_provider(): string
{
    $p = (string) config('payments.provider', 'paystack');
    return in_array($p, PAYMENT_PROVIDERS, true) && payment_mode($p) !== 'off' ? $p : 'paystack';
}

/** live | mock | off for a provider. */
function payment_mode(string $provider): string
{
    return match ($provider) {
        'flutterwave' => flutterwave_mode(),
        'stripe' => stripe_mode(),
        default => paystack_mode(),
    };
}

function payment_initialize(string $provider, array $invoice, string $email, string $callbackUrl): string
{
    return match ($provider) {
        'flutterwave' => flutterwave_initialize($invoice, $email, $callbackUrl),
        'stripe' => stripe_initialize($invoice, $email, $callbackUrl),
        default => paystack_initialize($invoice, $email, $callbackUrl),
    };
}

/** @return array{status:string, amount:int, currency:string, channel:?string, id:string} */
function payment_verify(string $provider, string $reference): array
{
    return match ($provider) {
        'flutterwave' => flutterwave_verify($reference),
        'stripe' => stripe_verify($reference),
        default => paystack_verify($reference),
    };
}

function payment_refund(string $provider, string $reference, int $amountMinor): string
{
    return match ($provider) {
        'flutterwave' => flutterwave_refund($reference, $amountMinor),
        'stripe' => stripe_refund($reference, $amountMinor),
        default => paystack_refund($reference, $amountMinor),
    };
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
    $provider = payment_provider();
    if (isset($item['provider']) && in_array($item['provider'], PAYMENT_PROVIDERS, true) && payment_mode((string) $item['provider']) !== 'off') {
        $provider = (string) $item['provider'];   // PL-080: the group plan page lets the payer pick Paystack or Flutterwave
    }
    if (payment_mode($provider) === 'off') {
        return ['ok' => false, 'error' => t('billing.payments_off')];
    }
    $q = billing_quote($user, $item);
    if (!$q['ok']) {
        return $q;
    }
    $learner = $q['lines'][0]['learner_id'] ?? null;
    foreach ($q['lines'] as $l) {
        $learner ??= $l['learner_id'];
    }
    $org = $learner ? db_one('SELECT org_id FROM prf_learner_profiles WHERE id = ?', [$learner])['org_id'] : child_household_for($user['id']);
    $invoiceId = uuid7();
    $reference = 'iqs_' . bin2hex(random_bytes(10));
    $number = config('payments.invoice_prefix') . '-' . gmdate('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    db_tx(function () use ($invoiceId, $org, $user, $number, $reference, $q, $provider): void {
        db_exec('INSERT INTO bil_customers (org_id, billing_email, billing_name) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE billing_email = VALUES(billing_email)',
            [$org, $user['email'], $user['name']]);
        $vat = billing_vat_included((int) $q['total']);
        db_exec("INSERT INTO bil_invoices (id, org_id, buyer_user_id, number, status, currency, subtotal_minor, tax_minor, total_minor, checkout_ref, issued_at)
                 VALUES (?, ?, ?, ?, 'open', 'NGN', ?, ?, ?, ?, CURRENT_TIMESTAMP(3))", [$invoiceId, $org, $user['id'], $number, $q['total'] - $vat, $vat, $q['total'], $reference]);
        foreach ($q['lines'] as $l) {
            db_exec('INSERT INTO bil_invoice_lines (id, invoice_id, description, item_type, item_ref, learner_id, term_months, price_id, quantity, unit_amount_minor, amount_minor)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [uuid7(), $invoiceId, mb_substr($l['description'], 0, 200), $l['item_type'], $l['item_ref'], $l['learner_id'], $l['term_months'], $l['price_id'],
                 $l['quantity'], $l['unit'], $l['unit'] * $l['quantity']]);
        }
        db_exec("INSERT INTO bil_payments (id, org_id, invoice_id, provider, provider_ref, amount_minor, currency, status) VALUES (?, ?, ?, ?, ?, ?, 'NGN', 'pending')",
            [uuid7(), $org, $invoiceId, $provider, $reference, $q['total']]);
    });
    audit('billing.checkout_started', 'user', $user['id'], 'invoice', $invoiceId, ['total' => $q['total'], 'type' => $item['type']], $org);
    $invoice = db_one('SELECT * FROM bil_invoices WHERE id = ?', [$invoiceId]);
    try {
        $redirect = payment_initialize($provider, $invoice, (string) $user['email'], url('/checkout/return'));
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
    $provider = (string) (db_one('SELECT provider FROM bil_payments WHERE invoice_id = ? AND provider_ref = ?', [$invoice['id'], $reference])['provider'] ?? 'paystack');
    if (!in_array($provider, PAYMENT_PROVIDERS, true)) {
        return 'pending';   // bank-transfer invoices are confirmed by finance (finance_invoice_mark_paid)
    }
    try {
        $v = payment_verify($provider, $reference);
    } catch (Throwable $e) {
        return 'pending';
    }
    if ($v['status'] !== 'success') {
        if (in_array($v['status'], ['failed', 'abandoned', 'reversed'], true)) {
            if (db_exec("UPDATE bil_payments SET status = 'failed' WHERE provider = ? AND provider_ref = ? AND status = 'pending'", [$provider, $reference]) > 0) {
                billing_payment_failed_notify($invoice);   // once: only the call that marks it failed sends the email
            }
            return 'failed';
        }
        return 'pending';
    }
    if ($v['amount'] !== (int) $invoice['total_minor'] || $v['currency'] !== $invoice['currency']) {
        app_log('error', 'payment_amount_mismatch', ['invoice' => $invoice['number'], 'expected' => (int) $invoice['total_minor'], 'got' => $v['amount']]);
        audit('billing.amount_mismatch', 'system', null, 'invoice', $invoice['id'], ['expected' => (int) $invoice['total_minor'], 'got' => $v['amount']], $invoice['org_id']);
        return 'mismatch';
    }
    $result = db_tx(function () use ($invoice, $v, $provider): string {
        $locked = db_one('SELECT status FROM bil_invoices WHERE id = ? FOR UPDATE', [$invoice['id']]);
        if ($locked['status'] === 'paid') {
            return 'already_paid';
        }
        db_exec("UPDATE bil_invoices SET status = 'paid', paid_at = CURRENT_TIMESTAMP(3) WHERE id = ?", [$invoice['id']]);
        db_exec("UPDATE bil_payments SET status = 'succeeded', method = ? WHERE provider = ? AND provider_ref = ?", [$v['channel'], $provider, $invoice['checkout_ref']]);
        $platform = 0;
        $tutor = 0;
        $held = 0;
        foreach (db_all('SELECT * FROM bil_invoice_lines WHERE invoice_id = ? AND fulfilled_at IS NULL', [$invoice['id']]) as $line) {
            [$p, $t, $h] = billing_fulfil_line($invoice, $line) + [0, 0, 0];
            $platform += $p;
            $tutor += $t;
            $held += $h;
            db_exec('UPDATE bil_invoice_lines SET fulfilled_at = CURRENT_TIMESTAMP(3) WHERE id = ?', [$line['id']]);
        }
        // Double-entry ledger: cash in = platform revenue + amounts owed to tutors + tutoring money held in escrow
        // (released class by class, escrow_functions.php).
        $txn = uuid7();
        $entries = [['cash:' . $provider, (int) $invoice['total_minor']], ['revenue:sales', -$platform]];
        if ($tutor > 0) {
            $entries[] = ['payable:tutors', -$tutor];
        }
        if ($held > 0) {
            $entries[] = ['escrow:held', -$held];
        }
        // Money for a line that could not be granted (e.g. a tutoring booking already paid on another invoice) is owed
        // back to the buyer: book it so the ledger balances, and flag it for finance (reconciliation lists it).
        $unallocated = (int) $invoice['total_minor'] - $platform - $tutor - $held;
        if ($unallocated > 0) {
            $entries[] = ['payable:refunds', -$unallocated];
            audit('billing.refund_due', 'system', null, 'invoice', $invoice['id'], ['amount' => $unallocated], $invoice['org_id']);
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
        gp_invoice_paid((string) $invoice['id']);
        audit('billing.paid', 'system', null, 'invoice', $invoice['id'], ['total' => (int) $invoice['total_minor']], $invoice['org_id']);
        $buyer = $invoice['buyer_user_id'] ? auth_find_user($invoice['buyer_user_id']) : null;
        if ($buyer) {
            notify_in_app('user', (string) $buyer['id'], 'receipts', t('account.n_paid', ['number' => $invoice['number']]), format_money((int) $invoice['total_minor']),
                '/account/billing?invoice=' . $invoice['id'], 'paid:' . $invoice['id']);
            mail_send_template((string) $buyer['email'], 'receipt', ['name' => $buyer['display_name'], 'number' => $invoice['number'],
                'total' => format_money((int) $invoice['total_minor']), 'lines' => array_column(db_all('SELECT description FROM bil_invoice_lines WHERE invoice_id = ?', [$invoice['id']]), 'description'),
                'url' => url('/account/billing?invoice=' . $invoice['id'])]);
        }
    }
    return $result;
}

/** The provider an invoice was (or is being) paid through: paystack, flutterwave, stripe or invoice (bank transfer). */
function billing_invoice_provider(string $invoiceId): string
{
    return (string) (db_one('SELECT provider FROM bil_payments WHERE invoice_id = ? ORDER BY created_at DESC LIMIT 1', [$invoiceId])['provider'] ?? 'paystack');
}

/**
 * Grant what a paid line bought. Returns [platform revenue, tutor share, held in escrow] in kobo (tutoring, eTutoring
 * and mentoring are held in escrow and released class by class; the third amount may be left out).
 * @return array{0:int,1:int,2?:int}
 */
function billing_fulfil_line(array $invoice, array $line): array
{
    $months = (int) $line['term_months'];
    $amount = (int) $line['amount_minor'];
    $now = gmdate('Y-m-d H:i:s');
    switch ($line['item_type']) {
        case 'seat':
            // A school's seats: one subscription for the term with that many unassigned seats (school_seat_assign()).
            $subId = uuid7();
            $end = billing_add_months($now, max(1, $months));
            db_exec("INSERT INTO bil_subscriptions (id, org_id, status, provider, provider_ref, current_period_start, current_period_end) VALUES (?, ?, 'active', ?, ?, ?, ?)",
                [$subId, $invoice['org_id'], billing_invoice_provider($invoice['id']), $invoice['number'], $now, $end]);
            db_exec('INSERT INTO bil_subscription_items (id, subscription_id, price_id, quantity) VALUES (?, ?, ?, ?)', [uuid7(), $subId, $line['price_id'], (int) $line['quantity']]);
            for ($i = 0; $i < (int) $line['quantity']; $i++) {
                db_exec('INSERT INTO org_seat_allocations (id, org_id, subscription_id) VALUES (?, ?, ?)', [uuid7(), $invoice['org_id'], $subId]);
            }
            return [$amount, 0];
        case 'plan':
            if ($line['learner_id'] === null) {   // bulk plan header line; the child lines carry the access
                $referral = etutor_referral_share($invoice, $line);
                return [$amount - $referral, $referral];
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
                 'modules' => $features['modules'] ?? [], 'tutor_subjects' => !empty($features['tutor_subjects']), 'all_levels' => !empty($features['studymate.all_levels']),   // PL-083: Super opens every class category
                 'monthly_revenue_minor' => $monthly]), $invoice['id'], $start, $end]);
            $subId = uuid7();
            db_exec("INSERT INTO bil_subscriptions (id, org_id, status, provider, provider_ref, current_period_start, current_period_end) VALUES (?, ?, 'active', ?, ?, ?, ?)",
                [$subId, $invoice['org_id'], billing_invoice_provider($invoice['id']), $invoice['checkout_ref'], $start, $end]);
            if ($line['price_id'] !== null) {
                db_exec('INSERT INTO bil_subscription_items (id, subscription_id, price_id, quantity, learner_id) VALUES (?, ?, ?, 1, ?)', [uuid7(), $subId, $line['price_id'], $line['learner_id']]);
            }
            class_default_sync((string) $line['learner_id']);   // move to the Academy class for the new tier
            $referral = etutor_referral_share($invoice, $line);   // an educator's eTutor link brought this family
            return [$amount - $referral, $referral];
        case 'course':
            $c = cpd_course((string) $line['item_ref']);
            $current = db_one('SELECT MAX(expires_at) AS e FROM bil_entitlements WHERE educator_id = ? AND feature = ? AND expires_at > ?', [$invoice['buyer_user_id'], 'course:' . $line['item_ref'], $now]);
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
            // One-off purchases (PL-074) have no term and never expire; lines bought on a 3/6/12-month term before keep theirs.
            $end = $months > 0 ? billing_add_months($now, $months) : null;
            db_exec("INSERT INTO rs_library_items (id, org_id, learner_id, user_id, item_id, source, granted_by, expires_at) VALUES (?, ?, ?, ?, ?, 'purchase', ?, ?)",
                [uuid7(), $invoice['org_id'], $line['learner_id'], $line['learner_id'] ? null : $invoice['buyer_user_id'], $item['id'], $invoice['buyer_user_id'], $end]);
            db_exec("INSERT INTO bil_entitlements (id, org_id, learner_id, educator_id, feature, limits, source, invoice_id, starts_at, expires_at) VALUES (?, ?, ?, ?, ?, '{}', 'purchase', ?, ?, ?)",
                [uuid7(), $invoice['org_id'], $line['learner_id'], $line['learner_id'] ? null : $invoice['buyer_user_id'], 'resource:' . $line['item_ref'], $invoice['id'], $now, $end]);
            return [$amount, 0];
        case 'techkids':
            // A TechKids course add-on: every module of that course for that learner, paid once (no expiry).
            if (!techkids_owned($line['learner_id'], (string) $line['item_ref'])) {
                db_exec("INSERT INTO bil_entitlements (id, org_id, learner_id, feature, limits, source, invoice_id, starts_at, expires_at) VALUES (?, ?, ?, ?, ?, 'purchase', ?, ?, NULL)",
                    [uuid7(), $invoice['org_id'], $line['learner_id'], 'techkids:' . $line['item_ref'], json_encode(['course' => $line['item_ref']]), $invoice['id'], $now]);
            }
            return [$amount, 0];
        case 'tutoring':
            return marketplace_activate_booking((string) $line['item_ref'], $invoice);
        case 'etutoring':
            return etutor_activate_subscription((string) $line['item_ref'], $invoice);
        case 'mentoring':
            return mentoring_activate_subscription((string) $line['item_ref'], $invoice);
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
        return ['tier' => 'free', 'name' => 'Free', 'product' => 'plan.free', 'modules' => (json_decode((string) ($f['features'] ?? '{}'), true)['modules'] ?? []), 'tutor_subjects' => false, 'all_levels' => false, 'expires_at' => null];
    })();
    if ($learnerId === null) {
        return $free;
    }
    $best = $free;
    $allLevels = false;   // PL-083: any running plan with all_levels (Super) opens every StudyMate class category
    foreach (db_all("SELECT limits, expires_at FROM bil_entitlements WHERE learner_id = ? AND feature = 'plan' AND starts_at <= UTC_TIMESTAMP(3) AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP(3))", [$learnerId]) as $e) {
        $l = json_decode((string) $e['limits'], true) ?: [];
        $tier = (string) ($l['tier'] ?? 'pro');
        $allLevels = $allLevels || !empty($l['all_levels']);
        if (BILLING_TIER_RANK[$tier] > BILLING_TIER_RANK[$best['tier']] || ($tier === $best['tier'] && $e['expires_at'] > $best['expires_at'])) {
            $best = ['tier' => $tier, 'name' => (string) ($l['name'] ?? ucfirst($tier)), 'product' => (string) ($l['product'] ?? ''), 'modules' => (array) ($l['modules'] ?? []),
                     'tutor_subjects' => !empty($l['tutor_subjects']), 'all_levels' => false, 'expires_at' => $e['expires_at']];
        }
    }
    $best['all_levels'] = $allLevels;
    // A plan bought from a later start date (renewal) extends the same plan: report the furthest expiry.
    if ($best['tier'] !== 'free') {
        $furthest = db_one("SELECT MAX(expires_at) AS e FROM bil_entitlements WHERE learner_id = ? AND feature = 'plan' AND JSON_VALUE(limits, '$.product') = ? AND expires_at > UTC_TIMESTAMP(3)", [$learnerId, $best['product']]);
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
    return db_one('SELECT MAX(expires_at) AS e FROM bil_entitlements WHERE educator_id = ? AND feature = ? AND starts_at <= UTC_TIMESTAMP() AND expires_at > UTC_TIMESTAMP()',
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
    $rows = db_all('SELECT feature, learner_id, educator_id, limits, starts_at, expires_at FROM bil_entitlements WHERE educator_id = ? AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP()) ORDER BY expires_at', [$userId]);
    if ($learners !== []) {
        $in = implode(',', array_fill(0, count($learners), '?'));
        $rows = array_merge($rows, db_all("SELECT feature, learner_id, educator_id, limits, starts_at, expires_at FROM bil_entitlements WHERE learner_id IN ($in) AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP()) ORDER BY expires_at", $learners));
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
    return match ($kind) {
        'course' => cpd_course($ref)['title'] ?? $ref,
        'techkids' => techkids_course($ref)['title'] ?? $ref,
        default => db_one('SELECT title FROM rs_items WHERE slug = ?', [$ref])['title'] ?? $ref,
    };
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

// --- billing operations (step 0.9): plans and reminders, renewal reminders, failed payments, reconciliation -------

const BILLING_REMINDER_DAYS = [14, 3];

/**
 * Plan periods the user paid for that have not ended, newest end first: learner, plan, end date, whether reminders
 * are on, and whether a later purchase already extends it.
 * @return list<array>
 */
function billing_plan_periods(string $userId): array
{
    return db_all("SELECT s.id, s.current_period_start, s.current_period_end, s.cancel_at_period_end, si.learner_id, p.code, p.name, p.tier, pr.interval_count AS months,
                          lp.display_name AS learner_name,
                          (SELECT MAX(e.expires_at) FROM bil_entitlements e WHERE e.learner_id = si.learner_id AND e.feature = 'plan'
                             AND JSON_VALUE(e.limits, '$.product') = p.code) AS plan_until
                   FROM bil_subscriptions s
                   JOIN bil_invoices i ON i.checkout_ref = s.provider_ref AND i.status = 'paid'
                   JOIN bil_subscription_items si ON si.subscription_id = s.id
                   JOIN cat_prices pr ON pr.id = si.price_id JOIN cat_products p ON p.id = pr.product_id
                   LEFT JOIN prf_learner_profiles lp ON lp.id = si.learner_id
                   WHERE i.buyer_user_id = ? AND s.status = 'active' AND s.current_period_end > UTC_TIMESTAMP()
                   ORDER BY s.current_period_end DESC LIMIT 50", [$userId]);
}

/** One plan period, only if this user paid for it. */
function billing_plan_period(string $userId, string $subscriptionId): ?array
{
    foreach (billing_plan_periods($userId) as $p) {
        if ($p['id'] === $subscriptionId) {
            return $p;
        }
    }
    return null;
}

/**
 * Prepaid terms have nothing to cancel: "stop" switches off the renewal reminders for a period (access still runs to
 * its end date), "resume" switches them back on. Audited.
 */
function billing_reminders_set(array $user, string $subscriptionId, bool $on): bool
{
    $p = billing_plan_period($user['id'], $subscriptionId);
    if ($p === null) {
        return false;
    }
    db_exec('UPDATE bil_subscriptions SET cancel_at_period_end = ?, version = version + 1 WHERE id = ?', [$on ? 0 : 1, $subscriptionId]);
    audit($on ? 'billing.reminders_on' : 'billing.reminders_off', 'user', $user['id'], 'subscription', $subscriptionId, ['plan' => $p['code']]);
    return true;
}

/**
 * Where "change plan" goes: checkout for the new plan and term, for the same child. The new plan starts when it is paid
 * (the higher tier applies at once); the old one runs to its end date. Null when the plan or term is not on sale.
 */
function billing_change_url(array $user, string $subscriptionId, string $code, int $months): ?string
{
    $p = billing_plan_period($user['id'], $subscriptionId);
    if ($p === null || $p['learner_id'] === null || !in_array($code, ['plan.pro', 'plan.elite', 'plan.genius'], true)
        || !in_array($months, billing_terms(), true) || billing_price($code, $months) === null) {
        return null;
    }
    return '/checkout?' . http_build_query(['type' => 'plan', 'code' => $code, 'months' => $months, 'learner' => [$p['learner_id']]]);
}

/**
 * Send renewal reminders 14 and 3 days before a plan period ends (or later if a run was missed), once each, grouped
 * into one email per buyer and end date. Skipped when reminders are off, the plan was already extended, or the buyer
 * switched renewal emails off. Returns the number of emails sent.
 */
function billing_send_renewal_reminders(?string $nowUtc = null): int
{
    $now = $nowUtc ?? gmdate('Y-m-d H:i:s');
    $groups = [];
    foreach (BILLING_REMINDER_DAYS as $days) {
        $col = $days === 14 ? 'reminded_14_at' : 'reminded_3_at';
        $rows = db_all("SELECT s.id, s.current_period_end, i.buyer_user_id, si.learner_id, p.code, p.name, lp.display_name AS learner_name
                        FROM bil_subscriptions s
                        JOIN bil_invoices i ON i.checkout_ref = s.provider_ref AND i.status = 'paid'
                        JOIN bil_subscription_items si ON si.subscription_id = s.id
                        JOIN cat_prices pr ON pr.id = si.price_id JOIN cat_products p ON p.id = pr.product_id
                        LEFT JOIN prf_learner_profiles lp ON lp.id = si.learner_id
                        WHERE s.status = 'active' AND s.cancel_at_period_end = 0 AND s.$col IS NULL
                          AND s.current_period_end > ? AND s.current_period_end <= DATE_ADD(?, INTERVAL $days DAY)
                          AND NOT EXISTS (SELECT 1 FROM bil_entitlements e WHERE e.learner_id = si.learner_id AND e.feature = 'plan'
                                          AND JSON_VALUE(e.limits, '$.product') = p.code AND e.expires_at > s.current_period_end)", [$now, $now]);   // sql: fixed fragment
        foreach ($rows as $r) {
            if ($days === 14 && strtotime($r['current_period_end'] . ' UTC') - strtotime($now . ' UTC') <= 3 * 86400) {
                db_exec('UPDATE bil_subscriptions SET reminded_14_at = ? WHERE id = ?', [$now, $r['id']]);   // too late for the 14-day one; the 3-day one covers it
                continue;
            }
            $key = $r['buyer_user_id'] . '|' . substr($r['current_period_end'], 0, 10);
            $groups[$key]['rows'][] = $r + ['col' => $col];
        }
    }
    $sent = 0;
    foreach ($groups as $g) {
        $first = $g['rows'][0];
        $buyer = auth_find_user($first['buyer_user_id']);
        $wants = $buyer !== null && $buyer['status'] === 'active' && account_wants($buyer['id'], 'renewals', 'email');
        if ($buyer !== null) {
            notify_in_app('user', (string) $buyer['id'], 'renewals', t('account.n_renewal', ['date' => format_date($first['current_period_end'])]),
                implode('; ', array_unique(array_map(fn ($r) => $r['name'] . ' — ' . ($r['learner_name'] ?? ''), $g['rows']))), '/account/billing', 'renew:' . $first['id'] . ':' . $first['col']);
        }
        if ($wants) {
            $daysLeft = max(1, (int) ceil((strtotime($first['current_period_end'] . ' UTC') - strtotime($now . ' UTC')) / 86400));
            $items = array_values(array_unique(array_map(fn ($r) => $r['name'] . ' — ' . ($r['learner_name'] ?? ''), $g['rows'])));
            if (mail_send_template((string) $buyer['email'], 'renewal-reminder', ['name' => $buyer['display_name'], 'days' => $daysLeft,
                'date' => format_date($first['current_period_end']), 'items' => $items, 'url' => url('/account/billing')])) {
                $sent++;
            }
        }
        foreach ($g['rows'] as $r) {
            db_exec("UPDATE bil_subscriptions SET {$r['col']} = ? WHERE id = ?", [$now, $r['id']]);   // sql: fixed fragment
        }
    }
    return $sent;
}

/** Tell the buyer a payment did not go through (called once, when a pending payment is first marked failed). */
function billing_payment_failed_notify(array $invoice): void
{
    $buyer = $invoice['buyer_user_id'] ? auth_find_user($invoice['buyer_user_id']) : null;
    if ($buyer === null) {
        return;
    }
    notify_in_app('user', (string) $buyer['id'], 'receipts', t('account.n_failed', ['number' => $invoice['number']]), t('account.n_failed_body'), '/account/billing', 'failed:' . $invoice['id']);
    mail_send_template((string) $buyer['email'], 'payment-failed', ['name' => $buyer['display_name'], 'number' => $invoice['number'],
        'total' => format_money((int) $invoice['total_minor']), 'url' => url('/account/billing')]);
    audit('billing.payment_failed', 'system', null, 'invoice', $invoice['id'], ['total' => (int) $invoice['total_minor']], $invoice['org_id']);
}

/**
 * Daily reconciliation. Re-checks pending card payments with their provider (missed webhooks and closed tabs), then looks for
 * problems: paid invoices without a succeeded payment, ledger transactions that don't balance, paid lines not
 * fulfilled, and webhook events that failed. Returns counts and the problems found (empty list = all good).
 * @return array{checked:int, confirmed:int, failed:int, problems:list<string>}
 */
function billing_reconcile(int $maxAgeDays = 7): array
{
    $out = ['checked' => 0, 'confirmed' => 0, 'failed' => 0, 'problems' => []];
    $pending = db_all("SELECT provider_ref FROM bil_payments WHERE provider IN ('paystack', 'flutterwave', 'stripe') AND status = 'pending'
                       AND created_at < UTC_TIMESTAMP() - INTERVAL 15 MINUTE AND created_at > UTC_TIMESTAMP() - INTERVAL ? DAY", [$maxAgeDays]);
    foreach ($pending as $p) {
        $out['checked']++;
        $r = billing_confirm((string) $p['provider_ref']);
        if ($r === 'paid') {
            $out['confirmed']++;
        } elseif ($r === 'failed') {
            $out['failed']++;
        } elseif ($r === 'mismatch') {
            $out['problems'][] = "amount mismatch on payment {$p['provider_ref']}";
        }
    }
    foreach (db_all("SELECT i.number FROM bil_invoices i WHERE i.status = 'paid' AND i.total_minor > 0
                     AND NOT EXISTS (SELECT 1 FROM bil_payments p WHERE p.invoice_id = i.id AND p.status = 'succeeded')") as $r) {
        $out['problems'][] = "invoice {$r['number']} is paid but has no succeeded payment";
    }
    foreach (db_all('SELECT txn_id, SUM(amount_minor) AS s FROM bil_ledger_entries GROUP BY txn_id HAVING SUM(amount_minor) <> 0 LIMIT 50') as $r) {
        $out['problems'][] = "ledger transaction {$r['txn_id']} is out of balance by {$r['s']}";
    }
    foreach (db_all("SELECT i.number, COUNT(*) AS n FROM bil_invoice_lines l JOIN bil_invoices i ON i.id = l.invoice_id
                     WHERE i.status = 'paid' AND l.fulfilled_at IS NULL GROUP BY i.number") as $r) {
        $out['problems'][] = "invoice {$r['number']} is paid but {$r['n']} line(s) were not fulfilled";
    }
    foreach (db_all("SELECT i.number, -SUM(le.amount_minor) AS owed FROM bil_ledger_entries le
                     JOIN bil_invoices i ON (le.source_type = 'invoice' AND i.id = le.source_id)
                       OR (le.source_type = 'refund' AND le.source_id IN (SELECT r.id FROM bil_refunds r JOIN bil_payments p ON p.id = r.payment_id WHERE p.invoice_id = i.id))
                     WHERE le.account = 'payable:refunds' GROUP BY i.number HAVING SUM(le.amount_minor) < 0") as $r) {
        $out['problems'][] = "invoice {$r['number']}: " . format_money((int) $r['owed']) . ' was paid for something that could not be granted — refund due';
    }
    foreach (db_all('SELECT provider, provider_event_id, error FROM bil_provider_events WHERE error IS NOT NULL AND processed_at IS NULL
                     AND received_at > UTC_TIMESTAMP() - INTERVAL ? DAY', [$maxAgeDays]) as $r) {
        $out['problems'][] = "webhook {$r['provider']}:{$r['provider_event_id']} failed: {$r['error']}";
    }
    return $out;
}

/** A receipt as a standalone HTML document for download (no scripts, no external files). */
function billing_receipt_document(array $invoice, string $buyerName): string
{
    $rows = '';
    foreach ($invoice['lines'] as $l) {
        $rows .= '<tr><td>' . e($l['description']) . '</td><td>' . ((int) $l['amount_minor'] > 0 ? e(format_money((int) $l['amount_minor'])) : '') . "</td></tr>\n";
    }
    $date = format_date((string) ($invoice['paid_at'] ?? $invoice['issued_at']));
    return "<!doctype html>\n<html lang=\"en\"><head><meta charset=\"utf-8\"><title>" . e(t('billing.receipt', ['number' => $invoice['number']])) . "</title></head><body>\n"
        . '<h1>IQSkool — ' . e(t('billing.receipt', ['number' => $invoice['number']])) . "</h1>\n"
        . '<p>' . e($date) . ' · ' . e(t('billing.statuses.' . $invoice['status'])) . ' · ' . e($buyerName) . "</p>\n"
        . '<table><thead><tr><th>' . e(t('billing.item')) . '</th><th>' . e(t('billing.amount')) . "</th></tr></thead><tbody>\n" . $rows
        . '<tr><th>' . e(t('billing.total')) . '</th><th>' . e(format_money((int) $invoice['total_minor'])) . "</th></tr></tbody></table>\n"
        . ((int) ($invoice['tax_minor'] ?? 0) > 0 ? '<p>' . e(t('billing.vat_included', ['amount' => format_money((int) $invoice['tax_minor'])])) . "</p>\n" : '')
        . '<p>' . e(t('billing.no_renew')) . "</p>\n<p>IQSkool · " . e((string) config('app.support_email')) . "</p>\n</body></html>\n";
}

// --- refunds (step 0.10): requested by finance or support, approved by a second person, then sent to Paystack ------

/**
 * Refunds, newest first. Filters: invoice (id), status.
 * @return list<array>
 */
function billing_refunds(array $filters = [], int $limit = 100): array
{
    $where = ['1 = 1'];
    $params = [];
    if (($filters['invoice'] ?? '') !== '') {
        $where[] = 'p.invoice_id = ?';
        $params[] = $filters['invoice'];
    }
    if (in_array($filters['status'] ?? '', ['requested', 'approved', 'rejected', 'processed'], true)) {
        $where[] = 'r.status = ?';
        $params[] = $filters['status'];
    }
    $sql = 'SELECT r.*, i.id AS invoice_id, i.number, i.total_minor, rq.display_name AS requested_name, ap.display_name AS approved_name
            FROM bil_refunds r JOIN bil_payments p ON p.id = r.payment_id JOIN bil_invoices i ON i.id = p.invoice_id
            LEFT JOIN acc_users rq ON rq.id = r.requested_by LEFT JOIN acc_users ap ON ap.id = r.approved_by
            WHERE ' . implode(' AND ', $where) . ' ORDER BY r.created_at DESC LIMIT ' . max(1, min(500, $limit));   // sql: fixed fragment
    return db_all($sql, $params);
}

/** How much of an invoice's payment can still be refunded (paid minus refunds requested, approved or processed). */
function billing_refundable(string $invoiceId): int
{
    $p = db_one("SELECT id, amount_minor FROM bil_payments WHERE invoice_id = ? AND status = 'succeeded' ORDER BY created_at DESC LIMIT 1", [$invoiceId]);
    if ($p === null) {
        return 0;
    }
    $taken = (int) (db_one("SELECT COALESCE(SUM(amount_minor), 0) AS n FROM bil_refunds WHERE payment_id = ? AND status <> 'rejected'", [$p['id']])['n'] ?? 0);
    return max(0, (int) $p['amount_minor'] - $taken);
}

/**
 * Ask for a refund on a paid invoice (finance, support or admin). It waits for a second person to approve it.
 * @return array{ok:bool, error?:string, id?:string}
 */
function billing_refund_request(array $staff, string $invoiceId, int $amountMinor, string $reason): array
{
    $reason = trim($reason);
    $max = billing_refundable($invoiceId);
    if ($max <= 0) {
        return ['ok' => false, 'error' => t('admin.refund_nothing')];
    }
    if ($amountMinor <= 0 || $amountMinor > $max) {
        return ['ok' => false, 'error' => t('admin.refund_amount', ['max' => format_money($max)])];
    }
    if (mb_strlen($reason) < 5) {
        return ['ok' => false, 'error' => t('admin.refund_reason')];
    }
    $payment = db_one("SELECT id FROM bil_payments WHERE invoice_id = ? AND status = 'succeeded' ORDER BY created_at DESC LIMIT 1", [$invoiceId]);
    $id = uuid7();
    db_exec("INSERT INTO bil_refunds (id, payment_id, amount_minor, reason, requested_by, status) VALUES (?, ?, ?, ?, ?, 'requested')",
        [$id, $payment['id'], $amountMinor, mb_substr($reason, 0, 255), $staff['id']]);
    audit('billing.refund_requested', 'staff', $staff['id'], 'refund', $id, ['invoice' => $invoiceId, 'amount' => $amountMinor]);
    return ['ok' => true, 'id' => $id];
}

/**
 * Approve or reject a requested refund. The approver must not be the person who asked (two-person rule). Approval
 * sends it to Paystack, books it in the ledger and, for a full refund, ends the access the invoice granted.
 * An approved refund whose provider call failed can be approved again to retry.
 * @return array{ok:bool, error?:string, status?:string}
 */
function billing_refund_decide(array $staff, string $refundId, bool $approve): array
{
    $r = db_one('SELECT r.*, p.invoice_id, p.provider, p.provider_ref AS payment_ref, p.amount_minor AS paid FROM bil_refunds r JOIN bil_payments p ON p.id = r.payment_id WHERE r.id = ?', [$refundId]);
    if ($r === null || !in_array($r['status'], ['requested', 'approved'], true)) {
        return ['ok' => false, 'error' => t('admin.refund_missing')];
    }
    if ($r['requested_by'] === $staff['id']) {
        return ['ok' => false, 'error' => t('admin.refund_two_people')];
    }
    if (!$approve) {
        db_exec("UPDATE bil_refunds SET status = 'rejected', approved_by = ? WHERE id = ? AND status = 'requested'", [$staff['id'], $refundId]);
        audit('billing.refund_rejected', 'staff', $staff['id'], 'refund', $refundId);
        return ['ok' => true, 'status' => 'rejected'];
    }
    db_exec("UPDATE bil_refunds SET status = 'approved', approved_by = ? WHERE id = ?", [$staff['id'], $refundId]);
    try {
        $providerRef = $r['provider'] === 'invoice' ? 'bank-' . substr(bin2hex(random_bytes(6)), 0, 12) : payment_refund((string) $r['provider'], (string) $r['payment_ref'], (int) $r['amount_minor']);
    } catch (Throwable $e) {
        audit('billing.refund_provider_failed', 'staff', $staff['id'], 'refund', $refundId);
        return ['ok' => false, 'error' => t('admin.refund_provider')];
    }
    $invoice = billing_invoice_by_id((string) $r['invoice_id']);
    db_tx(function () use ($r, $refundId, $providerRef, $invoice): void {
        $locked = db_one('SELECT status FROM bil_refunds WHERE id = ? FOR UPDATE', [$refundId]);
        if ($locked['status'] === 'processed') {
            return;
        }
        db_exec("UPDATE bil_refunds SET status = 'processed', provider_ref = ? WHERE id = ?", [$providerRef, $refundId]);
        $amount = (int) $r['amount_minor'];
        // Pay back what was already owed to the buyer first, then the rest comes out of revenue.
        $owed = max(0, -(int) (db_one("SELECT COALESCE(SUM(amount_minor), 0) AS n FROM bil_ledger_entries WHERE account = 'payable:refunds' AND source_type = 'invoice' AND source_id = ?",
            [$invoice['id']])['n'] ?? 0) - (int) (db_one("SELECT COALESCE(SUM(amount_minor), 0) AS n FROM bil_ledger_entries WHERE account = 'payable:refunds' AND source_type = 'refund'
            AND source_id IN (SELECT r2.id FROM bil_refunds r2 JOIN bil_payments p2 ON p2.id = r2.payment_id WHERE p2.invoice_id = ?)", [$invoice['id']])['n'] ?? 0));
        $fromOwed = min($owed, $amount);
        $txn = uuid7();
        foreach ([['cash:' . $r['provider'], -$amount], ['payable:refunds', $fromOwed], ['revenue:sales', $amount - $fromOwed]] as [$account, $amt]) {
            if ($amt !== 0) {
                db_exec("INSERT INTO bil_ledger_entries (id, txn_id, account, org_id, amount_minor, currency, source_type, source_id) VALUES (?, ?, ?, ?, ?, 'NGN', 'refund', ?)",
                    [uuid7(), $txn, $account, $invoice['org_id'], $amt, $refundId]);
            }
        }
        if (billing_refundable($invoice['id']) === 0 && $fromOwed < $amount) {
            // Full refund of something that was granted: the access it bought ends now.
            db_exec('UPDATE bil_entitlements SET expires_at = UTC_TIMESTAMP(3) WHERE invoice_id = ? AND expires_at > UTC_TIMESTAMP(3)', [$invoice['id']]);
            db_exec("UPDATE bil_subscriptions SET status = 'canceled' WHERE provider_ref = ? AND status = 'active'", [$invoice['checkout_ref']]);
            db_exec("UPDATE bil_invoices SET status = 'void' WHERE id = ?", [$invoice['id']]);
        }
        emit_event('payment.refunded', 'invoice', $invoice['id'], ['amount' => $amount], $invoice['org_id']);
    });
    if ($invoice['buyer_user_id']) {
        notify_in_app('user', (string) $invoice['buyer_user_id'], 'receipts', t('account.n_refund', ['amount' => format_money((int) $r['amount_minor']), 'number' => $invoice['number']]), '', '/account/billing', "refund:$refundId");
    }
    audit('billing.refund_processed', 'staff', $staff['id'], 'refund', $refundId, ['amount' => (int) $r['amount_minor'], 'invoice' => $r['invoice_id']]);
    return ['ok' => true, 'status' => 'processed'];
}

// --- School invoices (bank transfer against a purchase order, step 2.5) ---------------------------------------------

/** The school seat price (per learner per year) from the price book. */
function billing_seat_price(): ?array
{
    return db_one("SELECT pr.id AS price_id, pr.amount_minor, pr.currency, p.code, p.name, p.features FROM cat_prices pr JOIN cat_products p ON p.id = pr.product_id
                   WHERE p.code = 'seat.school' AND p.active = 1 AND pr.region_code = 'NG' AND pr.active_from <= UTC_TIMESTAMP() ORDER BY pr.active_from DESC LIMIT 1");
}

/**
 * Issue an open invoice for N school seats for a year, payable by bank transfer within the configured days. The
 * school's administrator is the buyer; a purchase-order number is optional. @return array{ok:bool, error?:string, invoice?:array}
 */
function billing_school_invoice(array $user, array $org, int $seats, string $po = ''): array
{
    $price = billing_seat_price();
    $min = (int) config('payments.school_min_seats', 10);
    if ($price === null) {
        return ['ok' => false, 'error' => t('billing.not_for_sale')];
    }
    if ((db_one('SELECT verified_at FROM org_organizations WHERE id = ?', [$org['id']])['verified_at'] ?? null) === null) {
        return ['ok' => false, 'error' => t('school.bl_err_verified')];
    }
    if ($seats < $min || $seats > 5000) {
        return ['ok' => false, 'error' => t('school.bl_err_seats', ['min' => $min])];
    }
    $po = trim($po);
    if ($po !== '' && !preg_match('/^[A-Za-z0-9 ._\/-]{1,60}$/', $po)) {
        return ['ok' => false, 'error' => t('school.bl_err_po'), 'field' => 'po'];
    }
    $open = (int) (db_one("SELECT COUNT(*) AS n FROM bil_invoices i JOIN bil_invoice_lines l ON l.invoice_id = i.id AND l.item_type = 'seat' WHERE i.org_id = ? AND i.status = 'open'", [$org['id']])['n'] ?? 0);
    if ($open >= 3) {
        return ['ok' => false, 'error' => t('school.bl_err_open')];
    }
    $total = (int) $price['amount_minor'] * $seats;
    $vat = billing_vat_included($total);
    $id = uuid7();
    $number = config('payments.invoice_prefix') . '-' . gmdate('Ym') . '-S' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    $reference = 'iqs_school_' . bin2hex(random_bytes(8));
    db_tx(function () use ($id, $org, $user, $number, $reference, $total, $vat, $po, $price, $seats): void {
        db_exec('INSERT INTO bil_customers (org_id, billing_email, billing_name) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE billing_email = VALUES(billing_email), billing_name = VALUES(billing_name)',
            [$org['id'], $user['email'], $org['name']]);
        db_exec("INSERT INTO bil_invoices (id, org_id, buyer_user_id, number, status, currency, subtotal_minor, tax_minor, total_minor, po_number, checkout_ref, issued_at, due_at)
                 VALUES (?, ?, ?, ?, 'open', 'NGN', ?, ?, ?, ?, ?, UTC_TIMESTAMP(3), UTC_TIMESTAMP(3) + INTERVAL ? DAY)",
            [$id, $org['id'], $user['id'], $number, $total - $vat, $vat, $total, $po ?: null, $reference, (int) config('payments.school_invoice_days', 30)]);
        db_exec("INSERT INTO bil_invoice_lines (id, invoice_id, description, item_type, item_ref, term_months, price_id, quantity, unit_amount_minor, amount_minor)
                 VALUES (?, ?, ?, 'seat', 'seat.school', 12, ?, ?, ?, ?)",
            [uuid7(), $id, t('school.bl_line', ['n' => $seats]), $price['price_id'], $seats, (int) $price['amount_minor'], $total]);
        db_exec("INSERT INTO bil_payments (id, org_id, invoice_id, provider, provider_ref, method, amount_minor, currency, status) VALUES (?, ?, ?, 'invoice', ?, 'bank_transfer', ?, 'NGN', 'pending')",
            [uuid7(), $org['id'], $id, $reference, $total]);
    });
    audit('billing.school_invoice_issued', 'user', $user['id'], 'invoice', $id, ['seats' => $seats, 'total' => $total], $org['id']);
    emit_event('invoice.issued', 'invoice', $id, ['seats' => $seats, 'total' => $total], $org['id']);
    $invoice = billing_invoice_by_id($id);
    mail_send_template((string) $user['email'], 'school-invoice', ['name' => $user['name'], 'school' => $org['name'], 'number' => $number, 'seats' => $seats,
        'total' => format_money($total), 'due' => format_date(substr((string) $invoice['due_at'], 0, 10)), 'po' => $po,
        'bank' => config('payments.bank_transfer'), 'url' => url('/school/billing?org=' . $org['id'] . '&invoice=' . $id)]);
    return ['ok' => true, 'invoice' => $invoice];
}

/** The lines of an invoice, in order. */
function billing_invoice_lines(string $invoiceId): array
{
    return db_all('SELECT description, item_type, quantity, unit_amount_minor, amount_minor FROM bil_invoice_lines WHERE invoice_id = ? ORDER BY created_at, id', [$invoiceId]);
}

/** A school's invoices (newest first) with their seat count. */
function billing_school_invoices(string $orgId): array
{
    return db_all("SELECT i.*, (SELECT COALESCE(SUM(quantity), 0) FROM bil_invoice_lines l WHERE l.invoice_id = i.id AND l.item_type = 'seat') AS seats
                   FROM bil_invoices i WHERE i.org_id = ? ORDER BY i.created_at DESC LIMIT 100", [$orgId]);
}

/** Invoices for finance: school (bank-transfer) invoices by status, with the school name and seats. */
function finance_school_invoices(string $status = 'open', int $limit = 100): array
{
    $status = in_array($status, ['open', 'paid', 'void', 'all'], true) ? $status : 'open';
    return db_all("SELECT i.id, i.number, i.status, i.total_minor, i.tax_minor, i.po_number, i.issued_at, i.due_at, i.paid_at, o.name AS school, o.id AS org_id,
                   (SELECT COALESCE(SUM(quantity), 0) FROM bil_invoice_lines l WHERE l.invoice_id = i.id AND l.item_type = 'seat') AS seats,
                   i.due_at < UTC_TIMESTAMP(3) AND i.status = 'open' AS overdue, p.method
                   FROM bil_invoices i JOIN org_organizations o ON o.id = i.org_id
                   JOIN bil_payments p ON p.invoice_id = i.id AND p.provider = 'invoice'
                   WHERE (? = 'all' OR i.status = ?) ORDER BY i.status = 'open' DESC, i.due_at, i.created_at DESC LIMIT " . max(1, min(500, $limit)), [$status, $status]);
}

/**
 * Finance records a bank transfer against an open school invoice: the invoice is paid, its seats open, and the
 * ledger books cash at the bank against revenue. Idempotent. @return array{ok:bool, error?:string}
 */
function finance_invoice_mark_paid(array $staff, string $invoiceId, string $bankRef): array
{
    $bankRef = trim($bankRef);
    if (!preg_match('/^[A-Za-z0-9 ._\/-]{4,60}$/', $bankRef)) {
        return ['ok' => false, 'error' => t('admin.fin_err_bank_ref')];
    }
    $invoice = db_one("SELECT i.* FROM bil_invoices i JOIN bil_payments p ON p.invoice_id = i.id AND p.provider = 'invoice' WHERE i.id = ?", [$invoiceId]);
    if ($invoice === null || $invoice['status'] !== 'open') {
        return ['ok' => false, 'error' => t('admin.fin_err_invoice')];
    }
    $done = db_tx(function () use ($invoice): bool {
        $locked = db_one('SELECT status FROM bil_invoices WHERE id = ? FOR UPDATE', [$invoice['id']]);
        if ($locked['status'] !== 'open') {
            return false;
        }
        db_exec("UPDATE bil_invoices SET status = 'paid', paid_at = UTC_TIMESTAMP(3) WHERE id = ?", [$invoice['id']]);
        db_exec("UPDATE bil_payments SET status = 'succeeded', method = 'bank_transfer' WHERE invoice_id = ? AND provider = 'invoice'", [$invoice['id']]);   // the bank reference is in the audit log
        $platform = 0;
        foreach (db_all('SELECT * FROM bil_invoice_lines WHERE invoice_id = ? AND fulfilled_at IS NULL', [$invoice['id']]) as $line) {
            [$p] = billing_fulfil_line($invoice, $line);
            $platform += $p;
            db_exec('UPDATE bil_invoice_lines SET fulfilled_at = UTC_TIMESTAMP(3) WHERE id = ?', [$line['id']]);
        }
        $txn = uuid7();
        foreach ([['cash:bank', (int) $invoice['total_minor']], ['revenue:sales', -$platform], ['payable:refunds', $platform - (int) $invoice['total_minor']]] as [$account, $amount]) {
            if ($amount !== 0) {
                db_exec("INSERT INTO bil_ledger_entries (id, txn_id, account, org_id, amount_minor, currency, source_type, source_id) VALUES (?, ?, ?, ?, ?, 'NGN', 'invoice', ?)",
                    [uuid7(), $txn, $account, $invoice['org_id'], $amount, $invoice['id']]);
            }
        }
        emit_event('payment.succeeded', 'invoice', $invoice['id'], ['total' => (int) $invoice['total_minor'], 'method' => 'bank_transfer'], $invoice['org_id']);
        return true;
    });
    if (!$done) {
        return ['ok' => false, 'error' => t('admin.fin_err_invoice')];
    }
    gp_invoice_paid((string) $invoice['id']);   // PL-080: a family paying by USD transfer
    audit('billing.invoice_marked_paid', 'staff', $staff['id'], 'invoice', $invoice['id'], ['bank_ref' => $bankRef, 'total' => (int) $invoice['total_minor']], $invoice['org_id']);
    if ($invoice['buyer_user_id'] && ($buyer = auth_find_user($invoice['buyer_user_id']))) {
        notify_in_app('user', (string) $buyer['id'], 'receipts', t('account.n_paid', ['number' => $invoice['number']]), format_money((int) $invoice['total_minor']),
            '/school/billing?org=' . $invoice['org_id'], 'paid:' . $invoice['id']);
        mail_send_template((string) $buyer['email'], 'receipt', ['name' => $buyer['display_name'], 'number' => $invoice['number'], 'total' => format_money((int) $invoice['total_minor']),
            'lines' => array_column(db_all('SELECT description FROM bil_invoice_lines WHERE invoice_id = ?', [$invoice['id']]), 'description'), 'url' => url('/school/billing?org=' . $invoice['org_id'])]);
    }
    return ['ok' => true];
}

/** Finance voids an open school invoice (raised in error or replaced). */
function finance_invoice_void(array $staff, string $invoiceId, string $reason): array
{
    $reason = trim($reason);
    if (mb_strlen($reason) < 5) {
        return ['ok' => false, 'error' => t('admin.fin_err_reason')];
    }
    $n = db_exec("UPDATE bil_invoices i JOIN bil_payments p ON p.invoice_id = i.id AND p.provider = 'invoice' SET i.status = 'void', p.status = 'failed'
                  WHERE i.id = ? AND i.status = 'open'", [$invoiceId]);
    if ($n === 0) {
        return ['ok' => false, 'error' => t('admin.fin_err_invoice')];
    }
    audit('billing.invoice_voided', 'staff', $staff['id'], 'invoice', $invoiceId, ['reason' => mb_substr($reason, 0, 200)]);
    return ['ok' => true];
}
