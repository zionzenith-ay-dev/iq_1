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
    return db_all('SELECT i.id, i.role, i.created_at, o.name AS org_name, o.type AS org_type, u.display_name AS inviter
                   FROM org_invitations i JOIN org_organizations o ON o.id = i.org_id LEFT JOIN acc_users u ON u.id = i.invited_by
                   WHERE i.email = ? AND i.accepted_at IS NULL AND i.expires_at > UTC_TIMESTAMP(3) ORDER BY i.created_at', [mb_strtolower((string) $user['email'])]);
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

// --- Seats (step 2.5) -----------------------------------------------------------------------------------------------

/**
 * The school's seat subscriptions: each with its period, seats bought, assigned and free; plus every learner in the
 * school's classes with the seat they hold (if any).
 * @return array{subscriptions:list<array>, learners:list<array>, free:int, assigned:int}
 */
function school_seats(string $orgId): array
{
    $subs = db_all('SELECT s.id, s.status, s.current_period_start, s.current_period_end, s.provider_ref AS invoice_number,
                    (SELECT COUNT(*) FROM org_seat_allocations a WHERE a.subscription_id = s.id) AS seats,
                    (SELECT COUNT(*) FROM org_seat_allocations a WHERE a.subscription_id = s.id AND a.learner_id IS NOT NULL AND a.released_at IS NULL) AS assigned
                    FROM bil_subscriptions s WHERE s.org_id = ? AND EXISTS (SELECT 1 FROM org_seat_allocations a WHERE a.subscription_id = s.id)
                    ORDER BY s.current_period_end DESC', [$orgId]);
    $learners = db_all("SELECT DISTINCT p.id, p.display_name, p.band, c.name AS class_name, a.id AS seat_id, s.current_period_end AS seat_until
                        FROM cls_classes c JOIN cls_class_members m ON m.class_id = c.id AND m.member_type = 'learner'
                        JOIN prf_learner_profiles p ON p.id = m.member_id AND p.status = 'active'
                        LEFT JOIN org_seat_allocations a ON a.learner_id = p.id AND a.org_id = c.org_id AND a.released_at IS NULL
                        LEFT JOIN bil_subscriptions s ON s.id = a.subscription_id AND s.status = 'active' AND s.current_period_end > UTC_TIMESTAMP(3)
                        WHERE c.org_id = ? AND c.status = 'active' ORDER BY c.name, p.display_name", [$orgId]);
    $out = [];   // one row per learner (a learner in two classes appears once), preferring the row with a seat
    foreach ($learners as $l) {
        if (!isset($out[$l['id']]) || ($out[$l['id']]['seat_id'] === null && $l['seat_id'] !== null)) {
            $out[$l['id']] = $l;
        }
    }
    $free = 0;
    $assigned = 0;
    foreach ($subs as $s) {
        if ($s['status'] === 'active' && $s['current_period_end'] > gmdate('Y-m-d H:i:s')) {
            $free += (int) $s['seats'] - (int) $s['assigned'];
            $assigned += (int) $s['assigned'];
        }
    }
    return ['subscriptions' => $subs, 'learners' => array_values($out), 'free' => $free, 'assigned' => $assigned];
}

/** Learner ids in the school's active classes. */
function school_learner_ids(string $orgId): array
{
    return array_column(db_all("SELECT DISTINCT m.member_id FROM cls_classes c JOIN cls_class_members m ON m.class_id = c.id AND m.member_type = 'learner'
                                WHERE c.org_id = ? AND c.status = 'active'", [$orgId]), 'member_id');
}

/**
 * Give free seats to learners in the school (each gets the school plan until the seat's period ends), or release a
 * learner's seat (the plan ends now; the seat is free again). @return array{ok:bool, error?:string, assigned?:int}
 */
function school_seat_assign(array $user, string $orgId, array $learnerIds, bool $release = false): array
{
    if (school_for_admin($user, $orgId) === null) {
        return ['ok' => false, 'error' => t('school.no_org')];
    }
    $inSchool = array_flip(school_learner_ids($orgId));
    $learnerIds = array_values(array_unique(array_filter($learnerIds, fn ($id) => is_string($id) && isset($inSchool[$id]))));
    if ($learnerIds === []) {
        return ['ok' => false, 'error' => t('school.se_err_none')];
    }
    if ($release) {
        $n = 0;
        foreach ($learnerIds as $lid) {
            $seat = db_one('SELECT id FROM org_seat_allocations WHERE org_id = ? AND learner_id = ? AND released_at IS NULL', [$orgId, $lid]);
            if ($seat !== null) {
                db_tx(function () use ($seat, $lid): void {
                    db_exec('UPDATE org_seat_allocations SET learner_id = NULL, assigned_at = NULL WHERE id = ?', [$seat['id']]);
                    db_exec('UPDATE bil_entitlements SET expires_at = UTC_TIMESTAMP() WHERE learner_id = ? AND source = ? AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())', [$lid, 'seat:' . $seat['id']]);
                });
                $n++;
            }
        }
        audit('school.seats_released', 'user', $user['id'], 'org', $orgId, ['count' => $n], $orgId);
        return ['ok' => true, 'assigned' => $n];
    }
    $price = billing_seat_price();
    $features = json_decode((string) ($price['features'] ?? '{}'), true) ?: [];
    $assigned = 0;
    $result = db_tx(function () use ($orgId, $learnerIds, $features, $price, &$assigned): ?string {
        foreach ($learnerIds as $lid) {
            if (db_one('SELECT id FROM org_seat_allocations WHERE org_id = ? AND learner_id = ? AND released_at IS NULL', [$orgId, $lid]) !== null) {
                continue;   // already seated
            }
            $seat = db_one("SELECT a.id, s.current_period_end FROM org_seat_allocations a JOIN bil_subscriptions s ON s.id = a.subscription_id
                            WHERE a.org_id = ? AND a.learner_id IS NULL AND a.released_at IS NULL AND s.status = 'active' AND s.current_period_end > UTC_TIMESTAMP(3)
                            ORDER BY s.current_period_end LIMIT 1 FOR UPDATE", [$orgId]);
            if ($seat === null) {
                return 'full';
            }
            db_exec('UPDATE org_seat_allocations SET learner_id = ?, assigned_at = UTC_TIMESTAMP(3) WHERE id = ?', [$lid, $seat['id']]);
            db_exec("INSERT INTO bil_entitlements (id, org_id, learner_id, feature, limits, source, starts_at, expires_at) VALUES (?, ?, ?, 'plan', ?, ?, UTC_TIMESTAMP(), ?)",
                [uuid7(), $orgId, $lid, json_encode(['product' => 'seat.school', 'name' => $price['name'] ?? 'School', 'tier' => $features['learner_tier'] ?? 'pro',
                    'modules' => $features['modules'] ?? [], 'tutor_subjects' => false]), 'seat:' . $seat['id'], $seat['current_period_end']]);
            $assigned++;
        }
        return null;
    });
    audit('school.seats_assigned', 'user', $user['id'], 'org', $orgId, ['count' => $assigned], $orgId);
    if ($result === 'full') {
        return ['ok' => $assigned > 0, 'error' => t('school.se_err_full', ['n' => $assigned]), 'assigned' => $assigned];
    }
    return ['ok' => true, 'assigned' => $assigned];
}

// --- Reports (step 2.5) ---------------------------------------------------------------------------------------------

/**
 * Reports for the school: by class (learners, active in the last 7 days, assignments set, completion, average best
 * score) and by StudyMate subject (learners practising, average best score, topics mastered).
 * @return array{classes:list<array>, subjects:list<array>}
 */
function school_reports(string $orgId): array
{
    $classes = db_all("SELECT c.id, c.name, c.class_level,
                       (SELECT COUNT(*) FROM cls_class_members m WHERE m.class_id = c.id AND m.member_type = 'learner') AS learners,
                       (SELECT COUNT(DISTINCT tp.learner_id) FROM sm_topic_progress tp JOIN cls_class_members m ON m.member_id = tp.learner_id AND m.class_id = c.id AND m.member_type = 'learner'
                         WHERE tp.updated_at > UTC_TIMESTAMP(3) - INTERVAL 7 DAY) AS active_7d,
                       (SELECT COUNT(*) FROM cls_assignments a WHERE a.class_id = c.id) AS assignments,
                       (SELECT COUNT(*) FROM cls_assignment_results r JOIN cls_assignments a ON a.id = r.assignment_id WHERE a.class_id = c.id AND r.completed_at IS NOT NULL) AS completed,
                       (SELECT ROUND(AVG(r.best_pct)) FROM cls_assignment_results r JOIN cls_assignments a ON a.id = r.assignment_id WHERE a.class_id = c.id AND r.best_pct IS NOT NULL) AS avg_pct
                       FROM cls_classes c WHERE c.org_id = ? AND c.status = 'active' ORDER BY c.class_level, c.name", [$orgId]);
    foreach ($classes as &$c) {
        $possible = (int) $c['learners'] * (int) $c['assignments'];
        $c['completion'] = $possible > 0 ? (int) round(100 * (int) $c['completed'] / $possible) : null;
    }
    unset($c);
    $ids = school_learner_ids($orgId);
    $subjects = [];
    if ($ids !== []) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        // sql: fixed fragment ($in is only "?" placeholders)
        $subjects = db_all("SELECT level_code, subject_code, COUNT(DISTINCT learner_id) AS learners, ROUND(AVG(best_pct)) AS avg_pct, SUM(mastered_at IS NOT NULL) AS mastered
                            FROM sm_topic_progress WHERE learner_id IN ($in) GROUP BY level_code, subject_code ORDER BY learners DESC", $ids);
        foreach ($subjects as &$s) {
            $s['title'] = sm_subject((string) $s['level_code'], (string) $s['subject_code'])['title'] ?? $s['subject_code'];
        }
        unset($s);
    }
    return ['classes' => $classes, 'subjects' => $subjects];
}

/** The class report as CSV. */
function school_reports_csv(array $report): string
{
    $out = fopen('php://temp', 'w+');
    fputcsv($out, ['Class', 'Level', 'Learners', 'Active (7 days)', 'Assignments', 'Completion %', 'Average best %'], ',', '"', '');
    foreach ($report['classes'] as $c) {
        fputcsv($out, [$c['name'], $c['class_level'], $c['learners'], $c['active_7d'], $c['assignments'], $c['completion'] ?? '', $c['avg_pct'] ?? ''], ',', '"', '');
    }
    rewind($out);
    return (string) stream_get_contents($out);
}

// --- Data: exports and the data-processing agreement (step 2.5) -----------------------------------------------------

const SCHOOL_EXPORTS = ['learners', 'classes', 'results'];
const SCHOOL_DPA_VERSION = '2026-11';

/**
 * A data export as CSV rows (header first). Learners: name, class, birth year, sign-in method (never secrets).
 * Classes: name, level, year, teachers, learners. Results: learner, class, assignment, best %, completed.
 * @return list<list<string|int|null>>
 */
function school_export_rows(string $orgId, string $kind): array
{
    return match ($kind) {
        'learners' => array_merge([['Learner', 'Class', 'Birth year', 'Sign-in']], array_map(fn ($r) => [$r['display_name'], $r['class_name'], $r['birth_year'], $r['method']],
            db_all("SELECT p.display_name, c.name AS class_name, p.birth_year, COALESCE(l.method, 'guardian') AS method FROM cls_classes c
                    JOIN cls_class_members m ON m.class_id = c.id AND m.member_type = 'learner' JOIN prf_learner_profiles p ON p.id = m.member_id
                    LEFT JOIN acc_learner_logins l ON l.learner_id = p.id WHERE c.org_id = ? AND c.status = 'active' ORDER BY c.name, p.display_name", [$orgId]))),
        'classes' => array_merge([['Class', 'Level', 'Year', 'Teachers', 'Learners']], array_map(fn ($c) => [$c['name'], $c['class_level'], $c['academic_year'], $c['teachers'], $c['learners']],
            school_classes($orgId))),
        'results' => array_merge([['Learner', 'Class', 'Assignment', 'Best %', 'Completed']], array_map(fn ($r) => [$r['display_name'], $r['class_name'], $r['title'], $r['best_pct'], $r['completed_at']],
            db_all('SELECT p.display_name, c.name AS class_name, a.title, r.best_pct, r.completed_at FROM cls_assignment_results r JOIN cls_assignments a ON a.id = r.assignment_id
                    JOIN cls_classes c ON c.id = a.class_id JOIN prf_learner_profiles p ON p.id = r.learner_id WHERE c.org_id = ? ORDER BY c.name, a.created_at, p.display_name', [$orgId]))),
        default => [],
    };
}

/** Record an export (who, what, how many rows) and return it as CSV text. */
function school_export_csv(array $user, string $orgId, string $kind): ?string
{
    if (school_for_admin($user, $orgId) === null || !in_array($kind, SCHOOL_EXPORTS, true)) {
        return null;
    }
    $rows = school_export_rows($orgId, $kind);
    audit('school.data_exported', 'user', $user['id'], 'org', $orgId, ['kind' => $kind, 'rows' => count($rows) - 1], $orgId);
    $out = fopen('php://temp', 'w+');
    foreach ($rows as $r) {
        fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r), ',', '"', '');
    }
    rewind($out);
    return (string) stream_get_contents($out);
}

/** The school's data-processing agreement status: accepted version, when and by whom (from the org settings). */
function school_dpa_status(string $orgId): array
{
    $settings = json_decode((string) (db_one('SELECT settings FROM org_organizations WHERE id = ?', [$orgId])['settings'] ?? '{}'), true) ?: [];
    $dpa = $settings['dpa'] ?? null;
    return ['accepted' => is_array($dpa) && ($dpa['version'] ?? '') === SCHOOL_DPA_VERSION, 'version' => $dpa['version'] ?? null,
            'at' => $dpa['at'] ?? null, 'by' => $dpa['by_name'] ?? null, 'current' => SCHOOL_DPA_VERSION];
}

/** Accept the current data-processing agreement on the school's behalf (school administrators). */
function school_dpa_accept(array $user, string $orgId, string $signatoryRole): array
{
    $role = trim($signatoryRole);
    if (school_for_admin($user, $orgId) === null) {
        return ['ok' => false, 'error' => t('school.no_org')];
    }
    if (mb_strlen($role) < 3 || mb_strlen($role) > 80) {
        return ['ok' => false, 'error' => t('school.dt_err_role')];
    }
    db_exec("UPDATE org_organizations SET settings = JSON_SET(COALESCE(settings, '{}'), '$.dpa', JSON_OBJECT('version', ?, 'at', ?, 'by', ?, 'by_name', ?, 'role', ?)) WHERE id = ?",
        [SCHOOL_DPA_VERSION, gmdate('Y-m-d H:i:s'), $user['id'], $user['name'], $role, $orgId]);
    audit('school.dpa_accepted', 'user', $user['id'], 'org', $orgId, ['version' => SCHOOL_DPA_VERSION, 'role' => $role], $orgId);
    return ['ok' => true];
}
