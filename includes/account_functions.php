<?php
/**
 * IQSkool — account pages for every signed-in adult (step 0.8): profile, password, optional two-step verification,
 * notification choices, sign-ins and "sign out of other devices", data export and account deletion requests.
 * Children's accounts are managed by their guardian or school, so these actions refuse child sessions.
 * Spec: docs/auth-guide.md §3 and §5 · docs/privacy-engineering.md §3 · docs/roles.md §5
 */
declare(strict_types=1);

/** Notification topics: topic => [channels offered, default on, can be switched off]. Security and receipts always go. */
const ACCOUNT_NOTIFY_TOPICS = [
    'security' => [['email'], true, false], 'receipts' => [['email'], true, false],
    'renewals' => [['email', 'sms', 'whatsapp'], true, true], 'weekly_report' => [['email', 'whatsapp'], true, true],
    'tutoring' => [['email', 'sms'], true, true], 'assignments' => [['email'], true, true], 'product_news' => [['email'], false, true],
];
const ACCOUNT_COUNTRIES = ['NG' => 'Nigeria', 'GH' => 'Ghana', 'KE' => 'Kenya', 'ZA' => 'South Africa', 'GB' => 'United Kingdom', 'US' => 'United States', 'CA' => 'Canada', 'ZZ' => 'Another country'];
const ACCOUNT_DELETE_DAYS = 14;

/** The account row for the signed-in adult (with credential and factor flags). */
function account_get(string $userId): ?array
{
    $u = db_one('SELECT u.*, (c.password_hash IS NOT NULL) AS has_password, c.password_set_at FROM acc_users u LEFT JOIN acc_credentials c ON c.user_id = u.id WHERE u.id = ?', [$userId]);
    if ($u !== null) {
        $u['has_2fa'] = auth_mfa_factor($userId) !== null;
    }
    return $u;
}

/** @return array{ok:bool, errors?:array} */
function account_profile_save(array $user, array $input): array
{
    $name = trim((string) ($input['display_name'] ?? ''));
    $country = (string) ($input['country'] ?? '');
    $errors = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80 || preg_match('/[<>"\\\\]/', $name)) {
        $errors['display_name'] = t('account.err_name');
    }
    if (!isset(ACCOUNT_COUNTRIES[$country])) {
        $errors['country'] = t('account.err_country');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    db_exec('UPDATE acc_users SET display_name = ?, country = ? WHERE id = ?', [$name, $country, $user['id']]);
    $_SESSION['name'] = $name;
    audit('account.profile_saved', 'user', $user['id'], 'user', $user['id']);
    return ['ok' => true];
}

/** Change the password (current one required when there is one); other sessions are signed out. @return array{ok:bool, errors?:array} */
function account_password_change(array $user, array $input): array
{
    $acct = account_get($user['id']);
    $current = (string) ($input['current_password'] ?? '');
    $new = (string) ($input['new_password'] ?? '');
    $errors = [];
    if ((int) $acct['has_password'] === 1) {
        $hash = db_one('SELECT password_hash FROM acc_credentials WHERE user_id = ?', [$user['id']])['password_hash'] ?? null;
        if ($hash === null || !password_verify($current, $hash)) {
            $errors['current_password'] = t('account.err_current');
        }
    }
    $problems = auth_password_problems($new, $user['email']);
    if ($problems !== []) {
        $errors['new_password'] = $problems[0];
    } elseif ($new !== (string) ($input['confirm_password'] ?? '')) {
        $errors['confirm_password'] = t('account.err_confirm');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    db_exec('INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES (?, ?, CURRENT_TIMESTAMP(3))
             ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), password_set_at = VALUES(password_set_at), failed_attempts = 0, locked_until = NULL',
        [$user['id'], auth_hash_password($new)]);
    account_sign_out_others($user);
    audit('auth.password_changed', 'user', $user['id'], 'user', $user['id']);
    mail_send_template($user['email'], 'password-changed', ['name' => $user['name'], 'reset_url' => url('/forgot-password')]);
    return ['ok' => true];
}

