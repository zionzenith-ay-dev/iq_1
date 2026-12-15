<?php
/**
 * IQSkool — eTutoring add-on prices and how educators are paid (docs/etutor-payouts.md).
 *
 * Families buy the eTutoring add-on on top of any main plan (Free included): a class cohort priced by level band, or a
 * private online class (plus a charge for a special-needs private class). IQSkool sets the prices (en_etutor_prices).
 * The teaching educator's share depends on their tier and on who brought the learner (en_etutor_rates):
 *   own      — the learner registered through the teaching educator's own link;
 *   assigned — IQSkool placed the learner in the class (the family chose it from the IQSkool catalogue).
 * An educator whose link registered a learner taught by someone else earns the register share, on the main plan and on
 * the add-on, for the learner's first paid months only. Every fifth month of payouts earns a bonus when parents rate the
 * educator's classes well. All shares are paid from escrow for the lessons delivered (etutor_run_payouts()).
 *
 * Step 4.x
 */
declare(strict_types=1);

/** Level band => curriculum level (content and class filters). */
const ETUTOR_BANDS = ['jr-elem' => 'elementary', 'mid-elem' => 'elementary', 'sr-elem' => 'elementary', 'jr-high' => 'middle-school', 'sr-high' => 'high-school', 'a-level' => 'a-level'];
const ETUTOR_KINDS = ['cohort', 'private', 'special'];
const ETUTOR_TIERS = ['tier1', 'tier2', 'tier3'];
/** Marketplace tier => eTutor level (Tier 1 is the top). Educators not yet ranked are Tier 3. */
const ETUTOR_TIER_OF = ['platinum' => 'tier1', 'gold' => 'tier2', 'silver' => 'tier3'];

/** The price list: code => row. Cached for the request; etutor_pricing_save() clears it. */
function etutor_prices(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        $cache = [];
        foreach (db_all('SELECT * FROM en_etutor_prices ORDER BY sort, code') as $r) {
            $cache[$r['code']] = $r;
        }
    }
    return $cache;
}

/** Shares by tier: tier => row. */
function etutor_rates(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        $cache = [];
        foreach (db_all('SELECT * FROM en_etutor_rates ORDER BY tier') as $r) {
            $cache[$r['tier']] = $r;
        }
    }
    return $cache;
}

/** One tier's shares, falling back to Tier 3 and then to zeros if the table is empty. */
function etutor_rate(string $tier): array
{
    $rates = etutor_rates();
    return $rates[$tier] ?? $rates['tier3'] ?? ['tier' => 'tier3', 'max_students' => 14, 'own_bps' => 0, 'assigned_bps' => 0, 'register_plan_bps' => 0, 'register_addon_bps' => 0, 'register_months' => 0];
}

/** An educator's eTutor tier from their stored marketplace tier (refreshed nightly). */
function etutor_tier(string $userId): string
{
    $t = db_one('SELECT tier FROM en_tutors WHERE user_id = ?', [$userId])['tier'] ?? null;
    return ETUTOR_TIER_OF[$t] ?? 'tier3';
}

/** The price code for a band and kind: the band itself for a cohort, private-elem or private-high otherwise. */
function etutor_price_code(string $band, string $kind): string
{
    if ($kind === 'cohort') {
        return $band;
    }
    return ETUTOR_BANDS[$band] === 'elementary' ? 'private-elem' : 'private-high';
}

/**
 * Monthly price per learner for a band and kind: [total, special part]. A special-needs class is the private price plus
 * the special charge. Returns [0, 0] for an unknown band.
 */
function etutor_band_price(string $band, string $kind): array
{
    if (!isset(ETUTOR_BANDS[$band]) || !in_array($kind, ETUTOR_KINDS, true)) {
        return [0, 0];
    }
    $prices = etutor_prices();
    $base = (int) ($prices[etutor_price_code($band, $kind)]['monthly_price_minor'] ?? 0);
    $special = $kind === 'special' ? (int) ($prices['special']['monthly_price_minor'] ?? 0) : 0;
    return [$base + $special, $special];
}

