<?php
/**
 * IQSkool — authentication: registration, email verification, guardian consent, login, lockout, sessions,
 * staff two-factor (TOTP), password reset. Social sign-in lives in oauth_functions.php.
 *
 * Security rules: Argon2id passwords; single-use hashed tokens; generic messages (no account enumeration);
 * session ID regenerated on sign-in and role change; staff must pass 2FA; every sensitive action audited.
 * Spec: docs/auth-guide.md · docs/security.md · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

const AUTH_COMMON_PASSWORDS = ['password', 'password1', 'password123', '1234567890', '12345678910', 'qwertyuiop',
    'iloveyou123', 'letmein123', 'admin12345', 'welcome123', 'football123', 'nigeria123', 'iqskool123', 'abcdefghij'];

// ---------------------------------------------------------------------------------------------------------------
// Passwords and tokens
// ---------------------------------------------------------------------------------------------------------------

function auth_hash_password(string $password): string
{
    return password_hash($password, PASSWORD_ARGON2ID);
}

/** Problems with a proposed password (empty array = acceptable). */
function auth_password_problems(string $password, string $email = ''): array
{
    $problems = [];
    $len = mb_strlen($password);
    if ($len < (int) config('auth.password_min')) {
        $problems[] = t('auth.password.too_short', ['n' => config('auth.password_min')]);
    }
    if ($len > (int) config('auth.password_max')) {
        $problems[] = t('auth.password.too_long');
    }
    $lower = mb_strtolower($password);
    if (in_array($lower, AUTH_COMMON_PASSWORDS, true) || preg_match('/^(.)\1+$/u', $password)) {
        $problems[] = t('auth.password.too_common');
    }
    $local = mb_strtolower((string) strstr($email, '@', true));
    if ($local !== '' && mb_strlen($local) >= 4 && str_contains($lower, $local)) {
        $problems[] = t('auth.password.contains_email');
    }
    return $problems;
}

/** Create a single-use token; only its SHA-256 hash is stored. Returns the raw token for the email link. */
function auth_issue_token(string $purpose, string $userId, string $email): string
{
    $raw = bin2hex(random_bytes(32));
    db_exec('UPDATE acc_email_tokens SET used_at = CURRENT_TIMESTAMP(3) WHERE user_id = ? AND purpose = ? AND used_at IS NULL', [$userId, $purpose]);
    db_exec('INSERT INTO acc_email_tokens (id, purpose, user_id, email, token_hash, expires_at) VALUES (?, ?, ?, ?, ?, DATE_ADD(CURRENT_TIMESTAMP(3), INTERVAL ? SECOND))',
        [uuid7(), $purpose, $userId, $email, hash('sha256', $raw, true), (int) config("auth.token_ttl.$purpose")]);
    return $raw;
}

/** Look up a valid, unused token (does not consume it). */
function auth_find_token(string $purpose, string $raw): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $raw)) {
        return null;
    }
    return db_one('SELECT * FROM acc_email_tokens WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP(3)',
        [hash('sha256', $raw, true), $purpose]);
}

function auth_consume_token(string $tokenId): void
{
    db_exec('UPDATE acc_email_tokens SET used_at = CURRENT_TIMESTAMP(3) WHERE id = ? AND used_at IS NULL', [$tokenId]);
}

// ---------------------------------------------------------------------------------------------------------------
// Users and roles
// ---------------------------------------------------------------------------------------------------------------

function auth_find_user_by_email(string $email): ?array
{
    return db_one('SELECT * FROM acc_users WHERE email = ?', [mb_strtolower(trim($email))]);
}

function auth_find_user(string $id): ?array
{
    return db_one('SELECT * FROM acc_users WHERE id = ?', [$id]);
}

/**
 * Dashboard roles for a user, in priority order. Values match config/dashboards.json role keys.
 * @return list<string>
 */
function auth_user_roles(string $userId): array
{
    $user = auth_find_user($userId);
    if ($user === null) {
        return [];
    }
    $map = (array) config('roles.primary');
    $staffMap = (array) config('roles.staff');
    $roles = [];
    foreach (db_all('SELECT role FROM acc_staff_roles WHERE user_id = ? ORDER BY role', [$userId]) as $r) {
        if (isset($staffMap[$r['role']])) {
            $roles[] = $staffMap[$r['role']];
        }
    }
    if (isset($map[$user['role_primary']])) {
        $roles[] = $map[$user['role_primary']];
    }
    foreach (db_all("SELECT DISTINCT role FROM org_memberships WHERE user_id = ? AND status = 'active'", [$userId]) as $m) {
        $roles[] = config('roles.membership')[$m['role']] ?? null;
    }
    if ($user['role_primary'] !== 'learner' && onboarding_is_specialist($userId)) {
        $roles[] = 'specialist';   // PL-075: approved mentors with the special-needs specialism run onboarding (/specialist)
    }
    if ($user['role_primary'] === 'learner') {
        $roles = array_values(array_diff($roles, ['parent']));   // a learner owns their household org but is not its parent
        array_unshift($roles, 'learner');
    }
    $order = (array) config('roles.order');
    $roles = array_values(array_unique(array_filter($roles)));
    usort($roles, fn ($a, $b) => array_search($a, $order, true) <=> array_search($b, $order, true));
    return $roles;
}

function auth_is_staff(string $userId): bool
{
    return db_one('SELECT 1 AS x FROM acc_staff_roles WHERE user_id = ? LIMIT 1', [$userId]) !== null;
}

/** Age in whole years from birth year and month (day 1 assumed). */
function auth_age(int $year, int $month): int
{
    $now = new DateTimeImmutable('now', new DateTimeZone('Africa/Lagos'));
    $age = (int) $now->format('Y') - $year;
    return ((int) $now->format('n') < $month) ? $age - 1 : $age;
}

function auth_band(int $age): string
{
    foreach ((array) config('bands') as $band => $range) {
        if ($age >= $range['min'] && $age <= $range['max']) {
            return $band;
        }
    }
    return $age < 5 ? 'little' : 'senior';
}

// ---------------------------------------------------------------------------------------------------------------
// Registration
// ---------------------------------------------------------------------------------------------------------------

/**
 * Validate and create an account. $data keys: role, name, email, password (optional for social), organisation,
 * birth_year, birth_month, guardian_email, terms. $social = verified provider profile or null.
 * @return array{ok:bool, errors?:array<string,string>, user_id?:?string, needs_verification?:bool, needs_consent?:bool}  user_id is null when the email
 *         already has an account (the owner is told by email; the form never reveals it)
 */
