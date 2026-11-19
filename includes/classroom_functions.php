<?php
/**
 * IQSkool — classes and class-code sign-in (step 0.7; the rest of classroom basics is step 1.7).
 * A teacher or school admin creates a class in their school (or club); the class gets a join code (org_join_codes).
 * The teacher adds learners with a first name, birth month and a 4-picture password; the school records consent as
 * the guardian's agent (cns_consents method school_agent, SG-02). Learners sign in on any school device at
 * /class-login: class code → tap their name → tap their pictures. Lockout is shared with family sign-in.
 * Spec: docs/auth-guide.md §4 · docs/safeguarding-and-child-safety.md SG-01–SG-03 · docs/DATABASE.md §5.12
 */
declare(strict_types=1);

const CLASS_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // no 0/O, 1/I
const CLASS_CODE_DAYS = 180;

/** Schools and clubs where the user teaches or administers: org_id => name. */
function class_orgs_for(string $userId): array
{
    return array_column(db_all("SELECT o.id, o.name FROM org_memberships m JOIN org_organizations o ON o.id = m.org_id
                                WHERE m.user_id = ? AND m.status = 'active' AND m.role IN ('teacher','school_admin') AND o.type IN ('school','club')
                                GROUP BY o.id, o.name ORDER BY o.name", [$userId]), 'name', 'id');
}

/** A new, unused join code like QX7-4KD. */
function class_new_code(): string
{
    do {
        $c = '';
        for ($i = 0; $i < 6; $i++) {
            $c .= CLASS_CODE_ALPHABET[random_int(0, strlen(CLASS_CODE_ALPHABET) - 1)];
        }
        $code = substr($c, 0, 3) . '-' . substr($c, 3);
    } while (db_one('SELECT 1 AS x FROM org_join_codes WHERE code = ?', [$code]) !== null);
    return $code;
}

/** Normalise what a learner types: lower case, spaces and missing dash are fine. */
function class_code_normalise(string $input): string
{
    $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input) ?? '');
    return strlen($c) === 6 ? substr($c, 0, 3) . '-' . substr($c, 3) : $c;
}