/**
 * "From" prices for the pricing page's tutoring section (minor units, naira): one-to-one Get a Tutor classes per hour
 * (en_class_rates), eTutor group and private classes per month, the special-needs class per month (en_etutor_prices)
 * and special-learner mentoring per hour (config payments.mentoring_rate_min_minor). A price that is not set is null.
 * @return array{tutor_hour: ?int, group_month: ?int, private_month: ?int, special_month: ?int, mentoring_hour: ?int}
 */
function tutoring_from_prices(): array
{
    $rates = tutor_class_rates_safe();
    $hourly = array_filter(array_map(fn ($s) => tutor_class_from_rate($rates, (string) $s), array_keys($rates)), 'is_int');
    $prices = site_safe(fn () => etutor_prices(), []);
    $min = static function (string $kind) use ($prices): ?int {
        if ($prices === []) {
            return null;
        }
        $all = array_filter(array_map(fn ($band) => etutor_band_price($band, $kind)[0], array_keys(ETUTOR_BANDS)), fn ($p) => $p > 0);
        return $all === [] ? null : min($all);
    };
    $mentoring = (int) config('payments.mentoring_rate_min_minor', 0);
    return ['tutor_hour' => $hourly === [] ? null : min($hourly), 'group_month' => $min('cohort'), 'private_month' => $min('private'),
            'special_month' => $min('special'), 'mentoring_hour' => $mentoring > 0 ? $mentoring : null];
}

/** Most learners a class may take: the tier cap for a cohort, one for a private or special class. */
function etutor_class_cap(string $userId, string $kind): int
{
    return $kind === 'cohort' ? (int) etutor_rate(etutor_tier($userId))['max_students'] : 1;
}

/** The educator whose link registered this family, if any (and within the referral window). */
function etutor_registrar(string $payerId): ?string
{
    return db_one('SELECT educator_user_id FROM en_etutor_referrals WHERE user_id = ? AND created_at > DATE_SUB(UTC_TIMESTAMP(3), INTERVAL ? DAY)',
        [$payerId, (int) config('payments.etutor_referral_days', 365)])['educator_user_id'] ?? null;
}

/**
 * How a new place will be paid out, fixed when it is requested:
 * [origin, tier, teacher_share_bps, referrer_user_id|null, referrer_bps].
 * Own = the learner joined this educator through one of their links, or the family registered through this educator's
 * link. Assigned = anything else (IQSkool placed the learner). A different educator who registered the family earns
 * the register add-on share for the first months.
 */
function etutor_share_terms(string $educatorId, string $learnerId, string $payerId): array
{
    $tier = etutor_tier($educatorId);
    $rate = etutor_rate($tier);
    $registrar = etutor_registrar($payerId);
    $joinedByLink = db_one('SELECT link_id FROM en_etutor_students WHERE educator_user_id = ? AND learner_id = ?', [$educatorId, $learnerId])['link_id'] ?? null;
    $own = $joinedByLink !== null || $registrar === $educatorId;
    $referrer = null;
    $refBps = 0;
    if (!$own && $registrar !== null && $registrar !== $educatorId) {
        $referrer = $registrar;
        $refBps = (int) etutor_rate(etutor_tier($registrar))['register_addon_bps'];
    }
    return [$own ? 'own' : 'assigned', $tier, (int) $rate[$own ? 'own_bps' : 'assigned_bps'], $referrer, $refBps];
}

/**
 * Split one month's delivered add-on money (pure; docs/etutor-payouts.md §4). $registerMonth: the learner is still in
 * the registering educator's first months. Returns [teacher, registrar, IQSkool]; the three add up to $gross.
 */
function etutor_month_split(int $gross, int $teacherBps, int $referrerBps, bool $registerMonth): array
{
    $teacher = intdiv($gross * $teacherBps, 10000);
    $registrar = $registerMonth ? intdiv($gross * $referrerBps, 10000) : 0;
    return [$teacher, $registrar, $gross - $teacher - $registrar];
}