function auth_register(array $data, ?array $social = null): array
{
    $roles = (array) config('auth.registerable_roles');
    $rules = ['role' => 'required|in:' . implode(',', $roles), 'name' => 'required|min:2|max:120', 'email' => 'required|email|max:254',
              'organisation' => 'max:160', 'birth_year' => 'int', 'birth_month' => 'int', 'guardian_email' => 'email|max:254', 'terms' => 'required'];
    [$clean, $errors] = validate($data, $rules);
    $clean['email'] = mb_strtolower((string) $clean['email']);
    if ($social === null) {
        foreach (auth_password_problems((string) ($data['password'] ?? ''), $clean['email']) as $p) {
            $errors['password'] ??= $p;
        }
        if (isset($data['password_confirm']) && ($data['password'] ?? '') !== $data['password_confirm']) {   // the form no longer asks twice
            $errors['password_confirm'] = t('auth.password.mismatch');
        }
    }
    $role = $clean['role'];
    if (in_array($role, ['school', 'club'], true) && ($clean['organisation'] ?? '') === '') {
        $errors['organisation'] = t('common.validation.required');
    }
    $age = null;
    if ($role === 'student') {
        $y = (int) ($clean['birth_year'] ?? 0);
        $m = (int) ($clean['birth_month'] ?? 0);
        if ($y < 1990 || $y > (int) gmdate('Y') || $m < 1 || $m > 12) {
            $errors['birth_year'] = t('auth.register.birth_required');
        } else {
            $age = auth_age($y, $m);
            if ($age < (int) config('auth.min_student_age')) {
                $errors['birth_year'] = t('auth.register.too_young');
            } elseif ($age > 19) {
                $errors['birth_year'] = t('auth.register.student_too_old');
            } elseif ($age < (int) config('auth.adult_age')) {
                if (($clean['guardian_email'] ?? '') === '') {
                    $errors['guardian_email'] = t('auth.register.guardian_required');
                } elseif (mb_strtolower((string) $clean['guardian_email']) === $clean['email']) {
                    $errors['guardian_email'] = t('auth.register.guardian_different');
                }
            }
        }
    }
    if (empty($data['terms'])) {
        $errors['terms'] = t('auth.register.terms_required');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    if (auth_find_user_by_email($clean['email']) !== null) {
        // Don't reveal whether the email is registered: tell the owner by email instead.
        mail_send_template($clean['email'], 'account-exists', ['name' => $clean['name'], 'login_url' => url('/login'), 'reset_url' => url('/forgot-password')]);
        audit('auth.register.duplicate', 'public', null, 'email', null, []);
        return ['ok' => true, 'user_id' => null, 'needs_verification' => true];
    }

    $verifiedBySocial = $social !== null && !empty($social['email_verified']) && mb_strtolower((string) $social['email']) === $clean['email'];
    $minor = $role === 'student' && $age !== null && $age < (int) config('auth.adult_age');
    $userId = uuid7();
    $rolePrimary = ['parent' => 'guardian', 'student' => 'learner', 'teacher' => 'teacher', 'tutor' => 'tutor', 'school' => 'school_admin', 'club' => 'school_admin'][$role];
    $soft = !config('auth.verify_email_before_use');   // confirm the email later (see config/auth.php)
    $status = $minor ? ($verifiedBySocial || $soft ? 'pending_consent' : 'pending_verification')
        : ($verifiedBySocial || $soft ? 'active' : 'pending_verification');

    db_tx(function () use ($userId, $clean, $data, $role, $rolePrimary, $status, $verifiedBySocial, $social, $age): void {
        db_exec('INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, guardian_email, role_primary, status, email_verified_at, terms_accepted_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP(3))',
            [$userId, $clean['email'], $clean['name'], 'NG', $role === 'student' ? $clean['birth_year'] : null,
             $role === 'student' ? $clean['birth_month'] : null,
             $role === 'student' && $clean['guardian_email'] ? mb_strtolower((string) $clean['guardian_email']) : null,
             $rolePrimary, $status, $verifiedBySocial ? gmdate('Y-m-d H:i:s') : null]);
        db_exec('INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES (?, ?, ?)',
            [$userId, isset($data['password']) && $data['password'] !== '' ? auth_hash_password((string) $data['password']) : null,
             isset($data['password']) && $data['password'] !== '' ? gmdate('Y-m-d H:i:s') : null]);
        if ($social !== null) {
            db_exec('INSERT INTO acc_oauth_identities (id, user_id, provider, provider_subject, email, last_login_at) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP(3))',
                [uuid7(), $userId, $social['provider'], $social['subject'], $social['email'] ?? null]);
        }
        $orgType = match ($role) {
            'parent', 'student' => 'household', 'school' => 'school', 'club' => 'club', default => 'tutor_org'
        };
        $orgName = match ($role) {
            'school', 'club' => (string) $clean['organisation'], 'parent', 'student' => $clean['name'] . "'s family", default => $clean['name']
        };
        $orgId = uuid7();
        db_exec('INSERT INTO org_organizations (id, type, name) VALUES (?, ?, ?)', [$orgId, $orgType, $orgName]);
        $membership = match ($role) {
            'parent' => 'owner', 'student' => 'owner', 'teacher' => 'teacher', 'tutor' => 'tutor', default => 'school_admin'
        };
        db_exec('INSERT INTO org_memberships (org_id, user_id, role) VALUES (?, ?, ?)', [$orgId, $userId, $membership]);
        if ($role === 'student') {
            db_exec('INSERT INTO prf_learner_profiles (id, org_id, user_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [uuid7(), $orgId, $userId, uuid7(), mb_substr($clean['name'], 0, 60), $clean['birth_year'], $clean['birth_month'], auth_band((int) $age)]);
        }
        emit_event('user.registered', 'user', $userId, ['role' => $role, 'social' => $social['provider'] ?? null], $orgId);
    });
    audit('auth.register', 'user', $userId, 'user', $userId, ['role' => $role, 'social' => $social['provider'] ?? null]);

    if ($status === 'pending_verification') {
        auth_send_verification($userId);
        return ['ok' => true, 'user_id' => $userId, 'needs_verification' => true];
    }
    if (!$verifiedBySocial) {
        auth_send_verification($userId);   // the link confirms the email whenever they click it
    }
    if ($status === 'pending_consent') {
        auth_send_guardian_consent($userId, (string) $clean['guardian_email']);
        return ['ok' => true, 'user_id' => $userId, 'needs_consent' => true];
    }
    return ['ok' => true, 'user_id' => $userId, 'signed_in' => true];
}

function auth_send_verification(string $userId): void
{
    $user = auth_find_user($userId);
    if ($user === null || $user['email_verified_at'] !== null || !in_array($user['status'], ['pending_verification', 'pending_consent', 'active'], true)) {
        return;
    }
    $token = auth_issue_token('verify_email', $userId, (string) $user['email']);
    mail_send_template((string) $user['email'], 'verify-email', ['name' => $user['display_name'], 'url' => url('/verify-email?token=' . $token)]);
}

/** True when the signed-in user's email is confirmed (children signed in by PIN or picture have no email to confirm). */
function auth_email_confirmed(?array $user = null): bool
{
    $user ??= current_user();
    if ($user === null || !empty($user['is_child'])) {
        return true;
    }
    $row = db_one('SELECT email_verified_at FROM acc_users WHERE id = ?', [$user['id']]);
    return $row === null || $row['email_verified_at'] !== null;
}

/** Pages that pay, add a child or pay out money: send an unconfirmed account to confirm its email first. */
function require_confirmed_email(string $back = '/'): void
{
    if (!auth_email_confirmed()) {
        flash('info', t('auth.verify.needed'));
        redirect('/verify-email?next=' . rawurlencode($back));
    }
}

/** Verify an email address from the link. Returns 'active', 'pending_consent' or null when the link is invalid. */
function auth_verify_email(string $raw): ?string
{
    $token = auth_find_token('verify_email', $raw);
    if ($token === null) {
        return null;
    }
    $user = auth_find_user($token['user_id']);
    if ($user === null || $user['email'] !== $token['email']) {
        return null;
    }
    $minor = $user['role_primary'] === 'learner' && auth_age((int) $user['birth_year'], (int) $user['birth_month']) < (int) config('auth.adult_age');
    $wasWaiting = $user['status'] === 'pending_verification';   // only an account that waited for this link changes status
    $status = $wasWaiting ? ($minor ? 'pending_consent' : 'active') : (string) $user['status'];
    db_tx(function () use ($token, $user, $status): void {
        auth_consume_token($token['id']);
        db_exec('UPDATE acc_users SET email_verified_at = CURRENT_TIMESTAMP(3), status = ? WHERE id = ?', [$status, $user['id']]);
    });
    audit('auth.email_verified', 'user', $user['id'], 'user', $user['id']);
    if ($minor && $wasWaiting && !empty($user['guardian_email'])) {
        auth_send_guardian_consent($user['id'], (string) $user['guardian_email']);
    }
    return $status === 'pending_consent' ? 'pending_consent' : 'active';
}

// ---------------------------------------------------------------------------------------------------------------
// Guardian consent (students 13–17 who register themselves)
// ---------------------------------------------------------------------------------------------------------------

function auth_send_guardian_consent(string $learnerUserId, string $guardianEmail): void
{
    $learner = auth_find_user($learnerUserId);
    if ($learner === null) {
        return;
    }
    $token = auth_issue_token('guardian_consent', $learnerUserId, mb_strtolower($guardianEmail));
    mail_send_template($guardianEmail, 'guardian-consent', ['child' => $learner['display_name'], 'url' => url('/parent-consent?token=' . $token)]);
    audit('auth.guardian_consent_requested', 'user', $learnerUserId, 'user', $learnerUserId);
}

/**
 * The guardian confirms consent from the email link. If they have no IQSkool account, one is created with the
 * password they choose (their email is verified by the link). If they have one, they must enter its password.
 * @return array{ok:bool, errors?:array<string,string>, guardian_id?:string}
 */
function auth_complete_guardian_consent(string $raw, array $input): array
{
    $token = auth_find_token('guardian_consent', $raw);
    if ($token === null) {
        return ['ok' => false, 'errors' => ['token' => t('auth.consent.invalid')]];
    }
    $learner = auth_find_user($token['user_id']);
    $profile = $learner ? db_one('SELECT id, org_id FROM prf_learner_profiles WHERE user_id = ?', [$learner['id']]) : null;
    if ($learner === null || $profile === null) {
        return ['ok' => false, 'errors' => ['token' => t('auth.consent.invalid')]];
    }
    if (empty($input['consent'])) {
        return ['ok' => false, 'errors' => ['consent' => t('auth.consent.required')]];
    }
    $existing = auth_find_user_by_email($token['email']);
    if ($existing !== null) {
        $cred = db_one('SELECT password_hash FROM acc_credentials WHERE user_id = ?', [$existing['id']]);
        if ($cred === null || $cred['password_hash'] === null || !password_verify((string) ($input['password'] ?? ''), $cred['password_hash'])) {
            return ['ok' => false, 'errors' => ['password' => t('auth.consent.wrong_password')]];
        }
        $guardianId = $existing['id'];
    } else {
        [$clean, $errors] = validate($input, ['name' => 'required|min:2|max:120']);
        foreach (auth_password_problems((string) ($input['password'] ?? ''), $token['email']) as $p) {
            $errors['password'] ??= $p;
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }
        $guardianId = uuid7();
        db_tx(function () use ($guardianId, $token, $clean, $input): void {
            db_exec("INSERT INTO acc_users (id, email, display_name, role_primary, status, email_verified_at, terms_accepted_at)
                     VALUES (?, ?, ?, 'guardian', 'active', CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3))", [$guardianId, $token['email'], $clean['name']]);
            db_exec('INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES (?, ?, CURRENT_TIMESTAMP(3))',
                [$guardianId, auth_hash_password((string) $input['password'])]);
        });
    }
    db_tx(function () use ($token, $learner, $profile, $guardianId): void {
        auth_consume_token($token['id']);
        db_exec("INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES (?, ?, 'guardian')", [$profile['org_id'], $guardianId]);
        db_exec("INSERT IGNORE INTO prf_guardian_links (guardian_user_id, learner_id, relationship, is_primary) VALUES (?, ?, 'parent', 1)", [$guardianId, $profile['id']]);
        consent_grant($profile['id'], $profile['org_id'], $guardianId, 'guardian_email_link');
        db_exec("UPDATE acc_users SET status = 'active', guardian_email = NULL WHERE id = ? AND status = 'pending_consent'", [$learner['id']]);
        emit_event('consent.granted', 'learner', $profile['id'], ['scope' => 'account', 'method' => 'guardian_email_link'], $profile['org_id']);
    });
    audit('consent.granted', 'user', $guardianId, 'learner', $profile['id'], ['method' => 'guardian_email_link'], $profile['org_id']);
    mail_send_template((string) $learner['email'], 'account-approved', ['name' => $learner['display_name'], 'login_url' => url('/login')]);
    return ['ok' => true, 'guardian_id' => $guardianId];
}

// ---------------------------------------------------------------------------------------------------------------
// Login, sessions, logout
// ---------------------------------------------------------------------------------------------------------------

/**
 * Check email + password. Errors: invalid (generic), locked, unverified, awaiting_consent.
 * @return array{ok:bool, error?:string, user?:array}
 */
function auth_attempt_login(string $email, string $password): array
{
    $user = auth_find_user_by_email($email);
    $cred = $user ? db_one('SELECT * FROM acc_credentials WHERE user_id = ?', [$user['id']]) : null;
    $hash = $cred['password_hash'] ?? null;
    // Always run one password_verify so response time doesn't reveal whether the account exists.
    static $dummy = null;
    $dummy ??= password_hash(bin2hex(random_bytes(8)), PASSWORD_ARGON2ID);
    $valid = password_verify($password, $hash ?? $dummy);
    if ($user === null || $cred === null || $hash === null) {
        return ['ok' => false, 'error' => 'invalid'];
    }
    if ($cred['locked_until'] !== null && strtotime($cred['locked_until'] . ' UTC') > time()) {
        return ['ok' => false, 'error' => 'locked'];
    }
    if (!$valid) {
        $fails = (int) $cred['failed_attempts'] + 1;
        $lock = $fails >= (int) config('auth.max_failed_logins');
        db_exec('UPDATE acc_credentials SET failed_attempts = ?, locked_until = ' . ($lock ? 'DATE_ADD(CURRENT_TIMESTAMP(3), INTERVAL ? MINUTE)' : 'NULL') . ' WHERE user_id = ?',
            $lock ? [0, (int) config('auth.lockout_minutes'), $user['id']] : [$fails, $user['id']]);
        audit($lock ? 'auth.locked' : 'auth.login_failed', 'user', $user['id'], 'user', $user['id']);
        return ['ok' => false, 'error' => $lock ? 'locked' : 'invalid'];
    }
    if ($user['status'] === 'pending_verification') {
        return ['ok' => false, 'error' => 'unverified', 'user' => $user];
    }
    if ($user['status'] === 'pending_consent') {
        return ['ok' => false, 'error' => 'awaiting_consent', 'user' => $user];
    }
    if ($user['status'] !== 'active') {
        return ['ok' => false, 'error' => 'invalid'];
    }
    if (password_needs_rehash($hash, PASSWORD_ARGON2ID)) {
        db_exec('UPDATE acc_credentials SET password_hash = ? WHERE user_id = ?', [auth_hash_password($password), $user['id']]);
    }
    db_exec('UPDATE acc_credentials SET failed_attempts = 0, locked_until = NULL WHERE user_id = ?', [$user['id']]);
    return ['ok' => true, 'user' => $user];
}

/** Reload the signed-in user's roles and organisations into the session (after joining a school, for example). */
function auth_refresh_roles(string $userId): void
{
    if (($_SESSION['uid'] ?? null) !== $userId) {
        return;
    }
    $_SESSION['roles'] = auth_user_roles($userId);
    $_SESSION['org_ids'] = array_column(db_all("SELECT org_id FROM org_memberships WHERE user_id = ? AND status = 'active'", [$userId]), 'org_id');
}

/** Start a fresh session for the user. Staff, and adults who turned on 2FA, get a "2FA pending" session until they pass it. */
function auth_login_user(array $user, string $method = 'password'): string
{
    session_boot();
    session_rotate();
    // A fresh session, keeping only what a visitor did before signing in: the cart and the page to return to (PL-067)
    $carry = array_intersect_key($_SESSION, ['cart' => true, 'after_login' => true, 'gp_tokens' => true]);
    $_SESSION = ['csrf' => bin2hex(random_bytes(32))] + $carry;
    $roles = auth_user_roles($user['id']);
    $isStaff = auth_is_staff($user['id']);
    $_SESSION['uid'] = $user['id'];
    $_SESSION['name'] = $user['display_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['roles'] = $roles;
    $_SESSION['active_role'] = $roles[0] ?? null;
    $_SESSION['role'] = dashboard_session_role($_SESSION['active_role']);
    $_SESSION['org_ids'] = array_column(db_all("SELECT org_id FROM org_memberships WHERE user_id = ? AND status = 'active'", [$user['id']]), 'org_id');
    $_SESSION['is_staff'] = $isStaff;
    $_SESSION['auth_at'] = microtime(true);   // sub-second, so a sign-out-everywhere in the same second is still seen
    $_SESSION['last_seen'] = time();
    // Staff must use two-step verification; any adult who turned it on (/account/security) is asked for a code too.
    $_SESSION['mfa_ok'] = !($isStaff && config('auth.staff_2fa_required')) && auth_mfa_factor($user['id']) === null;
    db_exec('UPDATE acc_users SET last_login_at = CURRENT_TIMESTAMP(3) WHERE id = ?', [$user['id']]);
    audit('auth.login', 'user', $user['id'], 'user', $user['id'], ['method' => $method]);
    return $_SESSION['mfa_ok'] ? auth_home_path() : (auth_mfa_factor($user['id']) ? '/2fa' : '/2fa?setup=1');
}

/**
 * Where to go after signing in: the page the visitor was sent away from, if this user can open it, else $fallback.
 * PL-078: a remembered dashboard page from a previous sign-in (e.g. /admin after signing out as the admin) no longer
 * sends the next user to a "no access" page. When the user has the page's role but another one is active, it switches.
 */
function auth_after_login_target(mixed $after, string $fallback): string
{
    if (!is_string($after) || !str_starts_with($after, '/') || str_starts_with($after, '//')) {
        return $fallback;
    }
    $match = dashboard_find((string) (parse_url($after, PHP_URL_PATH) ?: '/'));
    if ($match === null || $match['account']) {
        return $after;
    }
    $user = current_user();
    $roles = $user['roles'] ?? [];
    if (in_array($user['active_role'] ?? null, $match['roles'], true)) {
        return $after;
    }
    foreach ($match['roles'] as $role) {
        if (in_array($role, $roles, true) && dashboard_switch_role($role)) {
            return $after;
        }
    }
    return $fallback;
}

function auth_logout(): void
{
    session_boot();
    if (isset($_SESSION['uid'])) {
        audit('auth.logout', 'user', (string) $_SESSION['uid'], 'user', (string) $_SESSION['uid']);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    try {
        session_destroy();
    } catch (Throwable $e) {   // the data is already cleared; a file that cannot be deleted must not stop the sign-out
        app_log('warning', 'session_destroy_failed', ['message' => $e->getMessage()]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }
}

/** The signed-in user (fully authenticated, 2FA passed if required) or null. Enforces idle timeout. */
function current_user(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['uid'])) {
        return null;
    }
    $idle = 60 * (int) config(!empty($_SESSION['is_staff']) ? 'auth.session_idle_minutes.staff'
        : (!empty($_SESSION['is_child']) ? 'auth.session_idle_minutes.child' : 'auth.session_idle_minutes.default'));
    if (time() - (int) ($_SESSION['last_seen'] ?? 0) > $idle) {
        auth_logout();
        return null;
    }
    $_SESSION['last_seen'] = time();
    if (!headers_sent()) {
        header('Cache-Control: no-store, private');   // SQ-F04: no signed-in page is kept by browsers, proxies or the CDN
    }
    if (empty($_SESSION['is_child']) && function_exists('account_session_revoked') && account_session_revoked((string) $_SESSION['uid'])) {
        auth_logout();   // signed out from another device, or the password changed
        return null;
    }
    if (empty($_SESSION['mfa_ok'])) {
        return null;
    }
    return ['id' => $_SESSION['uid'], 'name' => $_SESSION['name'], 'email' => $_SESSION['email'], 'roles' => $_SESSION['roles'] ?? [],
            'active_role' => $_SESSION['active_role'] ?? null, 'is_staff' => !empty($_SESSION['is_staff']),
            'is_child' => !empty($_SESSION['is_child']), 'learner_id' => $_SESSION['learner_id'] ?? null];
}

function auth_home_path(?string $role = null): string
{
    $role ??= $_SESSION['active_role'] ?? null;
    return $role !== null ? dashboard_home_url($role) : '/';
}

/** Pages for signed-in users: redirect visitors to /login (remembering where they were going). */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        session_boot();
        if (!empty($_SESSION['uid']) && empty($_SESSION['mfa_ok'])) {
            redirect('/2fa');
        }
        $_SESSION['after_login'] = current_path() . (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
        flash('info', t('auth.login.required'));
        redirect('/login');
    }
    return $user;
}

/** Require one of the given dashboard roles; 403 otherwise. Switches the active role if the user holds it. */
function require_role(string ...$roles): array
{
    $user = require_login();
    $held = array_values(array_intersect($roles, $user['roles']));
    if ($held === []) {
        http_response_code(403);
        require IQS_ROOT . '/public/errors/403.php';
        exit;
    }
    if (!in_array($user['active_role'], $roles, true)) {
        $_SESSION['active_role'] = $held[0];
        $_SESSION['role'] = dashboard_session_role($held[0]);
        $user['active_role'] = $held[0];
    }
    return $user;
}

// ---------------------------------------------------------------------------------------------------------------
// Two-factor authentication (TOTP, RFC 6238) — required for staff
// ---------------------------------------------------------------------------------------------------------------

function totp_base32_encode(string $bin): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
    }
    return $out;
}

