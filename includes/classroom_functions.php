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
    db_tx(function () use ($id, $class, $name, $year, $month, $age, $secret, $user, $classId): void {
        db_exec('INSERT INTO prf_learner_profiles (id, org_id, user_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES (?, ?, NULL, ?, ?, ?, ?, ?)',
            [$id, $class['org_id'], uuid7(), $name, $year, $month, auth_band($age)]);
        db_exec("INSERT INTO acc_learner_logins (learner_id, org_id, method, secret_hash) VALUES (?, ?, 'picture', ?)", [$id, $class['org_id'], password_hash($secret, PASSWORD_ARGON2ID)]);
        db_exec("INSERT INTO cls_class_members (class_id, member_type, member_id, guardian_approved) VALUES (?, 'learner', ?, 0)", [$classId, $id]);
        consent_grant($id, $class['org_id'], $user['id'], 'school_agent');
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

/* ------------------------------------------------------------------------------------------------------------------
 * Assignments (step 1.7): a teacher sets a StudyMate topic or a TechKids module for a class; each learner's best result
 * is recorded when they practise it, and it is complete when they pass it (StudyMate: mastery at 80%; TechKids: the module quiz). Learners see open work on /learn/assignments.
 * ---------------------------------------------------------------------------------------------------------------- */

/** Work a teacher can set: ['studymate' => [ref => label], 'techkids' => [ref => label]] (only content with lessons). */
function class_assignable(): array
{
    $out = ['studymate' => [], 'techkids' => []];
    $levels = array_column(curriculum_levels(), 'name', 'code');
    foreach (sm_live_subjects() as $level => $subjects) {
        foreach ($subjects as $code => $title) {
            foreach (sm_subject($level, $code)['topics'] as $t) {
                if (sm_topic_has_content($t)) {
                    $out['studymate']["$level/$code/{$t['code']}"] = ($levels[$level] ?? $level) . " · $title · {$t['title']}";
                }
            }
        }
    }
    foreach (glob(IQS_ROOT . '/content/techkids/*/course.json') ?: [] as $f) {
        $c = techkids_content(basename(dirname($f)));
        if (($c['status'] ?? '') !== 'full') {
            continue;
        }
        foreach ($c['modules'] as $i => $m) {
            $out['techkids'][$c['slug'] . '#' . $i] = $c['title'] . ' · ' . t('classroom.module_n', ['n' => $i + 1]) . ': ' . $m['title'];
        }
    }
    return $out;
}

/** Where a learner opens an assignment. */
function class_assignment_url(string $module, string $ref): string
{
    if ($module === 'techkids') {
        [$slug, $i] = array_pad(explode('#', $ref, 2), 2, '0');
        return '/learn/techkids/course?slug=' . rawurlencode($slug) . '&m=' . (int) $i;
    }
    [$level, $subject, $topic] = array_pad(explode('/', $ref, 3), 3, '');
    return sm_url('practice', $level, $subject, $topic);
}

/** @return array{ok:bool, errors?:array, id?:string} */
function class_assignment_create(array $user, array $input): array
{
    $class = class_for_user($user['id'], (string) ($input['class_id'] ?? ''));
    [$module, $ref] = array_pad(explode(':', (string) ($input['work'] ?? ''), 2), 2, '');
    $work = class_assignable();
    $errors = [];
    if ($class === null) {
        $errors['class_id'] = t('classroom.err_class');
    }
    if (!isset($work[$module][$ref])) {
        $errors['work'] = t('classroom.err_work');
    }
    $due = trim((string) ($input['due_on'] ?? ''));
    if ($due !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due) || $due < gmdate('Y-m-d'))) {
        $errors['due_on'] = t('classroom.err_due');
    }
    $note = trim((string) ($input['note'] ?? ''));
    if (mb_strlen($note) > 500) {
        $errors['note'] = t('classroom.err_note');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    $title = mb_substr($work[$module][$ref], 0, 160);
    db_exec('INSERT INTO cls_assignments (id, org_id, class_id, module, ref, title, note, due_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $class['org_id'], $class['id'], $module, $ref, $title, $note ?: null, $due === '' ? null : "$due 23:59:59", $user['id']]);
    audit('class.assignment_created', 'user', $user['id'], 'assignment', $id, ['class' => $class['id'], 'ref' => "$module:$ref"], $class['org_id']);
    emit_event('assignment.created', 'assignment', $id, ['class_id' => $class['id']], $class['org_id']);
    foreach (db_all("SELECT member_id FROM cls_class_members WHERE class_id = ? AND member_type = 'learner'", [$class['id']]) as $m) {
        notify_in_app('learner', (string) $m['member_id'], 'assignments', t('account.n_assignment', ['title' => $title]), $due === '' ? '' : t('account.n_due', ['date' => format_date($due)]), '/learn/assignments', "assignment:$id");
    }
    // Parents who linked their child to this class and want assignment emails
    foreach (db_all("SELECT u.id, u.email, u.display_name, p.id AS learner_id, p.display_name AS child FROM cls_class_members m
                     JOIN prf_guardian_links g ON g.learner_id = m.member_id JOIN acc_users u ON u.id = g.guardian_user_id AND u.status = 'active'
                     JOIN prf_learner_profiles p ON p.id = m.member_id
                     WHERE m.class_id = ? AND m.member_type = 'learner' AND m.guardian_approved = 1", [$class['id']]) as $g) {
        if ($g['email'] && account_wants((string) $g['id'], 'assignments', 'email')) {
            mail_send_template((string) $g['email'], 'assignment-new', ['name' => $g['display_name'], 'child' => $g['child'], 'title' => $title, 'class' => $class['name'],
                'due' => $due === '' ? '' : format_date($due), 'url' => url('/parent/child?id=' . $g['learner_id'])]);
        }
    }
    return ['ok' => true, 'id' => $id];
}

/** A class's assignments with how many learners have completed each. */
function class_assignments(string $classId): array
{
    return db_all("SELECT a.*, (SELECT COUNT(*) FROM cls_assignment_results r WHERE r.assignment_id = a.id AND r.completed_at IS NOT NULL) AS done,
                          (SELECT COUNT(*) FROM cls_class_members m WHERE m.class_id = a.class_id AND m.member_type = 'learner') AS learners
                   FROM cls_assignments a WHERE a.class_id = ? ORDER BY a.status, a.due_at IS NULL, a.due_at, a.created_at DESC", [$classId]);
}

/** Each learner in the class with their result on one assignment. */
function class_assignment_results(string $assignmentId): array
{
    return db_all("SELECT p.id, p.display_name, r.attempts, r.best_pct, r.completed_at
                   FROM cls_assignments a JOIN cls_class_members m ON m.class_id = a.class_id AND m.member_type = 'learner'
                   JOIN prf_learner_profiles p ON p.id = m.member_id LEFT JOIN cls_assignment_results r ON r.assignment_id = a.id AND r.learner_id = p.id
                   WHERE a.id = ? ORDER BY p.display_name", [$assignmentId]);
}

/** Open and recent assignments for a learner (every class they belong to), with their own result. */
function learner_assignments(array $profile): array
{
    $rows = db_all("SELECT a.*, c.name AS class_name, r.best_pct, r.completed_at, r.attempts
                    FROM cls_class_members m JOIN cls_assignments a ON a.class_id = m.class_id JOIN cls_classes c ON c.id = a.class_id
                    LEFT JOIN cls_assignment_results r ON r.assignment_id = a.id AND r.learner_id = m.member_id
                    WHERE m.member_type = 'learner' AND m.member_id = ? AND a.status = 'open'
                    ORDER BY r.completed_at IS NOT NULL, a.due_at IS NULL, a.due_at, a.created_at DESC", [$profile['id']]);
    foreach ($rows as &$r) {
        $r['url'] = class_assignment_url($r['module'], $r['ref']);
        $r['overdue'] = $r['completed_at'] === null && $r['due_at'] !== null && $r['due_at'] < gmdate('Y-m-d H:i:s');
    }
    return $rows;
}

/** Record a learner's score on any open assignments for this work (called after practice or a module quiz). */
function class_assignment_record(array $profile, string $module, string $ref, int $pct, bool $passed): void
{
    $open = db_all("SELECT a.id FROM cls_assignments a JOIN cls_class_members m ON m.class_id = a.class_id AND m.member_type = 'learner' AND m.member_id = ?
                    WHERE a.module = ? AND a.ref = ? AND a.status = 'open'", [$profile['id'], $module, $ref]);
    foreach ($open as $a) {
        $before = db_one('SELECT completed_at FROM cls_assignment_results WHERE assignment_id = ? AND learner_id = ?', [$a['id'], $profile['id']]);
        db_exec('INSERT INTO cls_assignment_results (assignment_id, learner_id, org_id, attempts, best_pct, completed_at) VALUES (?, ?, ?, 1, ?, ' . ($passed ? 'CURRENT_TIMESTAMP(3)' : 'NULL') . ')
                 ON DUPLICATE KEY UPDATE attempts = attempts + 1, best_pct = GREATEST(COALESCE(best_pct, 0), VALUES(best_pct)), completed_at = COALESCE(completed_at, VALUES(completed_at))',
            [$a['id'], $profile['id'], $profile['org_id'], $pct]);
        if ($passed && ($before === null || $before['completed_at'] === null)) {
            learning_event($profile, $module, 'completed', 'assignment', $a['id'], true, (float) $pct, 0, ['assignment' => true]);   // logged under its own module (an_learning_events.module CHECK)
        }
    }
}

/* ------------------------------------------------------------------------------------------------------------------
 * IQSkool Academy: default classes for self-paced learners. A learner who is not taught by a school class or an
 * eTutor educator is in the Academy class for their plan tier and StudyMate level; the IQSkool lead tutor (config
 * app.lead_tutor_email) teaches every Academy class, so these learners get assignments and a named tutor too. A learner
 * who joins a school class or an eTutor educator leaves the Academy; one who leaves them comes back. Classes are
 * reference data (database/seeds/reference/academy_classes.sql). Spec: docs/roles.md §Default classes
 * ---------------------------------------------------------------------------------------------------------------- */

const CLASS_ACADEMY_ORG = '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131';
const CLASS_ACADEMY = [
    'free' => ['elementary' => '7eaeb6c9-a202-5009-ad22-1d134235de56', 'middle-school' => '6f250d8b-7a1b-56a1-9c59-61cf3830e340', 'high-school' => 'f6236dd3-94d5-5a4a-a11a-74a3f907db68'],
    'pro' => ['elementary' => 'fac99d9e-f48c-5b78-a12d-91bf3129d7e4', 'middle-school' => '693ecd57-ee32-50ac-bbf7-8da161a44984', 'high-school' => '44e2fec1-eac6-59e4-8427-098217cf4e7f'],
    'elite' => ['elementary' => '86cdc2ae-21c1-54a3-8dd1-46a29b8f8ad7', 'middle-school' => '7fad3010-aa16-5de4-94ef-d32fc08d78b4', 'high-school' => '68462954-717c-5e36-888a-aa26d153ca67'],
    'genius' => ['elementary' => '6f764275-1353-50c1-9bce-a1bff35800e4', 'middle-school' => '01e467a8-2f64-52ad-a058-71182da12fa7', 'high-school' => '4554a941-a9c2-5b33-9b18-dfb82b5ce05d'],
];

/** The Academy class for a plan tier and StudyMate level. */
function class_default_id(string $tier, string $level): ?string
{
    return CLASS_ACADEMY[$tier][$level] ?? null;
}

/** The lead tutor's account, or null when none is set up (outside production the demo lead tutor stands in). */
function class_lead_tutor(): ?array
{
    $u = auth_find_user_by_email((string) config('app.lead_tutor_email'));
    if ($u === null && config('app.env') !== 'production') {
        $u = auth_find_user_by_email('leadtutor@demo.iqskool.com');
    }
    return $u !== null && $u['status'] === 'active' ? $u : null;
}

/** Make the lead tutor the teacher of every Academy class (safe to repeat). */
function class_lead_tutor_sync(): void
{
    static $done = false;
    $lead = $done ? null : class_lead_tutor();
    $done = true;
    if ($lead === null) {
        return;
    }
    foreach (CLASS_ACADEMY as $levels) {
        foreach ($levels as $classId) {
            db_exec("INSERT IGNORE INTO cls_class_members (class_id, member_type, member_id) SELECT id, 'teacher', ? FROM cls_classes WHERE id = ?", [$lead['id'], $classId]);
        }
    }
}

/** Is the learner taught by a person: a school or club class, or an eTutor educator? */
function class_has_own_teacher(string $learnerId): bool
{
    return db_one("SELECT 1 AS x FROM cls_class_members m JOIN cls_classes c ON c.id = m.class_id
                   WHERE m.member_type = 'learner' AND m.member_id = ? AND c.status = 'active' AND c.org_id <> ?
                   UNION SELECT 1 FROM en_etutor_students WHERE learner_id = ? AND status = 'active' LIMIT 1", [$learnerId, CLASS_ACADEMY_ORG, $learnerId]) !== null;
}

/**
 * Put a learner in the right Academy class for their plan tier and level, or take them out when a school class or an
 * eTutor educator teaches them. Called when a plan is paid, a learner joins or leaves an educator, and on the learner's
 * home page (so a plan that ends moves them to the Free class). Returns the Academy class id, or null.
 */
function class_default_sync(string $learnerId): ?string
{
    $p = db_one('SELECT id, band, studymate_level, status FROM prf_learner_profiles WHERE id = ?', [$learnerId]);
    if ($p === null || $p['status'] !== 'active') {
        return null;
    }
    $want = class_has_own_teacher($learnerId) ? null : class_default_id(learner_plan($learnerId)['tier'], sm_learner_level($p));
    $have = array_column(db_all("SELECT m.class_id FROM cls_class_members m JOIN cls_classes c ON c.id = m.class_id
                                 WHERE m.member_type = 'learner' AND m.member_id = ? AND c.org_id = ?", [$learnerId, CLASS_ACADEMY_ORG]), 'class_id');
    if ($have === [$want] || ($want === null && $have === [])) {
        return $want;
    }
    // No transaction of its own: this runs inside payment fulfilment, and a half-done move is put right on the next sync.
    foreach (array_diff($have, [$want]) as $old) {
        db_exec("DELETE FROM cls_class_members WHERE class_id = ? AND member_type = 'learner' AND member_id = ?", [$old, $learnerId]);
    }
    if ($want !== null && !in_array($want, $have, true)) {
        db_exec("INSERT IGNORE INTO cls_class_members (class_id, member_type, member_id, guardian_approved) SELECT id, 'learner', ?, 1 FROM cls_classes WHERE id = ?", [$learnerId, $want]);
    }
    class_lead_tutor_sync();
    return $want;
}

/** Nightly: bring every active learner's Academy class up to date (plans that ended, new sign-ups). Returns how many changed. */
function class_default_sync_all(): int
{
    $changed = 0;
    $after = '00000000-0000-0000-0000-000000000000';   // UUID columns can't be compared with ''
    do {
        $rows = db_all("SELECT p.id, (SELECT m.class_id FROM cls_class_members m JOIN cls_classes c ON c.id = m.class_id
                                       WHERE m.member_type = 'learner' AND m.member_id = p.id AND c.org_id = ? LIMIT 1) AS cls
                        FROM prf_learner_profiles p WHERE p.status = 'active' AND p.id > ? ORDER BY p.id LIMIT 500", [CLASS_ACADEMY_ORG, $after]);
        foreach ($rows as $r) {
            $changed += class_default_sync($r['id']) !== $r['cls'] ? 1 : 0;
            $after = $r['id'];
        }
    } while (count($rows) === 500);
    return $changed;
}

/** The learner's Academy class with its lead tutor's name, or null. */
function class_default_for(string $learnerId): ?array
{
    return db_one("SELECT c.id, c.name, (SELECT u.display_name FROM cls_class_members t JOIN acc_users u ON u.id = t.member_id
                                         WHERE t.class_id = c.id AND t.member_type = 'teacher' LIMIT 1) AS tutor_name
                   FROM cls_class_members m JOIN cls_classes c ON c.id = m.class_id
                   WHERE m.member_type = 'learner' AND m.member_id = ? AND c.org_id = ? LIMIT 1", [$learnerId, CLASS_ACADEMY_ORG]);
}