/**
 * Credit up to $want paid months of a registered learner to their registering educator, never past the tier's
 * register_months. Returns the months credited now (0 when the first months are used up).
 */
function etutor_credit_months(string $userId, string $learnerKey, string $product, string $educatorId, int $want): int
{
    $limit = (int) etutor_rate(etutor_tier($educatorId))['register_months'];
    return db_tx(function () use ($userId, $learnerKey, $product, $educatorId, $want, $limit): int {
        db_exec('INSERT IGNORE INTO en_etutor_referral_credits (user_id, learner_key, product, educator_user_id) VALUES (?, ?, ?, ?)', [$userId, $learnerKey, $product, $educatorId]);
        $done = (int) db_one('SELECT months_credited FROM en_etutor_referral_credits WHERE user_id = ? AND learner_key = ? AND product = ? FOR UPDATE', [$userId, $learnerKey, $product])['months_credited'];
        $n = max(0, min($want, $limit - $done));
        if ($n > 0) {
            db_exec('UPDATE en_etutor_referral_credits SET months_credited = months_credited + ? WHERE user_id = ? AND learner_key = ? AND product = ?', [$n, $userId, $learnerKey, $product]);
        }
        return $n;
    });
}

/** Book a payout made from IQSkool's own revenue (register add-on share, bonus): revenue:sales → payable:tutors. */
function etutor_book_from_revenue(string $payoutId, int $amount, ?string $orgId): void
{
    if ($amount <= 0) {
        return;
    }
    $txn = uuid7();
    foreach ([['revenue:sales', $amount], ['payable:tutors', -$amount]] as [$account, $minor]) {
        db_exec("INSERT INTO bil_ledger_entries (id, txn_id, account, org_id, amount_minor, currency, source_type, source_id) VALUES (?, ?, ?, ?, ?, 'NGN', 'payout', ?)",
            [uuid7(), $txn, $account, $orgId, $minor, $payoutId]);
    }
}

/**
 * The registering educator's share of a delivered add-on month, if the learner is still in their first months and is
 * taught by another educator. Books a pending payout (from IQSkool's share) and returns the amount.
 */
function etutor_addon_register_share(array $sub, string $period, int $gross): int
{
    if ($sub['referrer_user_id'] === null || (int) $sub['referrer_bps'] <= 0 || $gross <= 0) {
        return 0;
    }
    if (db_one("SELECT 1 AS x FROM en_payouts WHERE source_type = 'referral' AND source_id = ? AND period = ?", [$sub['id'], $period]) !== null) {
        return 0;
    }
    if (etutor_credit_months($sub['payer_user_id'], $sub['learner_id'], 'addon', $sub['referrer_user_id'], 1) === 0) {
        return 0;
    }
    $amount = intdiv($gross * (int) $sub['referrer_bps'], 10000);
    $id = uuid7();
    if ($amount > 0 && db_exec("INSERT IGNORE INTO en_payouts (id, tutor_user_id, source_type, source_id, period, amount_minor, status) VALUES (?, ?, 'referral', ?, ?, ?, 'pending')",
        [$id, $sub['referrer_user_id'], $sub['id'], $period, $amount]) > 0) {
        etutor_book_from_revenue($id, $amount, $sub['org_id']);
        return $amount;
    }
    return 0;
}

/**
 * The registering educator's share of a paid main-plan line: the register plan rate on the learner's first paid months
 * (a 3-month plan bought in month one credits two months: amount × 2 ÷ 3). Booked as a pending payout; the amount
 * comes out of the line's revenue in billing_confirm().
 */
