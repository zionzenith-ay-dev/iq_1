<?php
/**
 * IQSkool — admin and finance consoles (step 0.10): platform overview, users and staff roles, price book changes,
 * feature switches, audit search and export, finance overview and orders. Every change is audited.
 * Refunds live in billing_functions.php; organisation verification in org_functions.php.
 * Spec: docs/roles.md §3 (staff) · docs/billing.md §8 · docs/release-management.md §3 · docs/security.md (audit)
 */
declare(strict_types=1);

/** Staff roles an admin can grant (acc_staff_roles.role). */
const ADMIN_STAFF_ROLES = ['admin', 'safeguarding', 'support', 'finance', 'game_manager', 'exam_manager', 'author', 'ml'];
const ADMIN_USER_STATUSES = ['pending_verification', 'pending_consent', 'active', 'locked', 'deleted'];
/** Largest price an admin can enter, in kobo (₦5,000,000) — guards against a typo with extra zeros. */
const ADMIN_PRICE_MAX_MINOR = 500_000_000;

// --- overview ------------------------------------------------------------------------------------------------------

/** Counts for the admin home: people, sign-ups, queues by team, and health. */
function admin_overview(): array
{
    $n = fn (string $sql, array $p = []): int => (int) (db_one($sql, $p)['n'] ?? 0);
    return [
        'users' => $n("SELECT COUNT(*) AS n FROM acc_users WHERE status <> 'deleted'"),
        'signups_7d' => $n('SELECT COUNT(*) AS n FROM acc_users WHERE created_at > UTC_TIMESTAMP() - INTERVAL 7 DAY'),
        'learners' => $n('SELECT COUNT(*) AS n FROM prf_learner_profiles'),
        'pending_consent' => $n("SELECT COUNT(*) AS n FROM acc_users WHERE status = 'pending_consent'"),
        'locked' => $n("SELECT COUNT(*) AS n FROM acc_users WHERE status = 'locked'"),
        'deletions_due' => $n('SELECT COUNT(*) AS n FROM acc_users WHERE deletion_due_at IS NOT NULL'),
        'orgs_unverified' => $n("SELECT COUNT(*) AS n FROM org_organizations WHERE verified_at IS NULL AND type IN ('school', 'club', 'tutor_org')"),
        'refunds_waiting' => $n("SELECT COUNT(*) AS n FROM bil_refunds WHERE status IN ('requested', 'approved')"),
        'failed_payments_7d' => $n("SELECT COUNT(*) AS n FROM bil_payments WHERE status = 'failed' AND updated_at > UTC_TIMESTAMP() - INTERVAL 7 DAY"),
        'subjects_in_review' => $n("SELECT COUNT(*) AS n FROM en_tutor_subjects WHERE status = 'review'"),
        'webhook_errors' => $n('SELECT COUNT(*) AS n FROM bil_provider_events WHERE error IS NOT NULL AND processed_at IS NULL'),
        'migrations' => $n('SELECT COUNT(*) AS n FROM sys_migrations'),
    ];
}

/** Signs that the platform is healthy, as [label key => ok]. */
function admin_health(): array
{
    return [
        'db' => db_available(),
        'payments' => paystack_mode() !== 'off',
        'mail' => (string) config('mail.driver', '') !== '',
        'storage' => is_writable(IQS_ROOT . '/storage'),
    ];
}

// --- users and staff roles -----------------------------------------------------------------------------------------

/**
 * Users for the admin console, newest first. Filters: q (name or email contains), status, staff (bool: staff only).
 * @return list<array>
 */
