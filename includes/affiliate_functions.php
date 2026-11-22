<?php
/**
 * IQSkool — affiliate partners (step 2.7): partner records with commission and privacy review, the adult-only click
 * (a random token per click, the user id and a hashed IP — never sent to the partner), conversions imported from the
 * partner's CSV report or posted back by the partner (HMAC-signed), and the per-partner summary finance reconciles.
 * Children never see or reach affiliate links (SG-09): the click refuses learners and visitors.
 * Spec: docs/resource-hub.md §4 · docs/a0_dev.md step 2.7 · docs/privacy-engineering.md
 */
declare(strict_types=1);

const AFF_STATUSES = ['pending', 'active', 'paused', 'ended'];
const AFF_CONVERSION_STATUSES = ['pending', 'approved', 'paid', 'reversed'];
const AFF_IMPORT_MAX_ROWS = 2000;

/** Partners with their item, click and conversion totals (last 90 days for clicks). */
function aff_partners(): array
{
    return db_all("SELECT p.*,
                   (SELECT COUNT(*) FROM rs_items i WHERE i.affiliate_partner_id = p.id AND i.status = 'published') AS items,
                   (SELECT COUNT(*) FROM rs_affiliate_clicks c WHERE c.partner_id = p.id AND c.created_at > UTC_TIMESTAMP(3) - INTERVAL 90 DAY) AS clicks_90d,
                   (SELECT COUNT(*) FROM rs_affiliate_conversions v WHERE v.partner_id = p.id AND v.status <> 'reversed') AS conversions,
                   (SELECT COALESCE(SUM(v.commission_minor), 0) FROM rs_affiliate_conversions v WHERE v.partner_id = p.id AND v.status IN ('pending', 'approved')) AS commission_due,
                   (SELECT COALESCE(SUM(v.commission_minor), 0) FROM rs_affiliate_conversions v WHERE v.partner_id = p.id AND v.status = 'paid') AS commission_paid
                   FROM rs_affiliate_partners p ORDER BY p.status = 'active' DESC, p.name");
}

function aff_partner(string $id): ?array
{
    return db_one('SELECT * FROM rs_affiliate_partners WHERE id = ?', [$id]);
}

/**
 * Create or update a partner. A partner can only be made active once its privacy review is recorded.
 * @return array{ok:bool, errors?:array<string,string>, id?:string}
 */
function aff_partner_save(array $staff, array $input): array
{
    $id = (string) ($input['id'] ?? '');
    $existing = $id !== '' ? aff_partner($id) : null;
    if ($id !== '' && $existing === null) {
        return ['ok' => false, 'errors' => ['name' => t('admin.aff_err_missing')]];
    }
    $name = trim((string) ($input['name'] ?? ''));
    $website = trim((string) ($input['website'] ?? ''));
    $bps = (string) ($input['commission_pct'] ?? '');
    $days = (string) ($input['cookie_days'] ?? '30');
    $status = (string) ($input['status'] ?? 'pending');
    $errors = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 160) {
        $errors['name'] = t('admin.aff_err_name');
    }
    if ($website !== '' && (!filter_var($website, FILTER_VALIDATE_URL) || !str_starts_with($website, 'https://'))) {
        $errors['website'] = t('admin.aff_err_website');
    }
    if (!is_numeric($bps) || (float) $bps < 0 || (float) $bps > 50) {
        $errors['commission_pct'] = t('admin.aff_err_commission');
    }
    if (!ctype_digit($days) || (int) $days < 1 || (int) $days > 90) {
        $errors['cookie_days'] = t('admin.aff_err_cookie');
    }
    if (!in_array($status, AFF_STATUSES, true)) {
        $errors['status'] = t('common.validation.in');
    }
    $reviewed = !empty($input['privacy_reviewed']) || ($existing['privacy_reviewed_at'] ?? null) !== null;
    if ($status === 'active' && !$reviewed) {
        $errors['status'] = t('admin.aff_err_review');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $fields = [$name, mb_substr(trim((string) ($input['programme'] ?? '')), 0, 160), $website ?: null, (int) round((float) $bps * 100), (int) $days,
               mb_substr(trim((string) ($input['payout_terms'] ?? '')), 0, 255), mb_substr(trim((string) ($input['contract_ref'] ?? '')), 0, 120) ?: null, $status];
    if ($existing === null) {
        $id = uuid7();
        db_exec('INSERT INTO rs_affiliate_partners (id, name, programme, website, commission_bps, cookie_days, payout_terms, contract_ref, status, privacy_reviewed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ' . (!empty($input['privacy_reviewed']) ? 'UTC_TIMESTAMP(3)' : 'NULL') . ')', [$id, ...$fields]);
    } else {
        db_exec('UPDATE rs_affiliate_partners SET name = ?, programme = ?, website = ?, commission_bps = ?, cookie_days = ?, payout_terms = ?, contract_ref = ?, status = ?'
            . (!empty($input['privacy_reviewed']) && $existing['privacy_reviewed_at'] === null ? ', privacy_reviewed_at = UTC_TIMESTAMP(3)' : '') . ' WHERE id = ?', [...$fields, $id]);
    }
    audit('affiliate.partner_saved', 'staff', $staff['id'], 'affiliate_partner', $id, ['status' => $status]);
    return ['ok' => true, 'id' => $id];
}

/**
 * Record an adult's click on an affiliate item and return the partner URL to send them to (with our click token so the
 * partner can report conversions against it), or null when the click is not allowed: no signed-in adult, not an
 * affiliate item, or the partner isn't active and privacy-reviewed.
 */
function aff_click(?array $user, string $slug): ?string
{
    if ($user === null || !rh_can_see_affiliate_links()) {
        return null;
    }
    $item = db_one("SELECT i.id, i.affiliate_url, p.id AS partner_id FROM rs_items i JOIN rs_affiliate_partners p ON p.id = i.affiliate_partner_id
                    WHERE i.slug = ? AND i.ownership = 'affiliate' AND i.status = 'published' AND p.status = 'active' AND p.privacy_reviewed_at IS NOT NULL", [$slug]);
    if ($item === null || !str_starts_with((string) $item['affiliate_url'], 'https://')) {
        return null;
    }
    $token = bin2hex(random_bytes(16));
    db_exec('INSERT INTO rs_affiliate_clicks (id, item_id, partner_id, user_id, click_token, ip_hash) VALUES (?, ?, ?, ?, ?, ?)',
        [uuid7(), $item['id'], $item['partner_id'], $user['id'], $token, client_ip_hash()]);
    $url = (string) $item['affiliate_url'];
    return $url . (str_contains($url, '?') ? '&' : '?') . 'subid=' . $token;
}

/**
 * Store one conversion (idempotent on partner + partner reference). The commission is the partner's rate on the sale
 * unless the partner reports one. Clicks must be ours and within the partner's cookie window when given.
 * @return string inserted | updated | skipped
 */
function aff_conversion_record(string $partnerId, array $row): string
{
    $p = aff_partner($partnerId);
    $ref = trim((string) ($row['partner_ref'] ?? ''));
    $sale = (int) ($row['sale_minor'] ?? -1);
    $status = (string) ($row['status'] ?? 'pending');
    if ($p === null || $ref === '' || mb_strlen($ref) > 120 || $sale < 0 || !in_array($status, AFF_CONVERSION_STATUSES, true)) {
        return 'skipped';
    }
    $token = (string) ($row['click_token'] ?? '');
    if ($token !== '' && db_one('SELECT id FROM rs_affiliate_clicks WHERE click_token = ? AND partner_id = ? AND created_at > UTC_TIMESTAMP(3) - INTERVAL ? DAY',
        [$token, $partnerId, (int) $p['cookie_days'] + 1]) === null) {
        $token = '';   // not one of our clicks (or too old): keep the sale, without the click link
    }
    $commission = isset($row['commission_minor']) && $row['commission_minor'] !== '' ? (int) $row['commission_minor'] : intdiv($sale * (int) $p['commission_bps'], 10000);
    $reported = (string) ($row['reported_at'] ?? '') !== '' && strtotime((string) $row['reported_at']) ? gmdate('Y-m-d H:i:s', (int) strtotime((string) $row['reported_at'])) : gmdate('Y-m-d H:i:s');
    $existing = db_one('SELECT id, status FROM rs_affiliate_conversions WHERE partner_id = ? AND partner_ref = ?', [$partnerId, $ref]);
    if ($existing === null) {
        db_exec('INSERT INTO rs_affiliate_conversions (id, partner_id, click_token, partner_ref, sale_minor, commission_minor, currency, status, reported_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [uuid7(), $partnerId, $token ?: null, $ref, $sale, $commission, strtoupper((string) ($row['currency'] ?? 'NGN')) ?: 'NGN', $status, $reported]);
        return 'inserted';
    }
    if ($existing['status'] === 'paid' && $status !== 'reversed') {
        return 'skipped';   // paid conversions only change if the partner reverses them
    }
    db_exec('UPDATE rs_affiliate_conversions SET sale_minor = ?, commission_minor = ?, status = ? WHERE id = ?', [$sale, $commission, $status, $existing['id']]);
    return 'updated';
}

/**
 * Import a partner's conversions report (CSV with a header row: partner_ref, sale (naira, e.g. 2500.00), status,
 * click_token or subid, commission (optional), date (optional)).
 * @return array{ok:bool, error?:string, inserted?:int, updated?:int, skipped?:int, lines?:list<int>}
 */
function aff_conversions_import(array $staff, string $partnerId, string $csv): array
{
    if (aff_partner($partnerId) === null) {
        return ['ok' => false, 'error' => t('admin.aff_err_missing')];
    }
    $lines = preg_split('/\R/', trim($csv)) ?: [];
    if (count($lines) < 2 || count($lines) > AFF_IMPORT_MAX_ROWS + 1) {
        return ['ok' => false, 'error' => t('admin.aff_err_csv', ['max' => AFF_IMPORT_MAX_ROWS])];
    }
    $head = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv(array_shift($lines), ',', '"', ''));
    $col = fn (array $r, string ...$names) => (function () use ($r, $names, $head) {
        foreach ($names as $n) {
            $i = array_search($n, $head, true);
            if ($i !== false && isset($r[$i])) {
                return trim((string) $r[$i]);
            }
        }
        return '';
    })();
    if (!in_array('partner_ref', $head, true) || !array_intersect(['sale', 'amount'], $head)) {
        return ['ok' => false, 'error' => t('admin.aff_err_columns')];
    }
    $out = ['ok' => true, 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'lines' => []];
    foreach ($lines as $n => $line) {
        if (trim($line) === '') {
            continue;
        }
        $r = str_getcsv($line, ',', '"', '');
        $sale = $col($r, 'sale', 'amount');
        $commission = $col($r, 'commission');
        $result = aff_conversion_record($partnerId, ['partner_ref' => $col($r, 'partner_ref'), 'sale_minor' => is_numeric($sale) ? (int) round((float) $sale * 100) : -1,
            'status' => strtolower($col($r, 'status') ?: 'pending'), 'click_token' => $col($r, 'click_token', 'subid'),
            'commission_minor' => is_numeric($commission) ? (int) round((float) $commission * 100) : '', 'currency' => $col($r, 'currency') ?: 'NGN', 'reported_at' => $col($r, 'date')]);
        $out[$result]++;
        if ($result === 'skipped') {
            $out['lines'][] = $n + 2;
        }
    }
    audit('affiliate.conversions_imported', 'staff', $staff['id'], 'affiliate_partner', $partnerId, ['inserted' => $out['inserted'], 'updated' => $out['updated'], 'skipped' => $out['skipped']]);
    return $out;
}

/** Postback signature: HMAC-SHA256 of the raw body with the shared secret, hex, in X-IQS-Signature. */
function aff_postback_signature_valid(string $raw, string $signature, ?string $secret = null): bool
{
    $secret ??= (string) config('payments.affiliate_postback_secret');
    return $secret !== '' && $signature !== '' && hash_equals(hash_hmac('sha256', $raw, $secret), strtolower($signature));
}

/** Recent conversions for finance (newest first). */
function aff_conversions(string $partnerId = '', int $limit = 100): array
{
    return db_all('SELECT v.*, p.name AS partner FROM rs_affiliate_conversions v JOIN rs_affiliate_partners p ON p.id = v.partner_id
                   WHERE (? = \'\' OR v.partner_id = ?) ORDER BY v.reported_at DESC LIMIT ' . max(1, min(500, $limit)), [$partnerId, $partnerId]);
}

/** Mark approved conversions of a partner as paid (after the commission payout arrives). Returns how many. */
function aff_mark_paid(array $staff, string $partnerId): int
{
    $n = db_exec("UPDATE rs_affiliate_conversions SET status = 'paid' WHERE partner_id = ? AND status = 'approved'", [$partnerId]);
    audit('affiliate.commission_paid', 'staff', $staff['id'], 'affiliate_partner', $partnerId, ['conversions' => $n]);
    return $n;
}