function etutor_plan_register_share(array $invoice, array $line): int
{
    $amount = (int) $line['amount_minor'];
    $months = max(1, (int) $line['term_months']);
    $registrar = $amount > 0 ? etutor_registrar((string) $invoice['buyer_user_id']) : null;
    if ($registrar === null || $registrar === $invoice['buyer_user_id']) {
        return 0;
    }
    $bps = (int) etutor_rate(etutor_tier($registrar))['register_plan_bps'];
    if ($bps <= 0) {
        return 0;
    }
    $credit = etutor_credit_months((string) $invoice['buyer_user_id'], (string) ($line['learner_id'] ?? ''), 'plan', $registrar, $months);
    if ($credit === 0) {
        return 0;
    }
    $share = intdiv($amount * $credit * $bps, $months * 10000);
    $n = db_exec("INSERT IGNORE INTO en_payouts (id, tutor_user_id, source_type, source_id, period, amount_minor, status) VALUES (?, ?, 'referral', ?, ?, ?, 'pending')",
        [uuid7(), $registrar, $line['id'], etutor_period(), $share]);
    return $n > 0 ? $share : 0;
}

/* --- parent ratings and the bonus --------------------------------------------------------------------------------- */

/**
 * A parent rates their child's class for the current month (once per place per month, while the place is active).
 * @return array{ok:bool, error?:string}
 */
function etutor_rate_class(array $user, string $subscriptionId, int $rating, string $comment): array
{
    $s = db_one('SELECT * FROM en_etutor_subscriptions WHERE id = ?', [$subscriptionId]);
    if ($s === null || $s['status'] !== 'active' || !in_array(authz_relation($user, $s['learner_id']), ['guardian', 'self'], true) || !billing_can_pay_for($user, $s['learner_id'])) {
        return ['ok' => false, 'error' => t('etutor.err_rate')];
    }
    if ($rating < 1 || $rating > 5) {
        return ['ok' => false, 'error' => t('tutoring.err_rating')];
    }
    $n = db_exec('INSERT IGNORE INTO en_etutor_ratings (subscription_id, period, educator_user_id, rating, comment, rated_by) VALUES (?, ?, ?, ?, ?, ?)',
        [$subscriptionId, etutor_period(), $s['educator_user_id'], $rating, mb_substr(trim($comment), 0, 500) ?: null, $user['id']]);
    if ($n === 0) {
        return ['ok' => false, 'error' => t('etutor.err_rated')];
    }
    audit('etutor.rated', 'user', $user['id'], 'etutor_subscription', $subscriptionId, ['rating' => $rating], $s['org_id']);
    return ['ok' => true];
}

/** Has this place been rated this month? */
function etutor_rated_this_month(string $subscriptionId): ?int
{
    $r = db_one('SELECT rating FROM en_etutor_ratings WHERE subscription_id = ? AND period = ?', [$subscriptionId, etutor_period()]);
    return $r === null ? null : (int) $r['rating'];
}

/** Aggregate parent rating of an educator over a list of periods: [average stars, ratings, percent of 5 stars]. */
function etutor_rating_summary(string $educatorId, array $periods): array
{
    if ($periods === []) {
        return [null, 0, null];
    }
    $in = implode(',', array_fill(0, count($periods), '?'));
    $r = db_one("SELECT AVG(rating) AS a, COUNT(*) AS n FROM en_etutor_ratings WHERE educator_user_id = ? AND period IN ($in)", array_merge([$educatorId], $periods));
    $n = (int) $r['n'];
    return $n === 0 ? [null, 0, null] : [round((float) $r['a'], 2), $n, round((float) $r['a'] / 5 * 100, 1)];
}

/** The periods with eTutoring payouts for an educator, oldest first, up to and including $period. */
function etutor_paid_periods(string $educatorId, string $period): array
{
    return array_column(db_all("SELECT DISTINCT period FROM en_payouts WHERE tutor_user_id = ? AND source_type = 'etutoring' AND period <= ? ORDER BY period", [$educatorId, $period]), 'period');
}

