<?php
/**
 * IQSkool — school and club administration. Step 1.7: classes across the school, staff (invite teachers by email,
 * accept, remove) and CSV roster import (learners get a picture password each and the school records consent as the
 * parents' agent, the same as adding one learner). Step 2.5 adds seats, school billing and reports (below).
 * Only administrators of the organisation (org_memberships role school_admin) can use these.
 * Spec: docs/a0_dev.md steps 1.7 and 2.5 · docs/roles.md §5 · docs/safeguarding-and-child-safety.md (school consent)
 */
declare(strict_types=1);

const SCHOOL_INVITE_DAYS = 14;
const SCHOOL_INVITE_ROLES = ['teacher', 'school_admin', 'appraiser'];
const SCHOOL_ROSTER_MAX = 500;

/** Schools and clubs this user administers. */
function school_orgs(array $user): array
{
    return array_values(array_filter(org_for_user($user['id'], ['school_admin']), fn ($o) => in_array($o['type'], ['school', 'club'], true)));
}

/** The organisation if this user administers it (the first one when $orgId is empty), else null. */
function school_for_admin(array $user, string $orgId = ''): ?array
{
    $orgs = school_orgs($user);
    foreach ($orgs as $o) {
        if ($orgId === '' || $o['id'] === $orgId) {
            return $o;
        }
    }
    return null;
}

