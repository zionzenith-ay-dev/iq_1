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
    $rows = db_all('SELECT p.code, p.name, p.kind, p.tier, p.active, pr.id AS price_id, pr.region_code, pr.currency, pr.amount_minor, pr.billing_interval,
                           pr.interval_count, pr.active_from
                    FROM cat_products p LEFT JOIN cat_prices pr ON pr.product_id = p.id AND pr.active_from <= UTC_TIMESTAMP()
                         AND (pr.active_to IS NULL OR pr.active_to > UTC_TIMESTAMP())
                    ORDER BY p.sort_order, p.code, pr.region_code, pr.interval_count');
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

// --- data requests (step L.1): deletion queue and exports --------------------------------------------------------

/** Legal deadline for completing a deletion after the request (privacy-engineering.md §3). */
const ADMIN_DELETION_DEADLINE_DAYS = 30;

/** Deletion requests waiting (soonest first, with days left and whether past the legal deadline) and recent data exports. */
function admin_data_requests(): array
{
    $deletions = db_all('SELECT id, display_name, email, deletion_requested_at, deletion_due_at,
                                DATEDIFF(deletion_due_at, UTC_TIMESTAMP()) AS days_to_due,
                                DATEDIFF(deletion_requested_at + INTERVAL ' . ADMIN_DELETION_DEADLINE_DAYS . " DAY, UTC_TIMESTAMP()) AS days_to_deadline
                         FROM acc_users WHERE deletion_due_at IS NOT NULL AND status <> 'deleted' ORDER BY deletion_due_at LIMIT 200");   // sql: fixed fragment
    $exports = db_all("SELECT a.at, a.actor_id, u.display_name, u.email FROM aud_audit_log a LEFT JOIN acc_users u ON u.id = a.actor_id
                       WHERE a.action = 'account.exported' AND a.at > UTC_TIMESTAMP() - INTERVAL 90 DAY ORDER BY a.at DESC LIMIT 100");
    $erased = (int) (db_one("SELECT COUNT(*) AS n FROM aud_audit_log WHERE action = 'account.erased' AND at > UTC_TIMESTAMP() - INTERVAL 90 DAY")['n'] ?? 0);
    return ['deletions' => $deletions, 'exports' => $exports, 'erased_90d' => $erased];
}

// --- broadcasts (step L.1) ----------------------------------------------------------------------------------------

const ADMIN_BROADCAST_AUDIENCES = ['adults', 'parents', 'teachers', 'tutors', 'schools', 'staff', 'learners'];

/**
 * Schedule an announcement (or send it now when $when is empty). Messages to learners must be ticked as child-safe.
 * @return array{ok:bool, errors?:array<string,string>, id?:string, sent?:int}
 */
function admin_broadcast_create(array $staff, array $input): array
{
    $title = trim((string) ($input['title'] ?? ''));
    $body = trim((string) ($input['body'] ?? ''));
    $audience = (string) ($input['audience'] ?? '');
    $link = trim((string) ($input['link'] ?? ''));
    $when = trim((string) ($input['when'] ?? ''));
    $errors = [];
    if (mb_strlen($title) < 3 || mb_strlen($title) > 160) {
        $errors['title'] = t('admin.bc_title_err');
    }
    if (mb_strlen($body) > 500) {
        $errors['body'] = t('admin.bc_body_err');
    }
    if (!in_array($audience, ADMIN_BROADCAST_AUDIENCES, true)) {
        $errors['audience'] = t('admin.bc_audience_err');
    } elseif ($audience === 'learners' && empty($input['child_safe'])) {
        $errors['audience'] = t('admin.bc_child_safe_err');
    }
    if ($link !== '' && !preg_match('#^/[A-Za-z0-9/_\-?=&.%]*$#', $link)) {
        $errors['link'] = t('admin.bc_link_err');
    }
    $at = $when === '' ? gmdate('Y-m-d H:i:s') : (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $when) ? str_replace('T', ' ', $when) . ':00' : null);
    if ($at === null || ($when !== '' && $at < gmdate('Y-m-d H:i:s'))) {
        $errors['when'] = t('admin.bc_when_err');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    db_exec("INSERT INTO ntf_broadcasts (id, title, body, link, audience, status, scheduled_at, created_by) VALUES (?, ?, ?, ?, ?, 'scheduled', ?, ?)",
        [$id, $title, $body, $link ?: null, $audience, $at, $staff['id']]);
    audit('admin.broadcast_created', 'staff', $staff['id'], 'broadcast', $id, ['audience' => $audience, 'now' => $when === '']);
    $sent = $when === '' ? admin_broadcast_send($id) : 0;
    return ['ok' => true, 'id' => $id, 'sent' => $sent];
}

/** Recipients for an audience: [type, id] pairs. Only active accounts; learners are all learner profiles. */
function admin_broadcast_recipients(string $audience): array
{
    $rows = match ($audience) {
        'adults' => db_all("SELECT 'user' AS t, id FROM acc_users WHERE status = 'active' AND role_primary <> 'learner'"),
        'parents' => db_all("SELECT DISTINCT 'user' AS t, u.id FROM acc_users u JOIN prf_guardian_links g ON g.guardian_user_id = u.id WHERE u.status = 'active'"),
        'teachers' => db_all("SELECT DISTINCT 'user' AS t, u.id FROM acc_users u LEFT JOIN org_memberships m ON m.user_id = u.id AND m.status = 'active'
                              WHERE u.status = 'active' AND (u.role_primary = 'teacher' OR m.role IN ('teacher', 'appraiser'))"),
        'tutors' => db_all("SELECT 'user' AS t, u.id FROM acc_users u WHERE u.status = 'active' AND (u.role_primary = 'tutor' OR EXISTS (SELECT 1 FROM en_tutors t WHERE t.user_id = u.id))"),
        'schools' => db_all("SELECT DISTINCT 'user' AS t, u.id FROM acc_users u JOIN org_memberships m ON m.user_id = u.id WHERE u.status = 'active' AND m.status = 'active' AND m.role = 'school_admin'"),
        'staff' => db_all("SELECT DISTINCT 'user' AS t, u.id FROM acc_users u JOIN acc_staff_roles s ON s.user_id = u.id WHERE u.status = 'active'"),
        'learners' => db_all("SELECT 'learner' AS t, id FROM prf_learner_profiles"),
        default => [],
    };
    return array_map(fn ($r) => [(string) $r['t'], (string) $r['id']], $rows);
}

/** Send one broadcast now (idempotent per recipient). Returns how many notifications were added. */
function admin_broadcast_send(string $id): int
{
    $b = db_one("SELECT * FROM ntf_broadcasts WHERE id = ? AND status = 'scheduled'", [$id]);
    if ($b === null) {
        return 0;
    }
    $sent = 0;
    foreach (admin_broadcast_recipients((string) $b['audience']) as [$type, $rid]) {
        $sent += notify_in_app($type, $rid, 'product_news', (string) $b['title'], (string) $b['body'], $b['link'], "bc:$id") ? 1 : 0;
    }
    db_exec("UPDATE ntf_broadcasts SET status = 'sent', sent_at = UTC_TIMESTAMP(3), sent_count = sent_count + ? WHERE id = ?", [$sent, $id]);
    return $sent;
}

/** Send every scheduled broadcast that is due (scripts/broadcasts-send.php). Returns the number of broadcasts sent. */
function admin_broadcasts_send_due(): int
{
    $n = 0;
    foreach (db_all("SELECT id FROM ntf_broadcasts WHERE status = 'scheduled' AND scheduled_at <= UTC_TIMESTAMP() ORDER BY scheduled_at LIMIT 50") as $b) {
        admin_broadcast_send((string) $b['id']);
        $n++;
    }
    return $n;
}

function admin_broadcasts(): array
{
    return db_all('SELECT b.*, u.display_name AS author FROM ntf_broadcasts b LEFT JOIN acc_users u ON u.id = b.created_by ORDER BY b.scheduled_at DESC LIMIT 100');
}

function admin_broadcast_cancel(array $staff, string $id): bool
{
    $n = db_exec("UPDATE ntf_broadcasts SET status = 'cancelled' WHERE id = ? AND status = 'scheduled'", [$id]);
    if ($n > 0) {
        audit('admin.broadcast_cancelled', 'staff', $staff['id'], 'broadcast', $id);
    }
    return $n > 0;
}

// --- AI configuration (step 2.3) ----------------------------------------------------------------------------------

/** The self-hosted AI set-up for the console: gateway reachability, models, prompts, eval gate, feature switches. */
function admin_ai_overview(bool $probe = true): array
{
    $cfg = (array) config('ai');
    $url = (string) ($cfg['gateway_url'] ?? '');
    $gateway = ['configured' => $url !== '', 'reachable' => null];
    if ($url !== '' && $probe && preg_match('#^https?://#', $url)) {
        $ch = curl_init(rtrim($url, '/') . (string) ($cfg['health_path'] ?? '/health'));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS]);
        curl_exec($ch);
        $gateway['reachable'] = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE) === 200;
        curl_close($ch);
    }
    $switches = [];
    foreach ((array) ($cfg['features'] ?? []) as $code => $label) {
        $row = db_one('SELECT enabled FROM sys_feature_switches WHERE code = ?', [$code]);
        $switches[] = ['code' => $code, 'label' => $label, 'exists' => $row !== null, 'enabled' => (bool) ($row['enabled'] ?? false)];
    }
    return ['gateway' => $gateway, 'models' => (array) ($cfg['models'] ?? []), 'prompts' => (array) ($cfg['prompts'] ?? []),
            'eval_gate' => (array) ($cfg['eval_gate'] ?? []), 'switches' => $switches];
}

// --- Resource Hub catalogue and review (step 2.7) -----------------------------------------------------------------

const ADMIN_RS_STATUSES = ['draft', 'in_review', 'published', 'coming_soon', 'retired'];
const ADMIN_RS_FORMATS = ['epub', 'pdf', 'web_app', 'download', 'licence_key', 'physical'];

function admin_rs_items(array $filters = []): array
{
    $where = ['1 = 1'];
    $params = [];
    if (in_array($filters['status'] ?? '', ADMIN_RS_STATUSES, true)) {
        $where[] = 'i.status = ?';
        $params[] = $filters['status'];
    }
    if (in_array($filters['ownership'] ?? '', ['own', 'affiliate'], true)) {
        $where[] = 'i.ownership = ?';
        $params[] = $filters['ownership'];
    }
    $sql = 'SELECT i.*, (SELECT COUNT(*) FROM rs_licence_keys k WHERE k.item_id = i.id) AS keys_total,
                   (SELECT COUNT(*) FROM rs_library_items l WHERE l.item_id = i.id) AS in_libraries
            FROM rs_items i WHERE ' . implode(' AND ', $where) . " ORDER BY FIELD(i.status, 'in_review', 'draft', 'coming_soon', 'published', 'retired'), i.title LIMIT 300";   // sql: fixed fragment
    return db_all($sql, $params);
}

/**
 * Create or edit a Resource Hub item. Edits to a published item send it back for review. Affiliate items are for
 * adults only (SG-09) and need a partner link; they never sit in a child's library.
 * @return array{ok:bool, errors?:array, id?:string}
 */
function admin_rs_item_save(array $staff, array $input, ?string $id = null): array
{
    $v = ['title' => trim((string) ($input['title'] ?? '')), 'slug' => strtolower(trim((string) ($input['slug'] ?? ''))), 'summary' => trim((string) ($input['summary'] ?? '')),
          'category_code' => (string) ($input['category_code'] ?? ''), 'ownership' => (string) ($input['ownership'] ?? 'own'), 'format' => (string) ($input['format'] ?? ''),
          'min_age' => (int) ($input['min_age'] ?? 5), 'max_age' => (int) ($input['max_age'] ?? 18), 'audience' => (string) ($input['audience'] ?? 'learner'),
          'included_in_tier' => (string) ($input['included_in_tier'] ?? ''), 'price' => trim((string) ($input['price'] ?? '')), 'affiliate_url' => trim((string) ($input['affiliate_url'] ?? '')),
          'licence' => trim((string) ($input['licence'] ?? 'iqskool')), 'creator' => trim((string) ($input['creator'] ?? ''))];
    $e = [];
    if (mb_strlen($v['title']) < 3) {
        $e['title'] = t('admin.rs_err_title');
    }
    if (!preg_match('/^[a-z0-9][a-z0-9-]{2,99}$/', $v['slug'])) {
        $e['slug'] = t('admin.rs_err_slug');
    } elseif (db_one('SELECT id FROM rs_items WHERE slug = ? AND id <> ?', [$v['slug'], $id ?? '']) !== null) {
        $e['slug'] = t('admin.rs_err_slug_taken');
    }
    if (db_one('SELECT code FROM rs_categories WHERE code = ?', [$v['category_code']]) === null) {
        $e['category_code'] = t('admin.rs_err_category');
    }
    if (!in_array($v['ownership'], ['own', 'affiliate'], true)) {
        $e['ownership'] = t('admin.rs_err_category');
    }
    if (!in_array($v['format'], ADMIN_RS_FORMATS, true)) {
        $e['format'] = t('admin.rs_err_format');
    }
    if ($v['min_age'] < 5 || $v['max_age'] > 18 || $v['min_age'] > $v['max_age']) {
        $e['min_age'] = t('admin.rs_err_ages');
    }
    if (!in_array($v['audience'], ['learner', 'parent', 'teacher', 'school'], true)) {
        $e['audience'] = t('admin.rs_err_category');
    }
    if ($v['ownership'] === 'affiliate') {
        if (!preg_match('#^https://#', $v['affiliate_url'])) {
            $e['affiliate_url'] = t('admin.rs_err_affiliate');
        }
        if ($v['audience'] === 'learner') {
            $e['audience'] = t('admin.rs_err_affiliate_adults');
        }
    }
    if ($v['included_in_tier'] !== '' && !in_array($v['included_in_tier'], ['free', 'pro', 'elite', 'genius'], true)) {
        $e['included_in_tier'] = t('admin.rs_err_category');
    }
    if ($v['price'] !== '' && (!ctype_digit($v['price']) || (int) $v['price'] < 1 || (int) $v['price'] > 1000000)) {
        $e['price'] = t('admin.bad_price');
    }
    if ($e !== []) {
        return ['ok' => false, 'errors' => $e];
    }
    $price = $v['price'] === '' ? null : (int) $v['price'] * 100;
    $params = [$v['slug'], $v['category_code'], $v['ownership'], mb_substr($v['title'], 0, 200), mb_substr($v['summary'], 0, 600), $v['creator'] ?: null, $v['min_age'], $v['max_age'],
               $v['audience'], $v['format'], $v['included_in_tier'] ?: null, $price, $price === null ? null : 'NGN', $v['ownership'] === 'affiliate' ? $v['affiliate_url'] : null, mb_substr($v['licence'] ?: 'iqskool', 0, 60)];
    if ($id === null) {
        $id = uuid7();
        db_exec("INSERT INTO rs_items (slug, category_code, ownership, title, summary, creator, min_age, max_age, audience, format, included_in_tier, price_minor, currency, affiliate_url, licence, id, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')", array_merge($params, [$id]));
        audit('admin.rs_item_created', 'staff', $staff['id'], 'rs_item', $id, ['slug' => $v['slug']]);
    } else {
        $n = db_exec("UPDATE rs_items SET slug = ?, category_code = ?, ownership = ?, title = ?, summary = ?, creator = ?, min_age = ?, max_age = ?, audience = ?, format = ?,
                      included_in_tier = ?, price_minor = ?, currency = ?, affiliate_url = ?, licence = ?,
                      status = IF(status = 'published', 'in_review', status), safety_reviewed_at = IF(status = 'published', NULL, safety_reviewed_at) WHERE id = ?", array_merge($params, [$id]));
        if ($n === 0 && db_one('SELECT id FROM rs_items WHERE id = ?', [$id]) === null) {
            return ['ok' => false, 'errors' => ['title' => t('admin.rs_err_missing')]];
        }
        audit('admin.rs_item_updated', 'staff', $staff['id'], 'rs_item', $id, ['slug' => $v['slug']]);
    }
    return ['ok' => true, 'id' => $id];
}

/**
 * Review a Resource Hub item: submit (draft → in review), approve (safety and privacy reviewed → published; a
 * reviewer can't approve an item they created only from this console — that is recorded), send back, or retire.
 */
function admin_rs_review(array $staff, string $id, string $decision): bool
{
    $item = db_one('SELECT id, status FROM rs_items WHERE id = ?', [$id]);
    if ($item === null) {
        return false;
    }
    $n = match ($decision) {
        'submit' => db_exec("UPDATE rs_items SET status = 'in_review' WHERE id = ? AND status = 'draft'", [$id]),
        'approve' => db_exec("UPDATE rs_items SET status = 'published', safety_reviewed_by = ?, safety_reviewed_at = UTC_TIMESTAMP(3), privacy_reviewed_at = UTC_TIMESTAMP(3)
                              WHERE id = ? AND status IN ('in_review', 'coming_soon')", [$staff['id'], $id]),
        'send_back' => db_exec("UPDATE rs_items SET status = 'draft' WHERE id = ? AND status IN ('in_review', 'published', 'coming_soon')", [$id]),
        'retire' => db_exec("UPDATE rs_items SET status = 'retired' WHERE id = ? AND status <> 'retired'", [$id]),
        default => 0,
    };
    if ($n > 0) {
        audit('admin.rs_item_' . $decision, 'staff', $staff['id'], 'rs_item', $id, ['from' => $item['status']]);
    }
    return $n > 0;
}

// --- EdNet administration (step 2.4) -------------------------------------------------------------------------------

/** CPD courses with enrolments and completions. */
function admin_ednet_courses(): array
{
    return db_all("SELECT c.id, c.slug, c.title, c.audience, c.cpd_hours, c.modules_count, c.status,
                          (SELECT COUNT(*) FROM en_cpd_enrollments e WHERE e.course_id = c.id) AS enrolled,
                          (SELECT COUNT(*) FROM en_cpd_enrollments e WHERE e.course_id = c.id AND e.status = 'completed') AS completed
                   FROM en_cpd_courses c ORDER BY c.sort_order, c.slug");
}

function admin_ednet_course_status(array $staff, string $slug, string $status): bool
{
    if (!in_array($status, ['draft', 'published', 'coming_soon', 'retired'], true)) {
        return false;
    }
    $n = db_exec('UPDATE en_cpd_courses SET status = ? WHERE slug = ?', [$status, $slug]);
    if ($n > 0) {
        audit('admin.cpd_course_' . $status, 'staff', $staff['id'], 'cpd_course', null, ['slug' => $slug]);
    }
    return $n > 0;
}

/** Recently issued credentials with holder and status. */
function admin_ednet_credentials(int $limit = 50): array
{
    return db_all('SELECT c.id, c.verification_code, c.issued_at, c.expires_at, c.revoked_at, c.revocation_reason, d.code AS definition, u.display_name, u.email
                   FROM en_credentials c JOIN en_credential_definitions d ON d.id = c.definition_id LEFT JOIN acc_users u ON u.id = c.educator_id
                   ORDER BY c.issued_at DESC LIMIT ' . max(1, min(500, $limit)));   // sql: fixed fragment
}

/** Revoke a credential (e.g. issued in error or after misconduct); the public verify page then shows it as revoked. */
function admin_ednet_credential_revoke(array $staff, string $id, string $reason): bool
{
    $reason = trim($reason);
    if (mb_strlen($reason) < 5) {
        return false;
    }
    $n = db_exec('UPDATE en_credentials SET revoked_at = UTC_TIMESTAMP(3), revocation_reason = ? WHERE id = ? AND revoked_at IS NULL', [mb_substr($reason, 0, 255), $id]);
    if ($n > 0) {
        audit('admin.credential_revoked', 'staff', $staff['id'], 'credential', $id, ['reason' => mb_substr($reason, 0, 120)]);
    }
    return $n > 0;
}

/** Teacher resources waiting for review or published by educators (newest first). */
function admin_ednet_resources(): array
{
    return db_all("SELECT r.id, r.title, r.kind, r.status, r.owner_type, r.subject, r.class_level, r.created_at, u.display_name AS owner_name
                   FROM en_resources r LEFT JOIN acc_users u ON u.id = r.owner_id
                   WHERE r.owner_type <> 'iqskool' ORDER BY FIELD(r.status, 'in_review', 'published', 'draft', 'removed'), r.created_at DESC LIMIT 100");
}

function admin_ednet_resource_status(array $staff, string $id, string $status): bool
{
    if (!in_array($status, ['published', 'removed'], true)) {
        return false;
    }
    $n = db_exec("UPDATE en_resources SET status = ? WHERE id = ? AND owner_type <> 'iqskool'", [$status, $id]);
    if ($n > 0) {
        audit('admin.en_resource_' . $status, 'staff', $staff['id'], 'en_resource', $id);
    }
    return $n > 0;
}

// --- demo pipeline (step L.1) ------------------------------------------------------------------------------------

/**
 * End-to-end readiness checks for a demo: the database and migrations, reference data, one demo account per role
 * (exists, active, signs in with the demo password), demo learning data, payments and mail drivers.
 * @return list<array{group:string, label:string, ok:bool, detail:string}>
 */
function admin_demo_checks(): array
{
    $out = [];
    $add = function (string $group, string $label, bool $ok, string $detail = '') use (&$out): void {
        $out[] = ['group' => $group, 'label' => $label, 'ok' => $ok, 'detail' => $detail];
    };
    $n = fn (string $sql): int => (int) (db_one($sql)['n'] ?? 0);
    $add('platform', 'Database reachable', db_available());
    $add('platform', 'Migrations applied', ($m = $n('SELECT COUNT(*) AS n FROM sys_migrations')) > 100, "$m applied");
    $add('platform', 'Price book loaded', ($p = $n('SELECT COUNT(*) AS n FROM cat_prices WHERE active_to IS NULL')) > 0, "$p prices");
    $add('platform', 'Children’s privacy policy published', consent_policy_id() !== null);
    $add('platform', 'Payments', paystack_mode() !== 'off', paystack_mode());
    $add('platform', 'Email driver', (string) config('mail.driver', '') !== '', (string) config('mail.driver', ''));
    $add('platform', 'Storage writable', is_writable(IQS_ROOT . '/storage'));
    $demo = config('app.env') !== 'production';
    foreach (['parent', 'learner', 'teacher', 'tutor', 'school', 'author', 'admin', 'finance', 'safeguarding', 'support', 'family'] as $who) {
        $u = db_one('SELECT u.id, u.status, c.password_hash FROM acc_users u LEFT JOIN acc_credentials c ON c.user_id = u.id WHERE u.email = ?', ["$who@demo.iqskool.test"]);
        $ok = $u !== null && $u['status'] === 'active' && ($demo ? password_verify('IQSkool-Demo-2026', (string) $u['password_hash']) : true);
        $add('accounts', "$who@demo.iqskool.test", $ok, $u === null ? 'missing — run php scripts/db-seed.php --demo' : $u['status']);
    }
    $add('content', 'StudyMate subjects', ($s = $n('SELECT COUNT(*) AS n FROM cur_subjects WHERE active = 1')) > 0, "$s subjects");
    $add('content', 'TechKids courses', ($c = $n("SELECT COUNT(*) AS n FROM tk_courses WHERE status = 'published'")) > 0, "$c published");
    $add('content', 'EdNet courses', ($e = $n("SELECT COUNT(*) AS n FROM en_cpd_courses WHERE status = 'published'")) > 0, "$e published");
    $add('content', 'Chess puzzles', ($z = $n('SELECT COUNT(*) AS n FROM mg_puzzles')) > 0, "$z puzzles");
    $add('activity', 'Learning events recorded', ($l = $n('SELECT COUNT(*) AS n FROM an_learning_events')) > 0, "$l events");
    $add('activity', 'Paid demo invoices', ($i = $n("SELECT COUNT(*) AS n FROM bil_invoices WHERE status = 'paid'")) > 0, "$i paid");
    $rec = billing_reconcile(1);
    $add('activity', 'Ledger balances', !array_filter($rec['problems'], fn ($p) => str_contains($p, 'out of balance')), count($rec['problems']) . ' reconciliation notes');
    return $out;
}

/** One Resource Hub item by ID for the admin editor (any status). */
function db_one_item_for_admin(string $id): ?array
{
    return db_one('SELECT * FROM rs_items WHERE id = ?', [$id]);
}