/**
 * The bonus decision for an educator and month (pure inputs; docs/etutor-payouts.md §6): due when this is a multiple of
 * every_months months with payouts and parents rated the last every_months months at least min_rating_pct (with at least
 * min_ratings ratings). Returns the bonus (bonus_bps of the month's eTutoring payouts) or 0.
 */
function etutor_bonus_amount(int $monthNumber, int $monthPayout, ?float $ratingPct, int $ratings): int
{
    $b = (array) config('payments.etutor_bonus');
    $every = max(1, (int) ($b['every_months'] ?? 5));
    if ($monthNumber <= 0 || $monthNumber % $every !== 0 || $ratingPct === null || $ratingPct < (float) ($b['min_rating_pct'] ?? 70) || $ratings < (int) ($b['min_ratings'] ?? 3)) {
        return 0;
    }
    return intdiv($monthPayout * (int) ($b['bonus_bps'] ?? 5000), 10000);
}

/** Pay the bonus for every educator due one this month (part of the monthly run; safe to re-run). Returns [count, total]. */
function etutor_bonus_run(string $period): array
{
    $count = 0;
    $total = 0;
    $every = max(1, (int) config('payments.etutor_bonus.every_months', 5));
    foreach (db_all("SELECT tutor_user_id, SUM(amount_minor) AS total FROM en_payouts WHERE source_type = 'etutoring' AND period = ? GROUP BY tutor_user_id", [$period]) as $r) {
        $periods = etutor_paid_periods($r['tutor_user_id'], $period);
        [, $n, $pct] = etutor_rating_summary($r['tutor_user_id'], array_slice($periods, -$every));
        $bonus = etutor_bonus_amount(count($periods), (int) $r['total'], $pct, $n);
        if ($bonus <= 0) {
            continue;
        }
        $id = uuid7();
        if (db_exec("INSERT IGNORE INTO en_payouts (id, tutor_user_id, source_type, source_id, period, amount_minor, status) VALUES (?, ?, 'bonus', ?, ?, ?, 'pending')",
            [$id, $r['tutor_user_id'], $r['tutor_user_id'], $period, $bonus]) > 0) {
            etutor_book_from_revenue($id, $bonus, null);
            notify_in_app('user', $r['tutor_user_id'], 'tutoring', t('etutor.n_bonus_title'), t('etutor.n_bonus_body', ['amount' => format_money($bonus), 'pct' => $pct]), '/teach/etutor');
            $count++;
            $total += $bonus;
        }
    }
    return [$count, $total];
}

/* --- catalogue (IQSkool-assigned places) and admin pricing --------------------------------------------------------- */