function totp_base32_decode(string $b32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split(strtoupper(rtrim($b32, '='))) as $c) {
        $pos = strpos($alphabet, $c);
        if ($pos === false) {
            continue;
        }
        $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

function totp_code(string $secretB32, ?int $time = null): string
{
    $counter = intdiv($time ?? time(), 30);
    $hash = hash_hmac('sha1', pack('J', $counter), totp_base32_decode($secretB32), true);
    $offset = ord($hash[19]) & 0x0f;
    $value = ((ord($hash[$offset]) & 0x7f) << 24) | (ord($hash[$offset + 1]) << 16) | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);
    return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
}

/** The 30-second time step a code belongs to (current ±1 step for clock drift), or null if it doesn't match. */
function totp_match(string $secretB32, string $code): ?int
{
    $code = preg_replace('/\D/', '', $code) ?? '';
    for ($w = -1; $w <= 1; $w++) {
        $t = time() + $w * 30;
        if (hash_equals(totp_code($secretB32, $t), $code)) {
            return intdiv($t, 30);
        }
    }
    return null;
}

function totp_verify(string $secretB32, string $code): bool
{
    return totp_match($secretB32, $code) !== null;
}

/** Encryption key for secrets at rest, derived from APP_KEY. */
function auth_secret_key(): string
{
    $appKey = (string) env('APP_KEY', '');
    if ($appKey === '' || $appKey === 'change-me-to-a-long-random-string') {
        if (config('app.env') === 'production') {
            throw new RuntimeException('APP_KEY must be set in production');
        }
        $appKey = 'local-development-key-not-for-production';
    }
    return sodium_crypto_generichash($appKey, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
}

function auth_encrypt(string $plain): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return $nonce . sodium_crypto_secretbox($plain, $nonce, auth_secret_key());
}