function admin_users(array $filters = [], int $limit = 50): array
{
    $where = ['1 = 1'];
    $params = [];
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(u.display_name LIKE ? OR u.email LIKE ?)';
        $like = '%' . addcslashes($q, '%_') . '%';
        array_push($params, $like, $like);
    }
    if (in_array($filters['status'] ?? '', ADMIN_USER_STATUSES, true)) {
        $where[] = 'u.status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['staff'])) {
        $where[] = 'EXISTS (SELECT 1 FROM acc_staff_roles s WHERE s.user_id = u.id)';
    }
    $sql = 'SELECT u.id, u.display_name, u.email, u.role_primary, u.status, u.created_at, u.last_login_at,
                   (SELECT GROUP_CONCAT(s.role ORDER BY s.role) FROM acc_staff_roles s WHERE s.user_id = u.id) AS staff_roles
            FROM acc_users u WHERE ' . implode(' AND ', $where) . ' ORDER BY u.created_at DESC LIMIT ' . max(1, min(200, $limit));   // sql: fixed fragment
    return db_all($sql, $params);
}

/** One user with staff roles and organisation memberships. */
function admin_user(string $id): ?array
{
    $u = db_one('SELECT id, display_name, email, role_primary, status, created_at, last_login_at, deletion_due_at FROM acc_users WHERE id = ?', [$id]);
    if ($u === null) {
        return null;
    }
    $u['staff_roles'] = array_column(db_all('SELECT role FROM acc_staff_roles WHERE user_id = ? ORDER BY role', [$id]), 'role');
    $u['memberships'] = db_all("SELECT o.name, o.type, m.role FROM org_memberships m JOIN org_organizations o ON o.id = m.org_id WHERE m.user_id = ? AND m.status = 'active' ORDER BY o.name", [$id]);
    return $u;
}

/**
 * Lock or unlock an account, or grant or revoke a staff role. Admins cannot lock themselves or remove their own admin
 * role (so there is always a way back in). Locking signs the person out everywhere. Audited.
 * @return array{ok:bool, error?:string}
 */
function admin_user_update(array $staff, string $userId, string $action, string $role = ''): array
{
    $u = admin_user($userId);
    if ($u === null || $u['status'] === 'deleted') {
        return ['ok' => false, 'error' => t('admin.user_missing')];
    }
    $self = $userId === $staff['id'];
    switch ($action) {
        case 'lock':
            if ($self) {
                return ['ok' => false, 'error' => t('admin.not_yourself')];
            }
            db_exec("UPDATE acc_users SET status = 'locked', sessions_valid_after = UTC_TIMESTAMP(3) WHERE id = ?", [$userId]);
            break;
        case 'unlock':
            if ($u['status'] !== 'locked') {
                return ['ok' => false, 'error' => t('admin.not_locked')];
            }
            db_exec("UPDATE acc_users SET status = 'active' WHERE id = ? AND status = 'locked'", [$userId]);
            break;
        case 'grant':
            if (!in_array($role, ADMIN_STAFF_ROLES, true)) {
                return ['ok' => false, 'error' => t('admin.bad_role')];
            }
            db_exec('INSERT IGNORE INTO acc_staff_roles (user_id, role, granted_by) VALUES (?, ?, ?)', [$userId, $role, $staff['id']]);
            break;
        case 'revoke':
            if ($self && $role === 'admin') {
                return ['ok' => false, 'error' => t('admin.not_yourself')];
            }
            db_exec('DELETE FROM acc_staff_roles WHERE user_id = ? AND role = ?', [$userId, $role]);
            break;
        default:
            return ['ok' => false, 'error' => t('admin.bad_action')];
    }
    audit('admin.user_' . $action, 'staff', $staff['id'], 'user', $userId, array_filter(['role' => $role]));
    return ['ok' => true];
}

// --- price book ----------------------------------------------------------------------------------------------------