/** Open priced classes with a free place, for families choosing a class from IQSkool (the learner is "assigned"). */
function etutor_catalogue(string $band = '', string $kind = ''): array
{
    $where = ["o.status = 'open'", 'o.price_band IS NOT NULL'];
    $params = [];
    if (isset(ETUTOR_BANDS[$band])) {
        $where[] = 'o.price_band = ?';
        $params[] = $band;
    }
    if (in_array($kind, ETUTOR_KINDS, true)) {
        $where[] = 'o.class_kind = ?';
        $params[] = $kind;
    }
    $sql = 'SELECT o.*, u.display_name AS educator_name,
                   (SELECT COUNT(*) FROM en_etutor_subscriptions s WHERE s.offer_id = o.id AND s.status = \'active\') AS active_students
            FROM en_etutor_offers o JOIN acc_users u ON u.id = o.educator_user_id AND u.status = \'active\'
            WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(o.class_kind, \'cohort\', \'private\', \'special\'), o.price_band, o.title LIMIT 60';   // sql: fixed fragment (conditions are constants)
    return array_values(array_filter(db_all($sql, $params), fn ($o) => etutor_places_taken($o['id']) < (int) $o['max_students']));
}

/**
 * Admins change prices and shares (/admin/etutor-pricing). $prices: code => naira; $rates: tier => [field => value]
 * with percentages. Applies to places requested from now on; paid places keep their terms.
 * @return array{ok:bool, error?:string}
 */
function etutor_pricing_save(array $staff, array $prices, array $rates): array
{
    $current = etutor_prices(true);
    $errors = [];
    $newPrices = [];
    foreach ($current as $code => $row) {
        $naira = str_replace(',', '', (string) ($prices[$code] ?? ''));
        if (!is_numeric($naira) || (float) $naira < 0 || (float) $naira > 1000000) {
            $errors[] = $row['label'];
            continue;
        }
        $newPrices[$code] = (int) round((float) $naira * 100);
    }
    $newRates = [];
    foreach (etutor_rates(true) as $tier => $row) {
        $in = (array) ($rates[$tier] ?? []);
        $r = [];
        foreach (['own_bps' => 9000, 'assigned_bps' => 9000, 'register_plan_bps' => 5000, 'register_addon_bps' => 5000] as $f => $max) {
            $pct = str_replace(',', '.', (string) ($in[$f] ?? ''));
            $bps = is_numeric($pct) ? (int) round((float) $pct * 100) : -1;
            if ($bps < 0 || $bps > $max) {
                $errors[] = t('etutor.tier_' . $tier);
            }
            $r[$f] = $bps;
        }
        $r['max_students'] = (int) ($in['max_students'] ?? 0);
        $r['register_months'] = (int) ($in['register_months'] ?? -1);
        if ($r['max_students'] < 1 || $r['max_students'] > 50 || $r['register_months'] < 0 || $r['register_months'] > 12 || $r['own_bps'] + $r['register_addon_bps'] > 9000 || $r['assigned_bps'] + $r['register_addon_bps'] > 9000) {
            $errors[] = t('etutor.tier_' . $tier);
        }
        $newRates[$tier] = $r;
    }
    if ($errors !== []) {
        return ['ok' => false, 'error' => t('etutor.err_pricing', ['what' => implode(', ', array_unique($errors))])];
    }
    db_tx(function () use ($newPrices, $newRates, $staff): void {
        foreach ($newPrices as $code => $minor) {
            db_exec('UPDATE en_etutor_prices SET monthly_price_minor = ?, updated_by = ? WHERE code = ?', [$minor, $staff['id'], $code]);
        }
        foreach ($newRates as $tier => $r) {
            db_exec('UPDATE en_etutor_rates SET max_students = ?, own_bps = ?, assigned_bps = ?, register_plan_bps = ?, register_addon_bps = ?, register_months = ?, updated_by = ? WHERE tier = ?',
                [$r['max_students'], $r['own_bps'], $r['assigned_bps'], $r['register_plan_bps'], $r['register_addon_bps'], $r['register_months'], $staff['id'], $tier]);
        }
    });
    // Open classes take the new price for new places (paid places keep theirs).
    foreach (db_all("SELECT id, price_band, class_kind FROM en_etutor_offers WHERE price_band IS NOT NULL AND status <> 'closed'") as $o) {
        db_exec('UPDATE en_etutor_offers SET monthly_price_minor = ? WHERE id = ?', [etutor_band_price($o['price_band'], $o['class_kind'])[0], $o['id']]);
    }
    etutor_prices(true);
    etutor_rates(true);
    audit('etutor.pricing_saved', 'staff', $staff['id'], 'etutor_pricing', null, ['prices' => $newPrices, 'rates' => $newRates]);
    return ['ok' => true];
}

/**
 * What an educator earns per learner per month for each band (their tier, own and assigned), for the hub table and
 * the guide: band => [price, own, assigned].
 */
function etutor_earnings_table(string $tier, string $kind = 'cohort'): array
{
    $rate = etutor_rate($tier);
    $out = [];
    foreach (array_keys(ETUTOR_BANDS) as $band) {
        [$price] = etutor_band_price($band, $kind);
        $out[$band] = [$price, intdiv($price * (int) $rate['own_bps'], 10000), intdiv($price * (int) $rate['assigned_bps'], 10000)];
    }
    return $out;
}