function auth_decrypt(string $cipher): ?string
{
    if (strlen($cipher) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
        return null;   // truncated or not our cipher text
    }
    try {
        $plain = sodium_crypto_secretbox_open(substr($cipher, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($cipher, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), auth_secret_key());
    } catch (SodiumException) {
        return null;
    }
    return $plain === false ? null : $plain;
}

function auth_mfa_factor(string $userId): ?array
{
    return db_one("SELECT * FROM acc_mfa_factors WHERE user_id = ? AND type = 'totp' ORDER BY created_at DESC LIMIT 1", [$userId]);
}

/** Store a new TOTP secret (after the user proves they can generate codes). */
function auth_enable_totp(string $userId, string $secretB32): void
{
    db_exec("DELETE FROM acc_mfa_factors WHERE user_id = ? AND type = 'totp'", [$userId]);
    db_exec("INSERT INTO acc_mfa_factors (id, user_id, type, secret_enc, label) VALUES (?, ?, 'totp', ?, 'Authenticator app')",
        [uuid7(), $userId, auth_encrypt($secretB32)]);
    audit('auth.2fa_enabled', 'user', $userId, 'user', $userId);
}

function auth_check_totp(string $userId, string $code): bool
{
    $factor = auth_mfa_factor($userId);
    $secret = $factor ? auth_decrypt((string) $factor['secret_enc']) : null;
    $step = $secret !== null ? totp_match($secret, $code) : null;
    // A code can be used once: reject a step at or before the last one accepted (stops replay of an observed code).
    $lastStep = $factor && $factor['last_used_at'] !== null ? intdiv((int) strtotime($factor['last_used_at'] . ' UTC'), 30) : -1;
    if ($step === null || $step <= $lastStep) {
        audit('auth.2fa_failed', 'user', $userId, 'user', $userId);
        return false;
    }
    db_exec('UPDATE acc_mfa_factors SET last_used_at = ? WHERE id = ?', [gmdate('Y-m-d H:i:s', $step * 30), $factor['id']]);
    return true;
}

// ---------------------------------------------------------------------------------------------------------------
// Password reset
// ---------------------------------------------------------------------------------------------------------------

/** Always behaves the same whether or not the email exists (no account enumeration). */
function auth_request_password_reset(string $email): void
{
    $user = auth_find_user_by_email($email);
    if ($user === null || in_array($user['status'], ['deleted', 'locked'], true)) {
        return;
    }
    $token = auth_issue_token('reset_password', $user['id'], (string) $user['email']);
    mail_send_template((string) $user['email'], 'password-reset', ['name' => $user['display_name'], 'url' => url('/reset-password?token=' . $token)]);
    audit('auth.reset_requested', 'user', $user['id'], 'user', $user['id']);
}

/** @return array{ok:bool, errors?:array<string,string>} */
function auth_reset_password(string $raw, string $password, string $confirm): array
{
    $token = auth_find_token('reset_password', $raw);
    if ($token === null) {
        return ['ok' => false, 'errors' => ['token' => t('auth.reset.invalid')]];
    }
    $errors = [];
    foreach (auth_password_problems($password, (string) $token['email']) as $p) {
        $errors['password'] ??= $p;
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = t('auth.password.mismatch');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    db_tx(function () use ($token, $password): void {
        auth_consume_token($token['id']);
        db_exec('UPDATE acc_credentials SET password_hash = ?, password_set_at = CURRENT_TIMESTAMP(3), failed_attempts = 0, locked_until = NULL WHERE user_id = ?',
            [auth_hash_password($password), $token['user_id']]);
        // A working reset link proves control of the inbox, so a still-unverified address becomes verified.
        db_exec("UPDATE acc_users SET email_verified_at = COALESCE(email_verified_at, CURRENT_TIMESTAMP(3)),
                 status = IF(status = 'pending_verification', 'active', status) WHERE id = ?", [$token['user_id']]);
    });
    audit('auth.password_reset', 'user', $token['user_id'], 'user', $token['user_id']);
    $user = auth_find_user($token['user_id']);
    if ($user !== null) {
        mail_send_template((string) $user['email'], 'password-changed', ['name' => $user['display_name'], 'reset_url' => url('/forgot-password')]);
    }
    return ['ok' => true];
}

/* --- Phone numbers and one-time codes (step 0.7) ---------------------------------------------------------------- */

/** Normalise a phone number to E.164 (+2348012345678). Nigerian local numbers (080…) get +234. Null if invalid. */
function phone_normalise(string $input): ?string
{
    $digits = preg_replace('/\D/', '', $input) ?? '';
    $plus = str_starts_with(trim($input), '+');
    $cc = (string) config('messaging.otp.default_country', '234');
    if (!$plus && str_starts_with($digits, '0') && strlen($digits) === 11) {
        $digits = $cc . substr($digits, 1);
    } elseif (!$plus && strlen($digits) === 10 && $digits[0] !== '0') {
        $digits = $cc . $digits;
    }
    if (strlen($digits) < 10 || strlen($digits) > 15 || $digits[0] === '0') {
        return null;
    }
    if (str_starts_with($digits, '234') && strlen($digits) !== 13) {
        return null;   // Nigerian numbers have 10 digits after +234
    }
    return '+' . $digits;
}

/** SQ-X19: one-time codes go only to the country codes in messaging.otp.countries (default Nigeria, 234). */
function otp_country_allowed(string $e164): bool
{
    foreach ((array) config('messaging.otp.countries', ['234']) as $cc) {
        if ($cc !== '' && str_starts_with($e164, '+' . $cc)) {
            return true;
        }
    }
    return false;
}

/** Keyed hash of a phone number for lookups and uniqueness (the number itself is stored encrypted). */
function phone_hash(string $e164): string
{
    return hash_hmac('sha256', 'phone:' . $e164, auth_secret_key(), true);
}

/** Masked number for screens: +234 80• ••• 4567. */
function phone_mask(string $e164): string
{
    return substr($e164, 0, 6) . str_repeat('•', max(0, strlen($e164) - 10)) . ' ' . substr($e164, -4);
}

/**
 * Send a one-time code to a number. Old codes for the same number and purpose stop working. When the SMS can't be
 * sent and $fallbackEmail is given (the verified email of the account that owns the number), the code is emailed.
 * @return array{ok:bool, error?:string, channel?:string}
 */
function otp_issue(string $purpose, string $e164, string $channel = 'sms', ?string $fallbackEmail = null): array
{
    $c = (array) config('messaging.otp');
    $dest = phone_hash($e164);
    $recent = db_one('SELECT created_at FROM acc_otp_challenges WHERE destination_hash = ? AND purpose = ? ORDER BY created_at DESC LIMIT 1', [$dest, $purpose]);
    if ($recent !== null && strtotime($recent['created_at'] . ' UTC') > time() - (int) $c['resend_seconds']) {
        return ['ok' => false, 'error' => 'wait'];
    }
    if (!otp_country_allowed($e164)) {
        app_log('warning', 'otp_country_blocked', ['prefix' => substr($e164, 0, 4)]);
        return ['ok' => false, 'error' => 'country'];
    }
    $counts = db_one('SELECT SUM(created_at > DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 1 HOUR)) AS hour, COUNT(*) AS day FROM acc_otp_challenges
                      WHERE destination_hash = ? AND created_at > DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 1 DAY)', [$dest]) ?? [];
    if ((int) ($counts['hour'] ?? 0) >= (int) $c['per_number_per_hour'] || (int) ($counts['day'] ?? 0) >= (int) ($c['per_number_per_day'] ?? 10)) {
        return ['ok' => false, 'error' => 'too_many'];
    }
    $code = str_pad((string) random_int(0, 10 ** (int) $c['length'] - 1), (int) $c['length'], '0', STR_PAD_LEFT);
    db_exec('UPDATE acc_otp_challenges SET consumed_at = CURRENT_TIMESTAMP(3) WHERE destination_hash = ? AND purpose = ? AND consumed_at IS NULL', [$dest, $purpose]);
    db_exec('INSERT INTO acc_otp_challenges (id, purpose, destination_hash, channel, code_hash, expires_at) VALUES (?, ?, ?, ?, ?, DATE_ADD(UTC_TIMESTAMP(3), INTERVAL ? SECOND))',
        [uuid7(), $purpose, $dest, $channel, password_hash($code, PASSWORD_DEFAULT), (int) $c['ttl_seconds']]);
    $minutes = intdiv((int) $c['ttl_seconds'], 60);
    if (sms_send($e164, t('auth.phone.sms', ['code' => $code, 'minutes' => $minutes]))) {
        return ['ok' => true, 'channel' => 'sms'];
    }
    if ($fallbackEmail !== null && filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL)
        && mail_send_template($fallbackEmail, 'otp', ['code' => $code, 'minutes' => $minutes, 'purpose' => $purpose, 'phone' => phone_mask($e164)])) {
        db_exec("UPDATE acc_otp_challenges SET channel = 'email' WHERE destination_hash = ? AND purpose = ? AND consumed_at IS NULL", [$dest, $purpose]);
        app_log('warning', 'otp_sms_failed_email_sent', ['purpose' => $purpose]);
        return ['ok' => true, 'channel' => 'email'];
    }
    return ['ok' => false, 'error' => 'send_failed'];
}

/** Check a code. Each wrong try counts; after max_attempts the code is void. */
function otp_check(string $purpose, string $e164, string $code): bool
{
    $code = preg_replace('/\D/', '', $code) ?? '';
    $row = db_one('SELECT * FROM acc_otp_challenges WHERE destination_hash = ? AND purpose = ? AND consumed_at IS NULL AND expires_at > UTC_TIMESTAMP(3)
                   ORDER BY created_at DESC LIMIT 1', [phone_hash($e164), $purpose]);
    if ($row === null || (int) $row['attempts'] >= (int) config('messaging.otp.max_attempts') || $code === '') {
        return false;
    }
    $wrongKey = 'otp-wrong:' . bin2hex(phone_hash($e164));   // SQ-A13: wrong guesses per number, across reissued codes
    if (rate_hit($wrongKey, 3600, 0) >= (int) config('messaging.otp.wrong_per_number_per_hour', 10)) {
        return false;
    }
    if (!password_verify($code, (string) $row['code_hash'])) {
        db_exec('UPDATE acc_otp_challenges SET attempts = attempts + 1 WHERE id = ?', [$row['id']]);
        rate_hit($wrongKey, 3600);
        return false;
    }
    db_exec('UPDATE acc_otp_challenges SET consumed_at = CURRENT_TIMESTAMP(3) WHERE id = ?', [$row['id']]);
    return true;
}

/** Start verifying a phone number for a signed-in adult. @return array{ok:bool, error?:string, phone?:string} */
function auth_phone_start(array $user, string $input): array
{
    if (!empty($user['is_child'])) {
        return ['ok' => false, 'error' => 'not_allowed'];
    }
    $e164 = phone_normalise($input);
    if ($e164 === null) {
        return ['ok' => false, 'error' => 'invalid'];
    }
    $owner = db_one('SELECT id FROM acc_users WHERE phone_hash = ?', [phone_hash($e164)]);
    if ($owner !== null && $owner['id'] !== $user['id']) {
        return ['ok' => false, 'error' => 'taken'];
    }
    $r = otp_issue('verify_phone', $e164);
    return $r['ok'] ? ['ok' => true, 'phone' => $e164] : $r;
}

/** Confirm the code and save the verified number (encrypted, with a lookup hash). */
function auth_phone_confirm(array $user, string $e164, string $code): bool
{
    if (!otp_check('verify_phone', $e164, $code)) {
        return false;
    }
    db_exec('UPDATE acc_users SET phone_enc = ?, phone_hash = ?, phone_verified_at = CURRENT_TIMESTAMP(3) WHERE id = ?', [auth_encrypt($e164), phone_hash($e164), $user['id']]);
    audit('auth.phone_verified', 'user', $user['id'], 'user', $user['id']);
    return true;
}

/** The signed-in user's verified number, if any. */
function auth_phone_of(string $userId): ?string
{
    $u = db_one('SELECT phone_enc, phone_verified_at FROM acc_users WHERE id = ?', [$userId]);
    return $u && $u['phone_enc'] !== null && $u['phone_verified_at'] !== null ? auth_decrypt((string) $u['phone_enc']) : null;
}

/** Phone sign-in step 1: send a code if an active account has this verified number. The answer never reveals which. */
function auth_phone_login_start(string $input): array
{
    $e164 = phone_normalise($input);
    if ($e164 === null) {
        return ['ok' => false, 'error' => 'invalid'];
    }
    if (!otp_country_allowed($e164)) {   // the same answer whether or not the number has an account
        return ['ok' => false, 'error' => 'country', 'phone' => $e164];
    }
    $u = db_one("SELECT id, email, email_verified_at FROM acc_users WHERE phone_hash = ? AND phone_verified_at IS NOT NULL AND status = 'active'", [phone_hash($e164)]);
    if ($u !== null) {
        $r = otp_issue('login', $e164, 'sms', $u['email_verified_at'] !== null ? $u['email'] : null);   // SMS down: the code goes to the account's verified email
        if (!$r['ok'] && $r['error'] !== 'send_failed') {
            return $r + ['phone' => $e164];
        }
    }
    return ['ok' => true, 'phone' => $e164];
}

/** Phone sign-in step 2: the account for a correct code, or null. */
function auth_phone_login(string $e164, string $code): ?array
{
    if (!otp_check('login', $e164, $code)) {
        return null;
    }
    $u = db_one("SELECT * FROM acc_users WHERE phone_hash = ? AND phone_verified_at IS NOT NULL AND status = 'active'", [phone_hash($e164)]);
    if ($u !== null) {
        audit('auth.login_phone_code', 'user', $u['id'], 'user', $u['id']);
    }
    return $u;
}

/* ------------------------------------------------------------------------------------------------------------------
 * Demo one-click sign-in (/dev/login): local and staging only, for seeded @demo.iqskool.com accounts and their
 * children. It signs in exactly as a real sign-in does (same session, roles and home page) but skips the password and
 * the staff 2FA code, so every role can be tried in one click. Never available in production (config
 * auth.demo_quick_login is false there whatever the environment says). Spec: docs/local-setup.md §5
 * ---------------------------------------------------------------------------------------------------------------- */

const DEMO_EMAIL_DOMAIN = '@demo.iqskool.com';
// Two families on the Free plan for trying a Paystack payment (database/seeds/demo/paystack_demo_families.sql).
const DEMO_PAY_FAMILIES = [
    'paydemo1@demo.iqskool.com' => ['parent' => 'Chioma Okafor', 'child' => 'Ebuka'],
    'paydemo2@demo.iqskool.com' => ['parent' => 'Ibrahim Bello', 'child' => 'Fatima'],
];

// One-click role buttons on the sign-in page and the demo bar inside the app (local and staging only).
const DEMO_QUICK_ROLES = [
    'learner' => 'learner@demo.iqskool.com', 'parent' => 'parent@demo.iqskool.com', 'tutor' => 'tutor@demo.iqskool.com',
    'teacher' => 'teacher@demo.iqskool.com', 'school' => 'school@demo.iqskool.com', 'specialist' => 'specialist@demo.iqskool.com',
    'admin' => 'admin@demo.iqskool.com',
];

function demo_quick_login_enabled(): bool
{
    return (bool) config('auth.demo_quick_login') && config('app.env') !== 'production';
}

/*
 * Developer access (/dev hub, /dev/login, demo bar). Demo details are for developers only: on staging (or wherever
 * DEV_ACCESS_KEY is set) a developer enters the key once and gets a signed, HttpOnly cookie for 12 hours. Without a key
 * of 16+ characters, staging keeps /dev closed. Local machines are open unless a key is set.
 */
const DEV_ACCESS_COOKIE = 'iqs_dev';
const DEV_ACCESS_HOURS = 12;

function dev_access_required(): bool
{
    return (string) config('auth.dev_access_key') !== '' || config('app.env') === 'staging';
}

/** The developer hub exists here: demo sign-in is on, and a usable key is set where one is required. */
function dev_hub_enabled(): bool
{
    return demo_quick_login_enabled() && (!dev_access_required() || strlen((string) config('auth.dev_access_key')) >= 16);
}

/** The cookie value that proves the key was entered (changes when the key or APP_KEY changes). */
function dev_access_token(string $key, int $day): string
{
    return hash_hmac('sha256', 'iqs-dev-access|' . $day . '|' . $key, auth_secret_key());
}

function dev_access_ok(): bool
{
    if (!dev_hub_enabled()) {
        return false;
    }
    if (!dev_access_required()) {
        return true;
    }
    $cookie = (string) ($_COOKIE[DEV_ACCESS_COOKIE] ?? '');
    [$exp, $mac] = array_pad(explode('.', $cookie, 2), 2, '');
    return ctype_digit($exp) && (int) $exp > time()
        && hash_equals(dev_access_token((string) config('auth.dev_access_key'), (int) $exp), $mac);
}

/** Check the developer key (rate-limited by the caller); on success set the access cookie. */
function dev_unlock(string $key): bool
{
    $want = (string) config('auth.dev_access_key');
    if (!dev_hub_enabled() || $want === '' || !hash_equals($want, $key)) {
        audit('dev.unlock_failed', 'public', null, null, null, ['ip' => client_ip_hash()]);
        return false;
    }
    $exp = time() + DEV_ACCESS_HOURS * 3600;
    setcookie(DEV_ACCESS_COOKIE, $exp . '.' . dev_access_token($want, $exp), ['expires' => $exp, 'path' => '/',
        'secure' => str_starts_with((string) config('app.url'), 'https://'), 'httponly' => true, 'samesite' => 'Lax']);
    audit('dev.unlocked', 'public', null, null, null, ['ip' => client_ip_hash()]);
    return true;
}

/** Facts about this machine for the developer hub (no secrets). */
function dev_env_info(): array
{
    $last = db_one('SELECT name, applied_at FROM sys_migrations ORDER BY version DESC LIMIT 1');
    return [
        'env' => (string) config('app.env'), 'debug' => (bool) config('app.debug'), 'url' => (string) config('app.url'),
        'php' => PHP_VERSION, 'db' => (string) (db_one('SELECT VERSION() AS v')['v'] ?? ''),
        'migrations' => (int) (db_one('SELECT COUNT(*) AS n FROM sys_migrations')['n'] ?? 0), 'last_migration' => (string) ($last['name'] ?? ''),
        'paystack' => paystack_mode(), 'payouts' => payout_provider(), 'kyc' => (bool) config('payments.kyc.required'),
        'mail' => (string) config('mail.driver', ''), 'sms' => (string) config('messaging.sms.driver', ''),
        'demo_users' => (int) (db_one('SELECT COUNT(*) AS n FROM acc_users WHERE email LIKE ?', ['%' . DEMO_EMAIL_DOMAIN])['n'] ?? 0),
        'key_required' => dev_access_required(),
    ];
}

/** Demo accounts by group: adults (with their roles) and the children of demo parents. */
function demo_accounts(): array
{
    $adults = [];
    foreach (db_all("SELECT id, email, display_name, role_primary FROM acc_users WHERE email LIKE ? AND status = 'active' ORDER BY role_primary, email", ['%' . DEMO_EMAIL_DOMAIN]) as $u) {
        $u['roles'] = auth_user_roles($u['id']);
        $u['staff'] = auth_is_staff($u['id']);
        $adults[] = $u;
    }
    $children = db_all("SELECT p.id, p.display_name, p.band, u.email AS guardian_email, l.method
                        FROM prf_learner_profiles p JOIN prf_guardian_links g ON g.learner_id = p.id JOIN acc_users u ON u.id = g.guardian_user_id
                        JOIN acc_learner_logins l ON l.learner_id = p.id
                        WHERE p.user_id IS NULL AND p.status = 'active' AND u.email LIKE ? GROUP BY p.id ORDER BY p.display_name", ['%' . DEMO_EMAIL_DOMAIN]);
    return ['adults' => $adults, 'children' => $children];
}

/** For a Paystack demo family that is signed in: the Pro checkout for their child (3 months), else null. */
function demo_pay_checkout(string $email): ?string
{
    $user = current_user();
    if (!isset(DEMO_PAY_FAMILIES[$email]) || $user === null || ($user['email'] ?? '') !== $email) {
        return null;
    }
    $child = array_key_first(billing_payable_learners($user));
    return $child === null ? null : '/checkout?' . http_build_query(['type' => 'plan', 'code' => 'plan.pro', 'months' => 3, 'learner' => [$child]]);
}

/**
 * Sign in as a demo account (kind "user" with an email, or "child" with a learner id). Returns the page to go to,
 * or null when quick sign-in is off or the account is not a demo account.
 */
function demo_quick_login(string $kind, string $id, string $role = ''): ?string
{
    if (!dev_access_ok()) {
        return null;
    }
    if ($kind === 'child') {
        foreach (demo_accounts()['children'] as $c) {
            if ($c['id'] === $id) {
                $p = db_one('SELECT p.*, l.method FROM prf_learner_profiles p JOIN acc_learner_logins l ON l.learner_id = p.id WHERE p.id = ?', [$id]);
                child_login_session($p);
                $_SESSION['demo_session'] = true;   // shows the demo bar in this session only
                return '/learn';
            }
        }
        return null;
    }
    $email = mb_strtolower(trim($id));
    $user = str_ends_with($email, DEMO_EMAIL_DOMAIN) ? auth_find_user_by_email($email) : null;
    if ($user === null || $user['status'] !== 'active') {
        return null;
    }
    auth_login_user($user, 'demo_quick');
    $_SESSION['mfa_ok'] = true;   // demo only: no 2FA code (real staff sign-in still requires it)
    $_SESSION['demo_session'] = true;   // shows the demo bar in this session only
    if ($role !== '' && (DEMO_QUICK_ROLES[$role] ?? null) === $email) {   // a role button opens that role's dashboard (PL-076: Specialist)
        dashboard_switch_role($role);
    }
    return auth_home_path();
}
