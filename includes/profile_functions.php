<?php
/**
 * IQSkool — learner profiles and child login (step 0.7b).
 *
 * Children are learner profiles (prf_learner_profiles) owned by a household, school or club — they have no email
 * account. A guardian adds a child (that is the consent: method guardian_account), chooses a PIN or picture password,
 * and trusts the family's devices. On a trusted device the child picks their profile and enters the PIN or pictures.
 * Rules: secrets hashed with Argon2id; 5 wrong tries lock the profile for 15 minutes and email the guardians;
 * the device cookie is random and only its hash is stored; child sessions last 60 minutes idle.
 * Spec: docs/auth-guide.md §1, §4 · docs/safeguarding-and-child-safety.md · config/auth.php (child)
 */
declare(strict_types=1);

/** The 12 pictures a child can use for a picture password: code => [emoji, label]. */
function child_pictures(): array
{
    return ['lion' => ['🦁', 'Lion'], 'elephant' => ['🐘', 'Elephant'], 'giraffe' => ['🦒', 'Giraffe'], 'turtle' => ['🐢', 'Turtle'],
            'fish' => ['🐟', 'Fish'], 'butterfly' => ['🦋', 'Butterfly'], 'sunflower' => ['🌻', 'Sunflower'], 'orange' => ['🍊', 'Orange'],
            'ball' => ['⚽', 'Football'], 'car' => ['🚗', 'Car'], 'moon' => ['🌙', 'Moon'], 'star' => ['⭐', 'Star']];
}

/** Avatar emoji for a profile (stable per profile, from its avatar_id or its pseudo id). */
function child_avatar(array $profile): string
{
    $avatars = ['🦊', '🐼', '🐯', '🐨', '🐸', '🐵', '🦉', '🐬', '🦄', '🐙', '🐝', '🐞'];
    $key = (string) ($profile['avatar_id'] ?? '') !== '' ? (string) $profile['avatar_id'] : (string) $profile['pseudo_id'];
    return $avatars[hexdec(substr(md5($key), 0, 4)) % count($avatars)];
}

/** Problems with a PIN or picture sequence (empty = fine). $secret: PIN digits, or picture codes joined by "-". */
function child_secret_problems(string $method, string $secret): array
{
    $c = (array) config('auth.child');
    if ($method === 'pin') {
        if (!preg_match('/^\d{' . $c['pin_min'] . ',' . $c['pin_max'] . '}$/', $secret)) {
            return [t('child.pin_format', ['min' => $c['pin_min'], 'max' => $c['pin_max']])];
        }
        $digits = str_split($secret);
        $ascending = str_contains('01234567890', $secret);
        $descending = str_contains('09876543210', $secret);
        if (count(array_unique($digits)) === 1 || $ascending || $descending || in_array($secret, ['1212', '2580', '1122', '6969', '1004'], true)) {
            return [t('child.pin_easy')];
        }
        return [];
    }
    if ($method === 'picture') {
        $parts = $secret === '' ? [] : explode('-', $secret);
        if (count($parts) !== (int) $c['picture_length'] || array_diff($parts, array_keys(child_pictures())) !== []) {
            return [t('child.picture_format', ['n' => $c['picture_length']])];
        }
        if (count(array_unique($parts)) === 1) {
            return [t('child.picture_easy')];
        }
        return [];
    }
    return [t('common.validation.in')];
}

/** Read the PIN or picture sequence from a submitted form. */
function child_secret_from_input(string $method, array $input): string
{
    if ($method === 'pin') {
        return preg_replace('/\D/', '', (string) ($input['pin'] ?? '')) ?? '';
    }
    $parts = [];
    for ($i = 1; $i <= (int) config('auth.child.picture_length'); $i++) {
        $parts[] = preg_replace('/[^a-z]/', '', (string) ($input["pic$i"] ?? '')) ?? '';
    }
    return implode('-', array_filter($parts));
}