/** Sign out every other session: sessions that signed in before now stop working (current_user() checks this). */
function account_sign_out_others(array $user): void
{
    db_exec('UPDATE acc_users SET sessions_valid_after = UTC_TIMESTAMP(3) WHERE id = ?', [$user['id']]);
    $at = db_one('SELECT sessions_valid_after FROM acc_users WHERE id = ?', [$user['id']])['sessions_valid_after'] ?? null;
    $_SESSION['auth_at'] = account_ts((string) $at) + 0.001;   // this session stays signed in
    audit('auth.sessions_revoked', 'user', $user['id'], 'user', $user['id']);
}

/** Is this session older than a "sign out everywhere"? One primary-key lookup per request, so it takes effect at once. */
function account_session_revoked(string $userId): bool
{
    $row = db_available() ? db_one('SELECT sessions_valid_after FROM acc_users WHERE id = ?', [$userId]) : null;
    return $row !== null && $row['sessions_valid_after'] !== null && account_ts((string) $row['sessions_valid_after']) > (float) ($_SESSION['auth_at'] ?? 0);
}

/** A DATETIME(3) value in UTC as a Unix time with milliseconds. */
function account_ts(string $dt): float
{
    $sec = strtotime(substr($dt, 0, 19) . ' UTC');
    return $sec === false ? 0.0 : $sec + (float) ('0' . (strrchr($dt, '.') ?: '.0'));
}