/** Products with their current prices (all regions), in display order. */
function admin_price_book(): array
{
    $rows = db_all("SELECT p.code, p.name, p.kind, p.tier, p.active, pr.id AS price_id, pr.region_code, pr.currency, pr.amount_minor, pr.billing_interval,
                           pr.interval_count, pr.active_from
                    FROM cat_products p LEFT JOIN cat_prices pr ON pr.product_id = p.id AND pr.active_from <= UTC_TIMESTAMP()
                         AND (pr.active_to IS NULL OR pr.active_to > UTC_TIMESTAMP())
                    ORDER BY p.sort_order, p.code, pr.region_code, pr.interval_count");
    $out = [];
    foreach ($rows as $r) {
        $out[$r['code']] ??= ['code' => $r['code'], 'name' => $r['name'], 'kind' => $r['kind'], 'tier' => $r['tier'], 'active' => (int) $r['active'], 'prices' => []];
        if ($r['price_id'] !== null) {
            $out[$r['code']]['prices'][] = $r;
        }
    }
    return array_values($out);
}

/**
 * Change a price. Prices are never edited in place: the current row is closed and a new one starts now, so receipts
 * and reports keep the price that applied when they were issued. Audited with the old and new amount.
 * @return array{ok:bool, error?:string}
 */
function admin_price_save(array $staff, string $priceId, int $amountMinor): array
{
    if ($amountMinor <= 0 || $amountMinor > ADMIN_PRICE_MAX_MINOR) {
        return ['ok' => false, 'error' => t('admin.bad_price')];
    }
    $old = db_one('SELECT pr.*, p.code FROM cat_prices pr JOIN cat_products p ON p.id = pr.product_id WHERE pr.id = ? AND (pr.active_to IS NULL OR pr.active_to > UTC_TIMESTAMP())', [$priceId]);
    if ($old === null) {
        return ['ok' => false, 'error' => t('admin.price_missing')];
    }
    if ((int) $old['amount_minor'] === $amountMinor) {
        return ['ok' => true];
    }
    db_tx(function () use ($old, $amountMinor): void {
        $now = gmdate('Y-m-d H:i:s');   // whole seconds: price lookups compare with UTC_TIMESTAMP()
        if (substr((string) $old['active_from'], 0, 19) === $now) {
            // Changed again within the same second: correct the row that just started instead of adding another.
            db_exec('UPDATE cat_prices SET amount_minor = ? WHERE id = ?', [$amountMinor, $old['id']]);
            return;
        }
        db_exec('UPDATE cat_prices SET active_to = ? WHERE id = ?', [$now, $old['id']]);
        db_exec('INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [uuid7(), $old['product_id'], $old['region_code'], $old['currency'], $amountMinor, $old['billing_interval'], $old['interval_count'], $old['unit'], $old['discount_bps'], $now]);
    });
    audit('admin.price_changed', 'staff', $staff['id'], 'price', $old['id'], ['product' => $old['code'], 'months' => (int) $old['interval_count'],
        'from' => (int) $old['amount_minor'], 'to' => $amountMinor]);
    return ['ok' => true];
}

// --- feature switches ----------------------------------------------------------------------------------------------

function admin_features(): array
{
    return db_all('SELECT code, description, enabled, depends_on, early_access_org_ids, updated_at FROM sys_feature_switches ORDER BY code');
}

/**
 * Switch a feature on or off for everyone, and set the organisations with early access (ids that exist only).
 * Audited.
 */
function admin_feature_save(array $staff, string $code, bool $enabled, array $earlyOrgIds): bool
{
    $row = db_one('SELECT code, enabled FROM sys_feature_switches WHERE code = ?', [$code]);
    if ($row === null) {
        return false;
    }
    $ids = array_values(array_filter(array_unique(array_map('trim', $earlyOrgIds)), fn ($id) => $id !== '' && org_get($id) !== null));
    db_exec('UPDATE sys_feature_switches SET enabled = ?, early_access_org_ids = ? WHERE code = ?', [$enabled ? 1 : 0, json_encode($ids), $code]);
    audit('admin.feature_' . ($enabled ? 'on' : 'off'), 'staff', $staff['id'], 'feature', null, ['code' => $code, 'early_access' => count($ids)]);
    return true;
}

// --- audit log -----------------------------------------------------------------------------------------------------

/**
 * Search the audit log, newest first. Filters: action (prefix, e.g. "billing."), actor (email), target (id), days.
 * @return list<array>
 */
function admin_audit_search(array $filters = [], int $limit = 100): array
{
    $where = ['a.at > UTC_TIMESTAMP() - INTERVAL ? DAY'];
    $params = [max(1, min(400, (int) ($filters['days'] ?? 30)))];
    if (trim((string) ($filters['action'] ?? '')) !== '') {
        $where[] = 'a.action LIKE ?';
        $params[] = addcslashes(trim((string) $filters['action']), '%_') . '%';
    }
    if (trim((string) ($filters['actor'] ?? '')) !== '') {
        $where[] = 'u.email = ?';
        $params[] = mb_strtolower(trim((string) $filters['actor']));
    }
    if (trim((string) ($filters['target'] ?? '')) !== '') {
        $where[] = 'a.target_id = ?';
        $params[] = trim((string) $filters['target']);
    }
    $sql = 'SELECT a.at, a.actor_type, a.action, a.target_type, a.target_id, a.details, u.email AS actor_email
            FROM aud_audit_log a LEFT JOIN acc_users u ON u.id = a.actor_id
            WHERE ' . implode(' AND ', $where) . ' ORDER BY a.at DESC LIMIT ' . max(1, min(5000, $limit));   // sql: fixed fragment
    return db_all($sql, $params);
}

/** Audit rows as CSV text (for the export button). Cells that start with = + - @ are prefixed so spreadsheets don't run them. */
function admin_audit_csv(array $rows): string
{
    $safe = fn ($v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
    $fh = fopen('php://temp', 'w+');
    fputcsv($fh, ['at', 'actor_type', 'actor', 'action', 'target_type', 'target_id', 'details'], ',', '"', '');
    foreach ($rows as $r) {
        fputcsv($fh, array_map($safe, [$r['at'], $r['actor_type'], $r['actor_email'] ?? '', $r['action'], $r['target_type'] ?? '', $r['target_id'] ?? '', $r['details'] ?? '']), ',', '"', '');
    }
    rewind($fh);
    return (string) stream_get_contents($fh);
}

// --- role preview --------------------------------------------------------------------------------------------------

/** A role's dashboard structure for the read-only preview: groups, items, and whether each page is built. */
function admin_role_preview(string $role): ?array
{
    require_once IQS_ROOT . '/includes/docs_functions.php';   // file_build_status(): not loaded on every request
    $cfg = dashboards_config();
    $def = $cfg['roles'][$role] ?? null;
    if ($def === null) {
        return null;
    }
    foreach ($def['groups'] as &$g) {
        foreach ($g['items'] as &$item) {
            $file = is_file(IQS_ROOT . '/public' . $item['path'] . '.php') ? 'public' . $item['path'] . '.php' : 'public' . $item['path'] . '/index.php';
            $item['build'] = file_build_status($file);
        }
        unset($item);
    }
    unset($g);
    return $def;
}

// --- finance -------------------------------------------------------------------------------------------------------

/** Finance overview: cash in, monthly plan revenue, active plans, failed payments, refunds, plans ending without renewal. */
function finance_overview(): array
{
    $one = fn (string $sql): int => (int) (db_one($sql)['n'] ?? 0);
    return [
        'revenue_30d' => $one("SELECT COALESCE(SUM(total_minor), 0) AS n FROM bil_invoices WHERE status = 'paid' AND paid_at > UTC_TIMESTAMP() - INTERVAL 30 DAY"),
        'mrr' => $one("SELECT COALESCE(SUM(CAST(JSON_VALUE(limits, '$.monthly_revenue_minor') AS UNSIGNED)), 0) AS n FROM bil_entitlements
                       WHERE feature = 'plan' AND starts_at <= UTC_TIMESTAMP() AND expires_at > UTC_TIMESTAMP()"),
        'active_plans' => $one("SELECT COUNT(DISTINCT learner_id) AS n FROM bil_entitlements WHERE feature = 'plan' AND starts_at <= UTC_TIMESTAMP() AND expires_at > UTC_TIMESTAMP()"),
        'failed_30d' => $one("SELECT COUNT(*) AS n FROM bil_payments WHERE status = 'failed' AND updated_at > UTC_TIMESTAMP() - INTERVAL 30 DAY"),
        'refunds_waiting' => $one("SELECT COUNT(*) AS n FROM bil_refunds WHERE status IN ('requested', 'approved')"),
        'refunded_30d' => $one("SELECT COALESCE(SUM(amount_minor), 0) AS n FROM bil_refunds WHERE status = 'processed' AND updated_at > UTC_TIMESTAMP() - INTERVAL 30 DAY"),
        'ending_14d' => $one("SELECT COUNT(*) AS n FROM bil_subscriptions s WHERE s.status = 'active' AND s.current_period_end BETWEEN UTC_TIMESTAMP() AND UTC_TIMESTAMP() + INTERVAL 14 DAY"),
    ];
}

/** Recent failed payments with the buyer, for follow-up. */
function finance_failed_payments(int $limit = 10): array
{
    return db_all("SELECT i.id, i.number, i.total_minor, p.updated_at, u.display_name, u.email FROM bil_payments p JOIN bil_invoices i ON i.id = p.invoice_id
                   LEFT JOIN acc_users u ON u.id = i.buyer_user_id WHERE p.status = 'failed' ORDER BY p.updated_at DESC LIMIT " . max(1, min(100, $limit)));   // sql: fixed fragment
}

/**
 * Orders (invoices) for finance, newest first. Filters: q (invoice number or buyer email), status.
 * @return list<array>
 */
function finance_orders(array $filters = [], int $limit = 50): array
{
    $where = ['1 = 1'];
    $params = [];
    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(i.number = ? OR u.email = ?)';
        array_push($params, strtoupper($q), mb_strtolower($q));
    }
    if (in_array($filters['status'] ?? '', ['open', 'paid', 'void', 'uncollectible', 'draft'], true)) {
        $where[] = 'i.status = ?';
        $params[] = $filters['status'];
    }
    $sql = 'SELECT i.id, i.number, i.status, i.total_minor, i.issued_at, i.paid_at, u.display_name, u.email,
                   (SELECT COALESCE(SUM(r.amount_minor), 0) FROM bil_refunds r JOIN bil_payments p ON p.id = r.payment_id WHERE p.invoice_id = i.id AND r.status = \'processed\') AS refunded
            FROM bil_invoices i LEFT JOIN acc_users u ON u.id = i.buyer_user_id
            WHERE ' . implode(' AND ', $where) . ' ORDER BY i.issued_at DESC LIMIT ' . max(1, min(200, $limit));   // sql: fixed fragment
    return db_all($sql, $params);
}

/** One order with its lines, payment and refunds (finance view; any buyer). */
function finance_order(string $invoiceId): ?array
{
    $inv = db_one('SELECT i.*, u.display_name, u.email FROM bil_invoices i LEFT JOIN acc_users u ON u.id = i.buyer_user_id WHERE i.id = ?', [$invoiceId]);
    if ($inv === null) {
        return null;
    }
    $inv['lines'] = db_all('SELECT * FROM bil_invoice_lines WHERE invoice_id = ? ORDER BY amount_minor DESC', [$invoiceId]);
    $inv['payment'] = db_one("SELECT * FROM bil_payments WHERE invoice_id = ? AND status = 'succeeded' ORDER BY created_at DESC LIMIT 1", [$invoiceId]);
    $inv['refunds'] = billing_refunds(['invoice' => $invoiceId]);
    return $inv;
}