/** @return array{ok:bool, errors?:array, id?:string} */
function class_create(array $user, array $input): array
{
    $orgs = class_orgs_for($user['id']);
    $orgId = (string) ($input['org_id'] ?? array_key_first($orgs) ?? '');
    $name = trim((string) ($input['name'] ?? ''));
    $errors = [];
    if (!isset($orgs[$orgId])) {
        $errors['org_id'] = t('classroom.err_org');
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        $errors['name'] = t('classroom.err_name');
    }
    $level = (string) ($input['class_level'] ?? '');
    if ($level !== '' && !in_array($level, ['elementary', 'middle-school', 'high-school', 'a-level'], true)) {
        $errors['class_level'] = t('classroom.err_level');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    $code = class_new_code();
    $year = (int) gmdate('n') >= 9 ? gmdate('Y') . '/' . ((int) gmdate('Y') + 1) : ((int) gmdate('Y') - 1) . '/' . gmdate('Y');
    db_tx(function () use ($id, $orgId, $name, $level, $year, $user, $code): void {
        db_exec('INSERT INTO cls_classes (id, org_id, name, class_level, academic_year, created_by) VALUES (?, ?, ?, ?, ?, ?)', [$id, $orgId, $name, $level ?: null, $year, $user['id']]);
        db_exec("INSERT INTO cls_class_members (class_id, member_type, member_id, guardian_approved) VALUES (?, 'teacher', ?, 1)", [$id, $user['id']]);
        db_exec('INSERT INTO org_join_codes (code, org_id, class_id, expires_at) VALUES (?, ?, ?, DATE_ADD(UTC_TIMESTAMP(3), INTERVAL ? DAY))', [$code, $orgId, $id, CLASS_CODE_DAYS]);
    });
    audit('class.created', 'user', $user['id'], 'class', $id, ['name' => $name], $orgId);
    emit_event('class.created', 'class', $id, ['name' => $name], $orgId);
    return ['ok' => true, 'id' => $id];
}

/** Classes the user teaches (or administers in their schools), with learner count and current code. */
function classes_for(string $userId): array
{
    return db_all("SELECT c.*, o.name AS org_name,
                          (SELECT COUNT(*) FROM cls_class_members m WHERE m.class_id = c.id AND m.member_type = 'learner') AS learners,
                          (SELECT j.code FROM org_join_codes j WHERE j.class_id = c.id AND j.expires_at > UTC_TIMESTAMP(3) ORDER BY j.expires_at DESC LIMIT 1) AS code
                   FROM cls_classes c JOIN org_organizations o ON o.id = c.org_id
                   WHERE c.status = 'active' AND (EXISTS (SELECT 1 FROM cls_class_members t WHERE t.class_id = c.id AND t.member_type = 'teacher' AND t.member_id = ?)
                      OR c.org_id IN (SELECT org_id FROM org_memberships WHERE user_id = ? AND role = 'school_admin' AND status = 'active'))
                   ORDER BY c.created_at DESC", [$userId, $userId]);
}

/** One class the user may manage, or null (not related → callers show 404). */
function class_for_user(string $userId, string $classId): ?array
{
    foreach (classes_for($userId) as $c) {
        if ($c['id'] === $classId) {
            return $c;
        }
    }
    return null;
}

/** Learners in a class (first names, avatars, sign-in method). */
function class_learners(string $classId): array
{
    return db_all("SELECT p.id, p.display_name, p.birth_year, p.birth_month, p.band, l.method, l.locked_until, m.guardian_approved
                   FROM cls_class_members m JOIN prf_learner_profiles p ON p.id = m.member_id LEFT JOIN acc_learner_logins l ON l.learner_id = p.id
                   WHERE m.class_id = ? AND m.member_type = 'learner' AND p.status = 'active' ORDER BY p.display_name", [$classId]);
}

/**
 * Add a school-provisioned learner: profile in the school, picture password, class membership and school-agent consent.
 * @return array{ok:bool, errors?:array, id?:string}
 */
function class_add_learner(array $user, string $classId, array $input): array
{
    $class = class_for_user($user['id'], $classId);
    if ($class === null) {
        return ['ok' => false, 'errors' => ['class' => t('classroom.err_class')]];
    }
    $name = trim((string) ($input['name'] ?? ''));
    $year = (int) ($input['birth_year'] ?? 0);
    $month = (int) ($input['birth_month'] ?? 0);
    $errors = [];
    if (!preg_match('/^[\p{L}][\p{L}\' -]{1,29}$/u', $name)) {
        $errors['name'] = t('classroom.err_learner_name');
    }
    $age = ($year > 1900 && $month >= 1 && $month <= 12) ? auth_age($year, $month) : -1;
    if ($age < (int) config('auth.child.min_age') || $age > (int) config('auth.child.max_age')) {
        $errors['birth_year'] = t('child.age_range');
    }
    $secret = child_secret_from_input('picture', $input);
    foreach (child_secret_problems('picture', $secret) as $p) {
        $errors['pic1'] = $p;
    }
    if (db_one("SELECT 1 AS x FROM cls_class_members m JOIN prf_learner_profiles p ON p.id = m.member_id WHERE m.class_id = ? AND m.member_type = 'learner' AND p.display_name = ?", [$classId, $name]) !== null) {
        $errors['name'] = t('classroom.err_duplicate');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    $policy = db_one("SELECT id FROM cns_policy_versions WHERE policy = 'children_privacy' ORDER BY published_at DESC LIMIT 1")
        ?? db_one("SELECT id FROM cns_policy_versions WHERE policy = 'privacy' ORDER BY published_at DESC LIMIT 1");
    db_tx(function () use ($id, $class, $name, $year, $month, $age, $secret, $user, $classId, $policy): void {
        db_exec('INSERT INTO prf_learner_profiles (id, org_id, user_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES (?, ?, NULL, ?, ?, ?, ?, ?)',
            [$id, $class['org_id'], uuid7(), $name, $year, $month, auth_band($age)]);
        db_exec("INSERT INTO acc_learner_logins (learner_id, org_id, method, secret_hash) VALUES (?, ?, 'picture', ?)", [$id, $class['org_id'], password_hash($secret, PASSWORD_ARGON2ID)]);
        db_exec("INSERT INTO cls_class_members (class_id, member_type, member_id, guardian_approved) VALUES (?, 'learner', ?, 0)", [$classId, $id]);
        if ($policy !== null) {
            db_exec("INSERT INTO cns_consents (id, org_id, learner_id, guardian_user_id, scope, policy_version_id, method, granted_at) VALUES (?, ?, ?, ?, 'account', ?, 'school_agent', CURRENT_TIMESTAMP(3))",
                [uuid7(), $class['org_id'], $id, $user['id'], $policy['id']]);
        }
    });
    audit('class.learner_added', 'user', $user['id'], 'learner', $id, ['class' => $classId, 'consent' => 'school_agent'], $class['org_id']);
    return ['ok' => true, 'id' => $id];
}

/** Replace a class's join code (the old one stops working at once). */
function class_new_join_code(array $user, string $classId): ?string
{
    $class = class_for_user($user['id'], $classId);
    if ($class === null) {
        return null;
    }
    $code = class_new_code();
    db_tx(function () use ($class, $code): void {
        db_exec('UPDATE org_join_codes SET expires_at = UTC_TIMESTAMP(3) WHERE class_id = ? AND expires_at > UTC_TIMESTAMP(3)', [$class['id']]);
        db_exec('INSERT INTO org_join_codes (code, org_id, class_id, expires_at) VALUES (?, ?, ?, DATE_ADD(UTC_TIMESTAMP(3), INTERVAL ? DAY))', [$code, $class['org_id'], $class['id'], CLASS_CODE_DAYS]);
    });
    audit('class.code_replaced', 'user', $user['id'], 'class', $class['id'], [], $class['org_id']);
    return $code;
}

/** The active class for a join code, or null. */
function class_by_code(string $input): ?array
{
    $code = class_code_normalise($input);
    return $code === '' ? null : db_one("SELECT c.*, j.code FROM org_join_codes j JOIN cls_classes c ON c.id = j.class_id
                                         WHERE j.code = ? AND j.expires_at > UTC_TIMESTAMP(3) AND c.status = 'active'", [$code]);
}

/** Learners to show on the class sign-in screen (first names and avatars only). */
function class_login_roster(array $class): array
{
    return db_all("SELECT p.id, p.display_name, p.band, p.pseudo_id FROM cls_class_members m JOIN prf_learner_profiles p ON p.id = m.member_id
                   JOIN acc_learner_logins l ON l.learner_id = p.id
                   WHERE m.class_id = ? AND m.member_type = 'learner' AND p.status = 'active' ORDER BY p.display_name", [$class['id']]);
}

/** Class-code sign-in: the learner must be in the class; picture password with lockout. */
function class_attempt_login(array $class, string $learnerId, array $input): array
{
    $profile = db_one("SELECT p.*, l.method, l.secret_hash, l.failed_attempts, l.locked_until
                       FROM cls_class_members m JOIN prf_learner_profiles p ON p.id = m.member_id JOIN acc_learner_logins l ON l.learner_id = p.id
                       WHERE m.class_id = ? AND m.member_type = 'learner' AND p.id = ? AND p.status = 'active'", [$class['id'], $learnerId]);
    if ($profile === null) {
        return ['ok' => false, 'error' => 'invalid'];
    }
    return child_check_secret($profile, $input);
}