/** The guardian's household organisation (created if they have none). */
function child_household_for(string $guardianId): string
{
    $row = db_one("SELECT o.id FROM org_organizations o JOIN org_memberships m ON m.org_id = o.id
                   WHERE m.user_id = ? AND m.role IN ('owner','guardian') AND m.status = 'active' AND o.type = 'household'
                   ORDER BY m.role = 'owner' DESC, o.created_at LIMIT 1", [$guardianId]);
    if ($row !== null) {
        return $row['id'];
    }
    $user = auth_find_user($guardianId);
    $orgId = uuid7();
    db_exec("INSERT INTO org_organizations (id, type, name) VALUES (?, 'household', ?)", [$orgId, ($user['display_name'] ?? 'My') . "'s family"]);
    db_exec("INSERT INTO org_memberships (org_id, user_id, role) VALUES (?, ?, 'owner')", [$orgId, $guardianId]);
    $_SESSION['org_ids'] = array_values(array_unique(array_merge((array) ($_SESSION['org_ids'] ?? []), [$orgId])));
    return $orgId;
}

/**
 * A guardian adds a child profile with a PIN or picture login.
 * @return array{ok:bool, errors?:array<string,string>, learner_id?:string}
 */
function child_add(string $guardianId, array $input): array
{
    [$clean, $errors] = validate($input, ['name' => 'required|min:2|max:30', 'birth_year' => 'required|int', 'birth_month' => 'required|int',
                                         'method' => 'required|in:pin,picture']);
    $age = null;
    if (!isset($errors['birth_year']) && !isset($errors['birth_month'])) {
        $age = auth_age((int) $clean['birth_year'], (int) $clean['birth_month']);
        if ($age < (int) config('auth.child.min_age') || $age > (int) config('auth.child.max_age') || $clean['birth_month'] < 1 || $clean['birth_month'] > 12) {
            $errors['birth_year'] = t('child.age_range');
        }
    }
    $secret = child_secret_from_input((string) $clean['method'], $input);
    if (!isset($errors['method'])) {
        foreach (child_secret_problems((string) $clean['method'], $secret) as $p) {
            $errors[$clean['method'] === 'pin' ? 'pin' : 'pic1'] ??= $p;
        }
    }
    if (empty($input['consent'])) {
        $errors['consent'] = t('child.consent_required');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $learnerId = uuid7();
    $policy = db_one("SELECT id FROM cns_policy_versions WHERE policy = 'children_privacy' ORDER BY published_at DESC LIMIT 1")
        ?? db_one("SELECT id FROM cns_policy_versions WHERE policy = 'privacy' ORDER BY published_at DESC LIMIT 1");
    $orgId = '';
    db_tx(function () use ($guardianId, $clean, $age, $secret, $learnerId, $policy, &$orgId): void {
        $orgId = child_household_for($guardianId);
        db_exec('INSERT INTO prf_learner_profiles (id, org_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$learnerId, $orgId, uuid7(), $clean['name'], $clean['birth_year'], $clean['birth_month'], auth_band((int) $age)]);
        db_exec("INSERT INTO prf_guardian_links (guardian_user_id, learner_id, relationship, is_primary) VALUES (?, ?, 'parent', 1)", [$guardianId, $learnerId]);
        if ($policy !== null) {
            db_exec("INSERT INTO cns_consents (id, org_id, learner_id, guardian_user_id, scope, policy_version_id, method, granted_at)
                     VALUES (?, ?, ?, ?, 'account', ?, 'guardian_account', CURRENT_TIMESTAMP(3))", [uuid7(), $orgId, $learnerId, $guardianId, $policy['id']]);
        }
        db_exec('INSERT INTO acc_learner_logins (learner_id, org_id, method, secret_hash) VALUES (?, ?, ?, ?)',
            [$learnerId, $orgId, $clean['method'], password_hash($secret, PASSWORD_ARGON2ID)]);
        emit_event('learner.added', 'learner', $learnerId, ['band' => auth_band((int) $age), 'login' => $clean['method']], $orgId);
    });
    audit('learner.added', 'user', $guardianId, 'learner', $learnerId, ['method' => $clean['method']], $orgId);
    return ['ok' => true, 'learner_id' => $learnerId];
}

/** Children a guardian may manage (linked through prf_guardian_links). */
function child_list_for_guardian(string $guardianId): array
{
    return db_all("SELECT p.id, p.org_id, p.pseudo_id, p.display_name, p.birth_year, p.birth_month, p.band, p.avatar_id, p.status, p.user_id,
                          l.method AS login_method, l.locked_until, l.failed_attempts
                   FROM prf_guardian_links g JOIN prf_learner_profiles p ON p.id = g.learner_id
                   LEFT JOIN acc_learner_logins l ON l.learner_id = p.id
                   WHERE g.guardian_user_id = ? AND p.status <> 'erased' ORDER BY p.created_at", [$guardianId]);
}

/** One child the guardian is linked to, or null. */
function child_for_guardian(string $guardianId, string $learnerId): ?array
{
    foreach (child_list_for_guardian($guardianId) as $c) {
        if ($c['id'] === $learnerId) {
            return $c;
        }
    }
    return null;
}

/** Change a child's login (method and secret). Also unlocks the profile. */
function child_set_login(string $guardianId, string $learnerId, array $input): array
{
    $child = child_for_guardian($guardianId, $learnerId);
    if ($child === null) {
        return ['ok' => false, 'errors' => ['method' => t('child.not_yours')]];
    }
    $method = in_array($input['method'] ?? '', ['pin', 'picture'], true) ? (string) $input['method'] : '';
    $secret = child_secret_from_input($method, $input);
    $problems = child_secret_problems($method, $secret);
    if ($problems !== []) {
        return ['ok' => false, 'errors' => [$method === 'pin' ? 'pin' : 'pic1' => $problems[0]]];
    }
    db_exec('INSERT INTO acc_learner_logins (learner_id, org_id, method, secret_hash) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE method = VALUES(method), secret_hash = VALUES(secret_hash), failed_attempts = 0, locked_until = NULL',
        [$learnerId, $child['org_id'], $method, password_hash($secret, PASSWORD_ARGON2ID)]);
    audit('learner.login_changed', 'user', $guardianId, 'learner', $learnerId, ['method' => $method], $child['org_id']);
    return ['ok' => true];
}

// --- trusted devices -----------------------------------------------------------------------------------------------

/** Trust the current browser for child login in the guardian's household. Sets the device cookie. */
function device_trust(string $guardianId, string $label): string
{
    $orgId = child_household_for($guardianId);
    $token = bin2hex(random_bytes(32));
    $id = uuid7();
    db_exec('INSERT INTO acc_devices (id, org_id, label, trusted_by, token_hash, last_seen_at) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP(3))',
        [$id, $orgId, mb_substr(trim($label) !== '' ? trim($label) : 'Family device', 0, 80), $guardianId, hash('sha256', $token, true)]);
    $days = (int) config('auth.child.device_days');
    setcookie((string) config('auth.child.device_cookie'), $token, ['expires' => time() + $days * 86400, 'path' => '/',
        'secure' => str_starts_with((string) config('app.url'), 'https://'), 'httponly' => true, 'samesite' => 'Lax']);
    audit('device.trusted', 'user', $guardianId, 'device', $id, [], $orgId);
    return $id;
}

/** The trusted device this browser belongs to (valid, not revoked, not expired), or null. */
function device_current(): ?array
{
    $token = (string) ($_COOKIE[(string) config('auth.child.device_cookie')] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $device = db_one('SELECT * FROM acc_devices WHERE token_hash = ? AND revoked_at IS NULL AND created_at > DATE_SUB(CURRENT_TIMESTAMP(3), INTERVAL ? DAY)',
        [hash('sha256', $token, true), (int) config('auth.child.device_days')]);
    if ($device !== null) {
        db_exec('UPDATE acc_devices SET last_seen_at = CURRENT_TIMESTAMP(3) WHERE id = ?', [$device['id']]);
    }
    return $device;
}

/** Devices trusted in the guardian's households. */
function device_list_for_guardian(string $guardianId): array
{
    return db_all("SELECT d.id, d.label, d.created_at, d.last_seen_at, d.revoked_at, u.display_name AS trusted_by_name
                   FROM acc_devices d JOIN org_memberships m ON m.org_id = d.org_id AND m.user_id = ? AND m.role IN ('owner','guardian')
                   LEFT JOIN acc_users u ON u.id = d.trusted_by
                   WHERE d.revoked_at IS NULL ORDER BY d.created_at DESC", [$guardianId]);
}

function device_revoke(string $guardianId, string $deviceId): bool
{
    $n = db_exec("UPDATE acc_devices d JOIN org_memberships m ON m.org_id = d.org_id AND m.user_id = ? AND m.role IN ('owner','guardian')
                  SET d.revoked_at = CURRENT_TIMESTAMP(3) WHERE d.id = ? AND d.revoked_at IS NULL", [$guardianId, $deviceId]);
    if ($n > 0) {
        audit('device.revoked', 'user', $guardianId, 'device', $deviceId);
    }
    return $n > 0;
}

// --- child sign-in -------------------------------------------------------------------------------------------------

/** Profiles that can sign in on this device (children in the device's organisation with a PIN or picture login). */
function child_profiles_for_device(array $device): array
{
    return db_all("SELECT p.id, p.pseudo_id, p.display_name, p.avatar_id, p.band, l.method
                   FROM prf_learner_profiles p JOIN acc_learner_logins l ON l.learner_id = p.id
                   WHERE p.org_id = ? AND p.status = 'active' AND l.method IN ('pin','picture') ORDER BY p.display_name", [$device['org_id']]);
}

/**
 * Check a child's PIN or pictures on a trusted device.
 * @return array{ok:bool, error?:string, profile?:array}  error: invalid | locked | device
 */
function child_attempt_login(array $device, string $learnerId, array $input): array
{
    $profile = db_one("SELECT p.*, l.method, l.secret_hash, l.failed_attempts, l.locked_until
                       FROM prf_learner_profiles p JOIN acc_learner_logins l ON l.learner_id = p.id
                       WHERE p.id = ? AND p.org_id = ? AND p.status = 'active'", [$learnerId, $device['org_id']]);
    if ($profile === null) {
        return ['ok' => false, 'error' => 'device'];
    }
    return child_check_secret($profile, $input);
}

/**
 * Check a learner's PIN or picture password with lockout (shared by family-device and class-code sign-in).
 * $profile: prf_learner_profiles row joined with acc_learner_logins (method, secret_hash, failed_attempts, locked_until).
 * @return array{ok:bool, error?:string, profile?:array}
 */
function child_check_secret(array $profile, array $input): array
{
    $learnerId = (string) $profile['id'];
    if ($profile['locked_until'] !== null && strtotime($profile['locked_until'] . ' UTC') > time()) {
        return ['ok' => false, 'error' => 'locked'];
    }
    $secret = child_secret_from_input((string) $profile['method'], $input);
    if (!password_verify($secret, (string) $profile['secret_hash'])) {
        $fails = (int) $profile['failed_attempts'] + 1;
        $max = (int) config('auth.child.max_failed');
        if ($fails >= $max) {
            db_exec('UPDATE acc_learner_logins SET failed_attempts = 0, locked_until = DATE_ADD(CURRENT_TIMESTAMP(3), INTERVAL ? MINUTE) WHERE learner_id = ?',
                [(int) config('auth.child.lockout_minutes'), $learnerId]);
            audit('learner.login_locked', 'learner', $learnerId, 'learner', $learnerId, [], $profile['org_id']);
            child_notify_guardians_locked($profile);
            return ['ok' => false, 'error' => 'locked'];
        }
        db_exec('UPDATE acc_learner_logins SET failed_attempts = ? WHERE learner_id = ?', [$fails, $learnerId]);
        audit('learner.login_failed', 'learner', $learnerId, 'learner', $learnerId, [], $profile['org_id']);
        return ['ok' => false, 'error' => 'invalid'];
    }
    db_exec('UPDATE acc_learner_logins SET failed_attempts = 0, locked_until = NULL WHERE learner_id = ?', [$learnerId]);
    return ['ok' => true, 'profile' => $profile];
}

function child_notify_guardians_locked(array $profile): void
{
    foreach (db_all("SELECT u.email, u.display_name FROM prf_guardian_links g JOIN acc_users u ON u.id = g.guardian_user_id
                     WHERE g.learner_id = ? AND u.status = 'active'", [$profile['id']]) as $g) {
        mail_send_template((string) $g['email'], 'child-locked', ['name' => $g['display_name'], 'child' => $profile['display_name'],
            'minutes' => config('auth.child.lockout_minutes'), 'url' => url('/parent/children')]);
    }
}

/** Start a child session (learner dashboard only; no email, no adult pages). */
function child_login_session(array $profile): void
{
    session_boot();
    session_regenerate_id(true);
    $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
    $_SESSION += ['uid' => $profile['id'], 'learner_id' => $profile['id'], 'is_child' => true, 'name' => $profile['display_name'], 'email' => '',
                  'roles' => ['learner'], 'active_role' => 'learner', 'role' => 'learner', 'org_ids' => [$profile['org_id']],
                  'is_staff' => false, 'mfa_ok' => true, 'auth_at' => time(), 'last_seen' => time()];
    audit('learner.login', 'learner', $profile['id'], 'learner', $profile['id'], ['method' => $profile['method']], $profile['org_id']);
    emit_event('learner.signed_in', 'learner', $profile['id'], ['method' => $profile['method']], $profile['org_id']);
}

/** The learner profile for the signed-in learner (child session or a 13+ learner account), or null. */
function current_learner_profile(): ?array
{
    $user = current_user();
    if ($user === null) {
        return null;
    }
    return !empty($user['learner_id'])
        ? db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [$user['learner_id']])
        : db_one('SELECT * FROM prf_learner_profiles WHERE user_id = ?', [$user['id']]);
}