/** Every active class in the school with its teachers, learner count and current join code. */
function school_classes(string $orgId): array
{
    return db_all("SELECT c.id, c.name, c.class_level, c.academic_year, c.created_at,
                          (SELECT COUNT(*) FROM cls_class_members m WHERE m.class_id = c.id AND m.member_type = 'learner') AS learners,
                          (SELECT GROUP_CONCAT(u.display_name ORDER BY u.display_name SEPARATOR ', ') FROM cls_class_members t JOIN acc_users u ON u.id = t.member_id
                            WHERE t.class_id = c.id AND t.member_type = 'teacher') AS teachers,
                          (SELECT j.code FROM org_join_codes j WHERE j.class_id = c.id AND j.expires_at > UTC_TIMESTAMP(3) ORDER BY j.expires_at DESC LIMIT 1) AS code
                   FROM cls_classes c WHERE c.org_id = ? AND c.status = 'active' ORDER BY c.class_level, c.name", [$orgId]);
}

/** Archive a class (learners keep their profiles and progress; the class and its code stop working). */
function school_class_archive(array $user, string $orgId, string $classId): bool
{
    if (school_for_admin($user, $orgId) === null) {
        return false;
    }
    $n = db_exec("UPDATE cls_classes SET status = 'archived' WHERE id = ? AND org_id = ? AND status = 'active'", [$classId, $orgId]);
    if ($n > 0) {
        db_exec('UPDATE org_join_codes SET expires_at = UTC_TIMESTAMP(3) WHERE class_id = ?', [$classId]);
        audit('school.class_archived', 'user', $user['id'], 'class', $classId, [], $orgId);
    }
    return $n > 0;
}

// --- Staff and invitations ------------------------------------------------------------------------------------------

/** Staff of the school (teachers, administrators, appraisers) with the classes they teach. */
function school_staff(string $orgId): array
{
    return db_all("SELECT u.id, u.display_name, u.email, m.role, m.created_at,
                          (SELECT COUNT(*) FROM cls_class_members t JOIN cls_classes c ON c.id = t.class_id
                            WHERE t.member_id = u.id AND t.member_type = 'teacher' AND c.org_id = m.org_id AND c.status = 'active') AS classes
                   FROM org_memberships m JOIN acc_users u ON u.id = m.user_id
                   WHERE m.org_id = ? AND m.status = 'active' AND m.role IN ('teacher', 'school_admin', 'appraiser') ORDER BY u.display_name, m.role", [$orgId]);
}

/** Invitations not yet accepted and not expired. */
function school_invitations(string $orgId): array
{
    return db_all('SELECT id, email, role, created_at, expires_at FROM org_invitations WHERE org_id = ? AND accepted_at IS NULL AND expires_at > UTC_TIMESTAMP(3)
                   ORDER BY created_at DESC', [$orgId]);
}

/**
 * Invite a member of staff by email. They get an email with a sign-in or sign-up link; after signing in with that
 * email they accept on their teacher home. @return array{ok:bool, errors?:array<string,string>}
 */
function school_invite(array $admin, string $orgId, array $input): array
{
    $org = school_for_admin($admin, $orgId);
    if ($org === null) {
        return ['ok' => false, 'errors' => ['email' => t('school.err_not_admin')]];
    }
    $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
    $role = (string) ($input['role'] ?? 'teacher');
    $errors = [];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $errors['email'] = t('common.validation.email');
    }
    if (!in_array($role, SCHOOL_INVITE_ROLES, true)) {
        $errors['role'] = t('common.validation.in');
    }
    $existing = $errors === [] ? auth_find_user_by_email($email) : null;
    if ($existing !== null && db_one("SELECT 1 AS x FROM org_memberships WHERE org_id = ? AND user_id = ? AND role = ? AND status = 'active'", [$orgId, $existing['id'], $role]) !== null) {
        $errors['email'] = t('school.err_already_staff');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $raw = bin2hex(random_bytes(32));
    db_exec('UPDATE org_invitations SET expires_at = UTC_TIMESTAMP(3) WHERE org_id = ? AND email = ? AND role = ? AND accepted_at IS NULL', [$orgId, $email, $role]);
    $id = uuid7();
    db_exec('INSERT INTO org_invitations (id, org_id, email, role, token_hash, invited_by, expires_at) VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(UTC_TIMESTAMP(3), INTERVAL ? DAY))',
        [$id, $orgId, $email, $role, hash('sha256', $raw, true), $admin['id'], SCHOOL_INVITE_DAYS]);
    mail_send_template($email, 'school-invite', ['school' => $org['name'], 'inviter' => $admin['display_name'] ?? $admin['name'] ?? $org['name'], 'role' => t('school.role_' . $role),
        'url' => url($existing ? '/login' : '/register?role=teacher'), 'days' => SCHOOL_INVITE_DAYS]);
    audit('school.staff_invited', 'user', $admin['id'], 'invitation', $id, ['role' => $role], $orgId);
    return ['ok' => true];
}

/** Withdraw an invitation that hasn't been accepted. */
function school_invite_cancel(array $admin, string $orgId, string $inviteId): bool
{
    if (school_for_admin($admin, $orgId) === null) {
        return false;
    }
    return db_exec('UPDATE org_invitations SET expires_at = UTC_TIMESTAMP(3) WHERE id = ? AND org_id = ? AND accepted_at IS NULL', [$inviteId, $orgId]) > 0;
}

/** Open invitations for the signed-in user's own (verified) email. */
function school_invitations_for(array $user): array
{
    if (empty($user['email'])) {
        return [];
    }
    return db_all("SELECT i.id, i.role, i.created_at, o.name AS org_name, o.type AS org_type, u.display_name AS inviter
                   FROM org_invitations i JOIN org_organizations o ON o.id = i.org_id LEFT JOIN acc_users u ON u.id = i.invited_by
                   WHERE i.email = ? AND i.accepted_at IS NULL AND i.expires_at > UTC_TIMESTAMP(3) ORDER BY i.created_at", [mb_strtolower((string) $user['email'])]);
}

/** Accept (join the school in the invited role) or decline an invitation sent to the user's email. */
function school_invite_answer(array $user, string $inviteId, bool $accept): bool
{
    $inv = db_one('SELECT * FROM org_invitations WHERE id = ? AND email = ? AND accepted_at IS NULL AND expires_at > UTC_TIMESTAMP(3)',
        [$inviteId, mb_strtolower((string) ($user['email'] ?? ''))]);
    if ($inv === null) {
        return false;
    }
    db_tx(function () use ($user, $inv, $accept): void {
        if ($accept) {
            db_exec("INSERT INTO org_memberships (org_id, user_id, role) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE status = 'active'", [$inv['org_id'], $user['id'], $inv['role']]);
            db_exec('UPDATE org_invitations SET accepted_at = UTC_TIMESTAMP(3) WHERE id = ?', [$inv['id']]);
        } else {
            db_exec('UPDATE org_invitations SET expires_at = UTC_TIMESTAMP(3) WHERE id = ?', [$inv['id']]);
        }
    });
    audit($accept ? 'school.invite_accepted' : 'school.invite_declined', 'user', $user['id'], 'invitation', (string) $inv['id'], ['role' => $inv['role']], (string) $inv['org_id']);
    if ($accept) {
        $_SESSION['org_ids'] = array_values(array_unique(array_merge((array) ($_SESSION['org_ids'] ?? []), [$inv['org_id']])));
    }
    return true;
}

/** Remove a staff role (never the last administrator, never yourself as administrator). */
function school_staff_remove(array $admin, string $orgId, string $userId, string $role): bool
{
    if (school_for_admin($admin, $orgId) === null || !in_array($role, SCHOOL_INVITE_ROLES, true)) {
        return false;
    }
    if ($role === 'school_admin') {
        $admins = (int) (db_one("SELECT COUNT(*) AS n FROM org_memberships WHERE org_id = ? AND role = 'school_admin' AND status = 'active'", [$orgId])['n'] ?? 0);
        if ($admins <= 1 || $userId === $admin['id']) {
            return false;
        }
    }
    $n = db_exec("UPDATE org_memberships SET status = 'removed' WHERE org_id = ? AND user_id = ? AND role = ? AND status = 'active'", [$orgId, $userId, $role]);
    if ($n > 0) {
        audit('school.staff_removed', 'user', $admin['id'], 'user', $userId, ['role' => $role], $orgId);
    }
    return $n > 0;
}

// --- Roster import --------------------------------------------------------------------------------------------------

/**
 * Read a CSV roster: header row with first_name, birth_year, birth_month, class (any order, case-insensitive; "name"
 * also accepted). @return array{rows:list<array{line:int, name:string, birth_year:int, birth_month:int, class:string}>, errors:list<string>}
 */
function school_roster_parse(string $csv): array
{
    $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? '';
    $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];
    $rows = [];
    $errors = [];
    if ($lines === [] || $lines[0] === '') {
        return ['rows' => [], 'errors' => [t('school.ri_empty')]];
    }
    $head = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($lines[0], ',', '"', ''));
    $col = ['name' => array_search('first_name', $head, true) !== false ? array_search('first_name', $head, true) : array_search('name', $head, true),
            'birth_year' => array_search('birth_year', $head, true), 'birth_month' => array_search('birth_month', $head, true), 'class' => array_search('class', $head, true)];
    foreach ($col as $k => $i) {
        if ($i === false) {
            $errors[] = t('school.ri_missing_column', ['column' => $k === 'name' ? 'first_name' : $k]);
        }
    }
    if ($errors !== []) {
        return ['rows' => [], 'errors' => $errors];
    }
    foreach (array_slice($lines, 1) as $n => $line) {
        if (trim($line) === '') {
            continue;
        }
        if (count($rows) >= SCHOOL_ROSTER_MAX) {
            $errors[] = t('school.ri_too_many', ['n' => SCHOOL_ROSTER_MAX]);
            break;
        }
        $f = str_getcsv($line, ',', '"', '');
        $rows[] = ['line' => $n + 2, 'name' => trim((string) ($f[$col['name']] ?? '')), 'birth_year' => (int) ($f[$col['birth_year']] ?? 0),
                   'birth_month' => (int) ($f[$col['birth_month']] ?? 0), 'class' => trim((string) ($f[$col['class']] ?? ''))];
    }
    return ['rows' => $rows, 'errors' => $errors];
}

/** Four different pictures for a new picture password (from child_pictures()). */
function school_random_pictures(): array
{
    $codes = array_keys(child_pictures());
    $out = [];
    while (count($out) < (int) config('auth.child.picture_length')) {
        $c = $codes[random_int(0, count($codes) - 1)];
        if (!in_array($c, $out, true)) {
            $out[] = $c;
        }
    }
    return $out;
}

/**
 * Import parsed rows into the school's classes (a class that doesn't exist yet is created). Each learner gets a picture
 * password to hand out on the printed sheet. Rows that fail (bad age, duplicate name in the class…) are listed and
 * skipped; the rest are added. @return array{added:list<array{name:string, class:string, pictures:list<string>}>, failed:list<string>}
 */
function school_roster_import(array $admin, string $orgId, array $rows): array
{
    $added = [];
    $failed = [];
    if (school_for_admin($admin, $orgId) === null) {
        return ['added' => [], 'failed' => [t('school.err_not_admin')]];
    }
    $classes = array_column(school_classes($orgId), 'id', 'name');
    foreach ($rows as $r) {
        if ($r['class'] === '') {
            $failed[] = t('school.ri_row', ['line' => $r['line'], 'error' => t('school.ri_no_class')]);
            continue;
        }
        if (!isset($classes[$r['class']])) {
            $c = class_create($admin, ['org_id' => $orgId, 'name' => $r['class']]);
            if (!$c['ok']) {
                $failed[] = t('school.ri_row', ['line' => $r['line'], 'error' => implode(' ', $c['errors'])]);
                continue;
            }
            $classes[$r['class']] = $c['id'];
        }
        $pics = school_random_pictures();
        $input = ['name' => $r['name'], 'birth_year' => $r['birth_year'], 'birth_month' => $r['birth_month']];
        foreach ($pics as $i => $p) {
            $input['pic' . ($i + 1)] = $p;
        }
        $res = class_add_learner($admin, $classes[$r['class']], $input);
        if ($res['ok']) {
            $added[] = ['name' => $r['name'], 'class' => $r['class'], 'pictures' => $pics];
        } else {
            $failed[] = t('school.ri_row', ['line' => $r['line'], 'error' => implode(' ', array_unique($res['errors']))]);
        }
    }
    audit('school.roster_imported', 'user', $admin['id'], 'org', $orgId, ['added' => count($added), 'failed' => count($failed)], $orgId);
    return ['added' => $added, 'failed' => $failed];
}