/** Recent sign-ins for the account (from the audit log): when, how, and a short form of the hashed network address. */
function account_signins(string $userId, int $limit = 15): array
{
    return db_all("SELECT at, action, details, ip_hash FROM aud_audit_log WHERE actor_id = ? AND action IN ('auth.login', 'auth.login_phone_code', 'auth.sessions_revoked', 'auth.logout')
                   ORDER BY at DESC LIMIT " . max(1, $limit), [$userId]);
}

/** Two-step verification for adults: start (new secret), confirm (code), or turn off (code). @return array{ok:bool, error?:string, secret?:string} */
function account_2fa(array $user, string $action, string $code = ''): array
{
    $has = auth_mfa_factor($user['id']) !== null;
    if ($action === 'start' && !$has) {
        $_SESSION['acct_mfa_secret'] = totp_base32_encode(random_bytes(20));
        return ['ok' => true, 'secret' => $_SESSION['acct_mfa_secret']];
    }
    if ($action === 'confirm' && !$has) {
        $secret = (string) ($_SESSION['acct_mfa_secret'] ?? '');
        if ($secret === '' || !totp_verify($secret, $code)) {
            return ['ok' => false, 'error' => t('account.err_code')];
        }
        auth_enable_totp($user['id'], $secret);
        unset($_SESSION['acct_mfa_secret']);
        return ['ok' => true];
    }
    if ($action === 'disable' && $has) {
        if ($user['is_staff']) {
            return ['ok' => false, 'error' => t('account.err_staff_2fa')];
        }
        if (!auth_check_totp($user['id'], $code)) {
            return ['ok' => false, 'error' => t('account.err_code')];
        }
        db_exec("DELETE FROM acc_mfa_factors WHERE user_id = ? AND type = 'totp'", [$user['id']]);
        audit('auth.2fa_disabled', 'user', $user['id'], 'user', $user['id']);
        return ['ok' => true];
    }
    return ['ok' => false, 'error' => t('account.err_code')];
}

/** Notification choices: topic => channel => bool (saved choices over defaults). */
function account_notify_prefs(string $userId): array
{
    $saved = [];
    foreach (db_all('SELECT topic, channel, enabled FROM ntf_preferences WHERE user_id = ?', [$userId]) as $r) {
        $saved[$r['topic']][$r['channel']] = (bool) $r['enabled'];
    }
    $out = [];
    foreach (ACCOUNT_NOTIFY_TOPICS as $topic => [$channels, $default, $optional]) {
        foreach ($channels as $ch) {
            $out[$topic][$ch] = $optional ? ($saved[$topic][$ch] ?? ($default && $ch === 'email')) : true;
        }
    }
    return $out;
}

/** Save notification choices from a form (checkbox present = on). Fixed topics are ignored. */
function account_notify_save(array $user, array $input): void
{
    foreach (ACCOUNT_NOTIFY_TOPICS as $topic => [$channels, , $optional]) {
        if (!$optional) {
            continue;
        }
        foreach ($channels as $ch) {
            db_exec('INSERT INTO ntf_preferences (user_id, topic, channel, enabled) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE enabled = VALUES(enabled)',
                [$user['id'], $topic, $ch, (int) !empty($input['n'][$topic][$ch])]);
        }
    }
    audit('account.notifications_saved', 'user', $user['id'], 'user', $user['id']);
}

/** Does this adult want a message about $topic on $channel? (for senders: renewals, reports, tutoring…) */
function account_wants(string $userId, string $topic, string $channel = 'email'): bool
{
    return account_notify_prefs($userId)[$topic][$channel] ?? false;
}

/**
 * Everything IQSkool holds about the adult and the children they look after, as one JSON-ready array (data export).
 * Secrets are never included (password and 2FA hashes, tokens); phone numbers are shown masked.
 */
function account_export(array $user): array
{
    $u = account_get($user['id']);
    $children = [];
    foreach (db_all('SELECT p.* FROM prf_guardian_links g JOIN prf_learner_profiles p ON p.id = g.learner_id WHERE g.guardian_user_id = ?', [$user['id']]) as $p) {
        $children[] = ['name' => $p['display_name'], 'birth_year' => (int) $p['birth_year'], 'birth_month' => (int) $p['birth_month'], 'band' => $p['band'],
                       'studymate_progress' => db_all('SELECT level_code, subject_code, topic_code, lesson_done_at, best_pct, mastered_at FROM sm_topic_progress WHERE learner_id = ?', [$p['id']]),
                       'consents' => db_all('SELECT scope, method, granted_at, revoked_at FROM cns_consents WHERE learner_id = ?', [$p['id']])];
    }
    return [
        'exported_at' => gmdate('c'),
        'account' => ['name' => $u['display_name'], 'email' => $u['email'], 'country' => $u['country'], 'locale' => $u['locale'], 'roles' => $user['roles'],
                      'phone' => $u['phone_enc'] ? phone_mask((string) auth_phone_of($user['id'])) : null, 'created_at' => $u['created_at'], 'last_login_at' => $u['last_login_at']],
        'children' => $children,
        'invoices' => db_all('SELECT number, status, total_minor, currency, created_at FROM bil_invoices WHERE buyer_user_id = ? ORDER BY created_at', [$user['id']]),
        'notification_choices' => account_notify_prefs($user['id']),
        'sign_ins' => array_map(fn ($r) => ['at' => $r['at'], 'action' => $r['action']], account_signins($user['id'], 100)),
    ];
}

/** Ask to delete the account (password, or email when there is no password, confirms it). Erased after the grace period. */
function account_delete_request(array $user, array $input): array
{
    if ($user['is_staff']) {
        return ['ok' => false, 'error' => t('account.err_staff_delete')];
    }
    $acct = account_get($user['id']);
    $ok = (int) $acct['has_password'] === 1
        ? password_verify((string) ($input['password'] ?? ''), (string) (db_one('SELECT password_hash FROM acc_credentials WHERE user_id = ?', [$user['id']])['password_hash'] ?? ''))
        : strcasecmp(trim((string) ($input['email'] ?? '')), (string) $user['email']) === 0;
    if (!$ok) {
        return ['ok' => false, 'error' => t('account.err_confirm_delete')];
    }
    db_exec('UPDATE acc_users SET deletion_requested_at = UTC_TIMESTAMP(3), deletion_due_at = DATE_ADD(UTC_TIMESTAMP(3), INTERVAL ? DAY) WHERE id = ?', [ACCOUNT_DELETE_DAYS, $user['id']]);
    audit('account.deletion_requested', 'user', $user['id'], 'user', $user['id'], ['days' => ACCOUNT_DELETE_DAYS]);
    emit_event('account.deletion_requested', 'user', $user['id'], []);
    return ['ok' => true];
}

function account_delete_cancel(array $user): void
{
    db_exec('UPDATE acc_users SET deletion_requested_at = NULL, deletion_due_at = NULL WHERE id = ?', [$user['id']]);
    audit('account.deletion_cancelled', 'user', $user['id'], 'user', $user['id']);
}

/**
 * Erase an adult account after its deletion grace period (privacy-engineering.md §3). Personal data is removed or
 * anonymised; records the law requires us to keep (invoices, payments, the audit log) stay, linked to an anonymous
 * account. Children who have no other guardian are anonymised too and their sign-ins and consents end.
 * Staff accounts are closed by an administrator, not here. Returns false when the account isn't due (unless forced).
 */
function account_erase(string $userId, string $actorType = 'system', ?string $actorId = null, bool $force = false): bool
{
    $u = db_one('SELECT id, status, deletion_due_at FROM acc_users WHERE id = ?', [$userId]);
    if ($u === null || $u['status'] === 'deleted' || auth_is_staff($userId)) {
        return false;
    }
    if (!$force && ($u['deletion_due_at'] === null || $u['deletion_due_at'] > gmdate('Y-m-d H:i:s'))) {
        return false;
    }
    $children = db_all('SELECT learner_id FROM prf_guardian_links WHERE guardian_user_id = ?', [$userId]);
    $kycFile = db_one('SELECT document_file FROM en_payout_kyc WHERE user_id = ?', [$userId])['document_file'] ?? null;
    db_tx(function () use ($userId, $children): void {
        foreach ($children as $c) {
            db_exec('DELETE FROM prf_guardian_links WHERE guardian_user_id = ? AND learner_id = ?', [$userId, $c['learner_id']]);
            if (db_one('SELECT 1 AS x FROM prf_guardian_links WHERE learner_id = ? LIMIT 1', [$c['learner_id']]) === null) {
                db_exec("UPDATE prf_learner_profiles SET display_name = 'Learner' WHERE id = ? AND user_id IS NULL", [$c['learner_id']]);
                db_exec('DELETE FROM acc_learner_logins WHERE learner_id = ?', [$c['learner_id']]);
                foreach (db_all('SELECT id FROM cns_consents WHERE learner_id = ? AND revoked_at IS NULL', [$c['learner_id']]) as $cons) {
                    consent_revoke((string) $cons['id'], $userId);
                }
            }
        }
        foreach (['acc_credentials', 'acc_oauth_identities', 'acc_mfa_factors', 'acc_email_tokens', 'ntf_preferences', 'en_payout_kyc', 'en_payout_accounts'] as $table) {
            db_exec("DELETE FROM $table WHERE user_id = ?", [$userId]);   // sql: fixed fragment
        }
        db_exec("UPDATE acc_api_tokens SET revoked_at = UTC_TIMESTAMP(3) WHERE owner_type = 'user' AND owner_id = ? AND revoked_at IS NULL", [$userId]);
        db_exec("DELETE FROM ntf_deliveries WHERE recipient_type = 'user' AND recipient_id = ?", [$userId]);
        db_exec("UPDATE org_memberships SET status = 'removed' WHERE user_id = ?", [$userId]);
        db_exec("UPDATE acc_users SET email = NULL, phone_enc = NULL, phone_hash = NULL, display_name = 'Deleted account', birth_year = NULL, birth_month = NULL,
                 guardian_email = NULL, status = 'deleted', deletion_requested_at = NULL, deletion_due_at = NULL, sessions_valid_after = UTC_TIMESTAMP(3) WHERE id = ?", [$userId]);
    });
    if ($kycFile !== null) {
        @unlink(kyc_dir() . '/' . basename((string) $kycFile));   // SQ-K09: the identity document goes with the account
    }
    audit('account.erased', in_array($actorType, ['user', 'staff', 'system'], true) ? $actorType : 'system', $actorId, 'user', $userId, ['children' => count($children)]);
    return true;
}

/** Accounts whose deletion grace period has ended (the daily retention job erases them). */
function account_erasures_due(): array
{
    return array_column(db_all("SELECT id FROM acc_users WHERE deletion_due_at IS NOT NULL AND deletion_due_at <= UTC_TIMESTAMP() AND status <> 'deleted'"), 'id');
}
