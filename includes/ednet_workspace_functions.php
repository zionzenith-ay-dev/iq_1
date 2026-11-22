<?php
/**
 * IQSkool — EdNet teacher workspace (step 2.4): resource detail and contributions, collections, the planner, the
 * gradebook, report-card comments (drafted from each learner's progress, approved by the teacher), the worksheet and
 * quiz builder (questions drawn from reviewed StudyMate practice — no third-party AI), the growth page (CPD hours,
 * certificates, time saved, goals) and CPD practicums. Everything is scoped to the signed-in educator's own classes,
 * plans and collections. Resource keys: "worksheet:<level>/<subject>/<topic>", "plan:<lesson plan id>", "res:<id>".
 * Spec: docs/a0_dev.md step 2.4 · docs/roles.md (teacher)
 */
declare(strict_types=1);

const WS_CONTRIB_KINDS = ['worksheet', 'lesson_note', 'scheme_of_work', 'rubric', 'question_set'];
const WS_COLLECTION_MAX = 50;
const WS_PERIODS = 10;
/** Minutes saved per use, by tool (shown on the growth page; conservative estimates). */
const WS_TIME_SAVED = ['worksheet_builder' => 20, 'report_comments' => 6, 'lesson_plan_from_topic' => 25];

function ws_log_time(string $userId, string $tool, int $times = 1): void
{
    $min = (WS_TIME_SAVED[$tool] ?? 0) * max(1, $times);
    if ($min > 0) {
        db_exec('INSERT INTO en_time_saved_log (id, educator_id, tool, minutes_saved, occurred_on) VALUES (?, ?, ?, ?, UTC_DATE())', [uuid7(), $userId, $tool, $min]);
    }
}

// --- Resources ------------------------------------------------------------------------------------------------------

/**
 * One resource by key, for the detail page: kind, title, summary, level, subject, author, and what to show
 * (worksheet → questions; plan → lesson plan; res → body text). Null if missing or not visible to this user.
 */
function ws_resource(array $user, string $key): ?array
{
    [$type, $ref] = array_pad(explode(':', $key, 2), 2, '');
    if ($type === 'worksheet') {
        $w = en_worksheet($ref);
        return $w === null ? null : ['key' => $key, 'type' => 'worksheet', 'title' => t('teach.res_worksheet_title', ['topic' => $w['topic']['title']]),
            'summary' => (string) ($w['topic']['summary'] ?? ''), 'class_level' => $w['level'], 'subject' => $w['subject']['title'], 'author' => 'IQSkool',
            'worksheet' => $w, 'ref' => $ref];
    }
    if ($type === 'plan' && preg_match('/^[0-9a-f-]{36}$/', $ref)) {
        $plan = en_lesson_plan_view($user['id'], $ref);
        return $plan === null ? null : ['key' => $key, 'type' => 'plan', 'title' => $plan['topic'], 'summary' => '', 'class_level' => $plan['class_level'],
            'subject' => $plan['subject'], 'author' => $plan['author'] ?? '', 'plan' => $plan, 'ref' => $ref];
    }
    if ($type === 'res' && preg_match('/^[0-9a-f-]{36}$/', $ref)) {
        $r = db_one("SELECT r.*, u.display_name AS author FROM en_resources r LEFT JOIN acc_users u ON u.id = r.owner_id
                     WHERE r.id = ? AND (r.status = 'published' OR r.owner_id = ?)", [$ref, $user['id']]);
        return $r === null ? null : ['key' => $key, 'type' => 'res', 'title' => $r['title'], 'summary' => (string) $r['summary'], 'class_level' => $r['class_level'],
            'subject' => $r['subject'], 'author' => $r['author'] ?? 'IQSkool', 'kind' => $r['kind'], 'body' => (string) $r['body'], 'status' => $r['status'], 'ref' => $ref];
    }
    return null;
}

/** Published resources contributed by teachers (for the library), newest first. */
function ws_contributions(array $filters = []): array
{
    $level = (string) ($filters['level'] ?? '');
    return db_all("SELECT r.id, r.kind, r.title, COALESCE(r.summary, '') AS summary, r.class_level, r.subject, u.display_name AS author
                   FROM en_resources r LEFT JOIN acc_users u ON u.id = r.owner_id
                   WHERE r.status = 'published' AND r.owner_type = 'educator' AND r.kind <> 'lesson_plan' AND (? = '' OR r.class_level = ?)
                   ORDER BY r.updated_at DESC LIMIT 100", [$level, $level]);
}

/** The teacher's own contributions, any status. */
function ws_my_contributions(string $userId): array
{
    return db_all("SELECT id, kind, title, status, updated_at FROM en_resources WHERE owner_type = 'educator' AND owner_id = ? AND kind <> 'lesson_plan' ORDER BY updated_at DESC", [$userId]);
}

/**
 * Contribute a resource (it waits for EdNet review before others see it). Licence CC BY 4.0, stated on the form.
 * @return array{ok:bool, errors?:array<string,string>, id?:string}
 */
function ws_contribute(array $user, array $input): array
{
    $kind = (string) ($input['kind'] ?? '');
    $title = trim((string) ($input['title'] ?? ''));
    $summary = trim((string) ($input['summary'] ?? ''));
    $body = trim((string) ($input['body'] ?? ''));
    $level = (string) ($input['class_level'] ?? '');
    $errors = [];
    if (!in_array($kind, WS_CONTRIB_KINDS, true)) {
        $errors['kind'] = t('common.validation.in');
    }
    if (mb_strlen($title) < 5 || mb_strlen($title) > 200) {
        $errors['title'] = t('teach.rc_err_title');
    }
    if (mb_strlen($body) < 100 || mb_strlen($body) > 50000) {
        $errors['body'] = t('teach.rc_err_body');
    }
    if ($level !== '' && !in_array($level, ['elementary', 'middle-school', 'high-school', 'a-level'], true)) {
        $errors['class_level'] = t('common.validation.in');
    }
    if (empty($input['licence'])) {
        $errors['licence'] = t('teach.rc_err_licence');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    db_exec("INSERT INTO en_resources (id, owner_type, owner_id, kind, title, summary, body, ref, class_level, subject, licence, status)
             VALUES (?, 'educator', ?, ?, ?, ?, ?, ?, ?, ?, 'cc-by-4.0', 'in_review')",
        [$id, $user['id'], $kind, $title, mb_substr($summary, 0, 500) ?: null, $body, $id, $level ?: null, mb_substr(trim((string) ($input['subject'] ?? '')), 0, 40) ?: null]);
    audit('ednet.resource_contributed', 'user', $user['id'], 'resource', $id, ['kind' => $kind]);
    return ['ok' => true, 'id' => $id];
}

// --- Collections ----------------------------------------------------------------------------------------------------

function ws_collections(string $userId): array
{
    $rows = db_all('SELECT id, name, items, updated_at FROM en_collections WHERE owner_id = ? ORDER BY updated_at DESC', [$userId]);
    foreach ($rows as &$r) {
        $r['items'] = json_decode((string) $r['items'], true) ?: [];
    }
    unset($r);
    return $rows;
}

/**
 * Create, rename or delete a collection, or add/remove a resource key. Only the owner's collections.
 * $input: action (create|add|remove|delete), id, name, key. @return array{ok:bool, error?:string, id?:string}
 */
function ws_collection_save(array $user, array $input): array
{
    $action = (string) ($input['action'] ?? '');
    $key = (string) ($input['key'] ?? '');
    if ($action === 'create') {
        $name = trim((string) ($input['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            return ['ok' => false, 'error' => t('teach.col_err_name')];
        }
        $items = $key !== '' && ws_resource($user, $key) !== null ? [$key] : [];
        $id = uuid7();
        db_exec('INSERT INTO en_collections (id, owner_id, name, items) VALUES (?, ?, ?, ?)', [$id, $user['id'], $name, json_encode($items)]);
        return ['ok' => true, 'id' => $id];
    }
    $col = db_one('SELECT id, items FROM en_collections WHERE id = ? AND owner_id = ?', [(string) ($input['id'] ?? ''), $user['id']]);
    if ($col === null) {
        return ['ok' => false, 'error' => t('teach.col_err_missing')];
    }
    if ($action === 'delete') {
        db_exec('DELETE FROM en_collections WHERE id = ?', [$col['id']]);
        return ['ok' => true, 'id' => $col['id']];
    }
    $items = json_decode((string) $col['items'], true) ?: [];
    if ($action === 'add') {
        if (ws_resource($user, $key) === null) {
            return ['ok' => false, 'error' => t('teach.col_err_missing')];
        }
        if (count($items) >= WS_COLLECTION_MAX) {
            return ['ok' => false, 'error' => t('teach.col_err_full', ['n' => WS_COLLECTION_MAX])];
        }
        $items = array_values(array_unique([...$items, $key]));
    } elseif ($action === 'remove') {
        $items = array_values(array_diff($items, [$key]));
    } else {
        return ['ok' => false, 'error' => t('common.validation.in')];
    }
    db_exec('UPDATE en_collections SET items = ? WHERE id = ?', [json_encode($items), $col['id']]);
    return ['ok' => true, 'id' => $col['id']];
}

// --- Planner --------------------------------------------------------------------------------------------------------

/** Monday (Y-m-d) of the week containing $date (default today, Lagos). */
function ws_monday(?string $date = null): string
{
    $d = $date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? new DateTimeImmutable($date) : new DateTimeImmutable('now', new DateTimeZone('Africa/Lagos'));
    return $d->modify('monday this week')->format('Y-m-d');
}

/** The teacher's planner for Monday..Friday of a week: [date => [period => entry]]. */
function ws_week(string $userId, string $monday): array
{
    $days = [];
    for ($i = 0; $i < 5; $i++) {
        $days[(new DateTimeImmutable($monday))->modify("+$i day")->format('Y-m-d')] = [];
    }
    $rows = db_all('SELECT e.*, c.name AS class_name, p.topic AS plan_topic FROM en_planner_entries e LEFT JOIN cls_classes c ON c.id = e.class_id
                    LEFT JOIN en_lesson_plans p ON p.id = e.lesson_plan_id WHERE e.educator_id = ? AND e.lesson_date BETWEEN ? AND ? ORDER BY e.lesson_date, e.period',
        [$userId, $monday, array_key_last($days)]);
    foreach ($rows as $r) {
        $days[$r['lesson_date']][(int) $r['period']] = $r;
    }
    return $days;
}

/** Add, change or remove a planner slot. @return array{ok:bool, errors?:array<string,string>} */
function ws_planner_save(array $user, array $input): array
{
    $date = (string) ($input['lesson_date'] ?? '');
    $period = (int) ($input['period'] ?? 0);
    $errors = [];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
        $errors['lesson_date'] = t('teach.pl_err_date');
    }
    if ($period < 1 || $period > WS_PERIODS) {
        $errors['period'] = t('common.validation.in');
    }
    if (($input['action'] ?? '') === 'delete' && $errors === []) {
        db_exec('DELETE FROM en_planner_entries WHERE educator_id = ? AND lesson_date = ? AND period = ?', [$user['id'], $date, $period]);
        return ['ok' => true];
    }
    $subject = trim((string) ($input['subject'] ?? ''));
    if (mb_strlen($subject) < 2 || mb_strlen($subject) > 60) {
        $errors['subject'] = t('teach.pl_err_subject');
    }
    $classId = (string) ($input['class_id'] ?? '');
    if ($classId !== '' && class_for_user($user['id'], $classId) === null) {
        $errors['class_id'] = t('classroom.err_class');
    }
    $planId = (string) ($input['lesson_plan_id'] ?? '');
    if ($planId !== '' && en_lesson_plan($user['id'], $planId) === null) {
        $errors['lesson_plan_id'] = t('teach.lp_missing');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    db_exec('INSERT INTO en_planner_entries (id, educator_id, lesson_date, period, class_id, subject, lesson_plan_id, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE class_id = VALUES(class_id), subject = VALUES(subject), lesson_plan_id = VALUES(lesson_plan_id), note = VALUES(note)',
        [uuid7(), $user['id'], $date, $period, $classId ?: null, $subject, $planId ?: null, mb_substr(trim((string) ($input['note'] ?? '')), 0, 300) ?: null]);
    return ['ok' => true];
}

// --- Gradebook ------------------------------------------------------------------------------------------------------

/**
 * A class's gradebook: assignments (columns), learners (rows) with each best score, and each learner's average.
 * Null when the class isn't the user's. @return array{class:array, assignments:list<array>, rows:list<array>}|null
 */
function ws_gradebook(array $user, string $classId): ?array
{
    $class = class_for_user($user['id'], $classId);
    if ($class === null) {
        return null;
    }
    $assignments = array_reverse(class_assignments($classId));
    $scores = [];
    foreach (db_all('SELECT r.assignment_id, r.learner_id, r.best_pct, r.completed_at FROM cls_assignment_results r JOIN cls_assignments a ON a.id = r.assignment_id
                     WHERE a.class_id = ?', [$classId]) as $r) {
        $scores[$r['learner_id']][$r['assignment_id']] = $r;
    }
    $rows = [];
    foreach (class_learners($classId) as $l) {
        $cells = [];
        $sum = 0;
        $n = 0;
        foreach ($assignments as $a) {
            $s = $scores[$l['id']][$a['id']] ?? null;
            $cells[$a['id']] = $s;
            if ($s !== null && $s['best_pct'] !== null) {
                $sum += (int) $s['best_pct'];
                $n++;
            }
        }
        $rows[] = ['learner' => $l, 'cells' => $cells, 'average' => $n ? (int) round($sum / $n) : null];
    }
    return ['class' => $class, 'assignments' => $assignments, 'rows' => $rows];
}

/** The gradebook as CSV (learner, one column per assignment, average). */
function ws_gradebook_csv(array $book): string
{
    $out = fopen('php://temp', 'w+');
    fputcsv($out, array_merge(['Learner'], array_map(fn ($a) => $a['title'], $book['assignments']), ['Average']), ',', '"', '');
    foreach ($book['rows'] as $r) {
        $line = [$r['learner']['display_name']];
        foreach ($book['assignments'] as $a) {
            $line[] = $r['cells'][$a['id']]['best_pct'] ?? '';
        }
        $line[] = $r['average'] ?? '';
        fputcsv($out, $line, ',', '"', '');
    }
    rewind($out);
    return (string) stream_get_contents($out);
}

// --- Report-card comments -------------------------------------------------------------------------------------------

/** The current school term label, e.g. "2026/27 T1" (Sep–Dec T1, Jan–Apr T2, May–Aug T3). */
function ws_term(?int $ts = null): string
{
    $ts ??= time();
    $y = (int) gmdate('Y', $ts);
    $m = (int) gmdate('n', $ts);
    $start = $m >= 9 ? $y : $y - 1;
    return sprintf('%d/%02d T%d', $start, ($start + 1) % 100, $m >= 9 ? 1 : ($m <= 4 ? 2 : 3));
}

/** A draft comment from the learner's last 90 days and class work: effort, what went well, the next step. */
function ws_comment_draft(array $learner, array $classWork): string
{
    $profile = authz_profile((string) $learner['id']);
    $r = $profile ? report_study($profile, 90) : null;
    $name = (string) $learner['display_name'];
    $tot = $r['totals'] ?? ['minutes' => 0, 'active_days' => 0, 'mastered' => 0, 'accuracy' => null];
    $parts = [];
    $parts[] = $tot['active_days'] >= 30 ? t('teach.cm_effort_high', ['name' => $name]) : ($tot['active_days'] >= 10 ? t('teach.cm_effort_mid', ['name' => $name]) : t('teach.cm_effort_low', ['name' => $name]));
    if ((int) $tot['mastered'] > 0) {
        $parts[] = t('teach.cm_mastered', ['n' => $tot['mastered']]);
    }
    $done = array_filter($classWork, fn ($w) => $w['completed_at'] !== null);
    if ($classWork !== []) {
        $parts[] = t('teach.cm_work', ['done' => count($done), 'total' => count($classWork)]);
    }
    if (!empty($r['strengths'])) {
        $parts[] = t('teach.cm_strength', ['subject' => report_subject_name($r['strengths'][0])]);
    }
    $parts[] = !empty($r['focus']) ? t('teach.cm_next', ['subject' => report_subject_name($r['focus'][0])]) : t('teach.cm_next_general');
    return implode(' ', $parts);
}

/**
 * Comments for every learner in a class for a term (existing rows; with $draftMissing, drafts are written for the
 * learners who have none). Null when the class isn't the user's.
 */
function ws_report_comments(array $user, string $classId, string $term, bool $draftMissing = false): ?array
{
    $class = class_for_user($user['id'], $classId);
    if ($class === null) {
        return null;
    }
    $existing = array_column(db_all('SELECT * FROM en_report_comments WHERE class_id = ? AND term = ?', [$classId, $term]), null, 'learner_id');
    $out = [];
    $drafted = 0;
    foreach (class_learners($classId) as $l) {
        $row = $existing[$l['id']] ?? null;
        if ($row === null && $draftMissing) {
            $work = db_all('SELECT r.completed_at FROM cls_assignments a LEFT JOIN cls_assignment_results r ON r.assignment_id = a.id AND r.learner_id = ? WHERE a.class_id = ?', [$l['id'], $classId]);
            $draft = ws_comment_draft($l, $work);
            $id = uuid7();
            db_exec('INSERT INTO en_report_comments (id, educator_id, org_id, class_id, learner_id, term, draft, ai_assisted) VALUES (?, ?, ?, ?, ?, ?, ?, 0)',
                [$id, $user['id'], $class['org_id'], $classId, $l['id'], $term, $draft]);
            $row = db_one('SELECT * FROM en_report_comments WHERE id = ?', [$id]);
            $drafted++;
        }
        $out[] = ['learner' => $l, 'comment' => $row];
    }
    if ($drafted > 0) {
        ws_log_time($user['id'], 'report_comments', $drafted);
    }
    return ['class' => $class, 'term' => $term, 'items' => $out];
}

/** Save a comment's text, and approve it (final) when $approve. @return array{ok:bool, error?:string} */
function ws_comment_save(array $user, string $classId, string $learnerId, string $term, string $text, bool $approve): array
{
    $class = class_for_user($user['id'], $classId);
    $text = trim($text);
    if ($class === null || !in_array($learnerId, array_column(class_learners($classId), 'id'), true)) {
        return ['ok' => false, 'error' => t('classroom.err_class')];
    }
    if (mb_strlen($text) < 20 || mb_strlen($text) > 1500) {
        return ['ok' => false, 'error' => t('teach.cm_err_length')];
    }
    db_exec('INSERT INTO en_report_comments (id, educator_id, org_id, class_id, learner_id, term, draft, final_text, approved_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ' . ($approve ? 'UTC_TIMESTAMP(3)' : 'NULL') . ')
             ON DUPLICATE KEY UPDATE draft = VALUES(draft), final_text = VALUES(final_text), approved_at = ' . ($approve ? 'UTC_TIMESTAMP(3)' : 'NULL') . ', educator_id = VALUES(educator_id)',
        [uuid7(), $user['id'], $class['org_id'], $classId, $learnerId, $term, $text, $approve ? $text : null]);
    return ['ok' => true];
}

// --- Worksheet and quiz builder -------------------------------------------------------------------------------------

/**
 * Build a printable worksheet or quiz from reviewed StudyMate practice questions of the chosen topics.
 * $input: level, subject, topics (list of codes), count (5–30), shuffle (bool), title. The same choices always give the
 * same paper (seeded), so a teacher can reprint it. @return array{ok:bool, error?:string, sheet?:array}
 */
function ws_worksheet_build(array $user, array $input, bool $logTime = true): array
{
    $s = sm_subject((string) ($input['level'] ?? ''), (string) ($input['subject'] ?? ''));
    if ($s === null) {
        return ['ok' => false, 'error' => t('teach.ws_err_subject')];
    }
    $chosen = array_values(array_filter((array) ($input['topics'] ?? []), 'is_string'));
    $pool = [];
    foreach ($s['topics'] as $t) {
        if (in_array($t['code'], $chosen, true) && sm_topic_has_content($t)) {
            foreach ($t['practice'] as $i => $q) {
                $pool[] = $q + ['topic' => $t['title'], 'ref' => sm_item_ref($s['level'], $s['subject'], $t['code'], $i)];
            }
        }
    }
    if ($pool === []) {
        return ['ok' => false, 'error' => t('teach.ws_err_topics')];
    }
    $count = max(5, min(30, (int) ($input['count'] ?? 10)));
    if (!empty($input['shuffle'])) {
        mt_srand(crc32(implode(',', $chosen) . $count));
        shuffle($pool);
        mt_srand();
    }
    $questions = array_slice($pool, 0, $count);
    if ($logTime) {
        ws_log_time($user['id'], 'worksheet_builder');
    }
    $title = trim((string) ($input['title'] ?? '')) ?: t('teach.ws_default_title', ['subject' => $s['title']]);
    return ['ok' => true, 'sheet' => ['title' => mb_substr($title, 0, 120), 'subject' => $s, 'questions' => $questions, 'available' => count($pool)]];
}

// --- Growth ---------------------------------------------------------------------------------------------------------

/** The growth page: CPD hours (all and this year), certificates, time saved (total and by tool, 90 days), goals. */
function ws_growth(string $userId): array
{
    $year = gmdate('Y') . '-01-01';
    $byTool = db_all('SELECT tool, SUM(minutes_saved) AS m FROM en_time_saved_log WHERE educator_id = ? AND occurred_on >= UTC_DATE() - INTERVAL 90 DAY GROUP BY tool ORDER BY m DESC', [$userId]);
    return [
        'cpd_hours' => cpd_hours($userId),
        'cpd_year' => (float) (db_one('SELECT COALESCE(SUM(hours), 0) AS h FROM en_cpd_log WHERE educator_id = ? AND occurred_on >= ?', [$userId, $year])['h'] ?? 0),
        'cpd_recent' => db_all('SELECT source, title, hours, occurred_on FROM en_cpd_log WHERE educator_id = ? ORDER BY occurred_on DESC LIMIT 8', [$userId]),
        'certificates' => (int) (db_one('SELECT COUNT(*) AS n FROM en_credentials WHERE educator_id = ? AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())', [$userId])['n'] ?? 0),
        'time_saved' => (int) (db_one('SELECT COALESCE(SUM(minutes_saved), 0) AS m FROM en_time_saved_log WHERE educator_id = ?', [$userId])['m'] ?? 0),
        'time_by_tool' => array_map(fn ($r) => ['tool' => $r['tool'], 'minutes' => (int) $r['m']], $byTool),
        'goals' => db_all("SELECT title, status, updated_at FROM en_development_goals WHERE educator_id = ? ORDER BY status = 'achieved', updated_at DESC LIMIT 10", [$userId]),
    ];
}

// --- CPD practicum --------------------------------------------------------------------------------------------------

/** The educator's practicum for one module of a course, or null. */
function ws_practicum(string $userId, string $courseId, int $module): ?array
{
    return db_one('SELECT response, submitted_at, updated_at FROM en_cpd_practicums WHERE educator_id = ? AND course_id = ? AND module_index = ?', [$userId, $courseId, $module]);
}

/**
 * Save what the educator did when they tried the module's activity (enrolled courses only; 80–4000 characters).
 * Updating is allowed. @return array{ok:bool, error?:string}
 */
function ws_practicum_save(array $user, string $slug, int $module, string $response): array
{
    $course = cpd_course($slug);
    if ($course === null || !isset($course['modules'][$module]) || cpd_enrollment($user['id'], (string) $course['id']) === null) {
        return ['ok' => false, 'error' => t('teach.pr_err_course')];
    }
    $response = trim($response);
    if (mb_strlen($response) < 80 || mb_strlen($response) > 4000) {
        return ['ok' => false, 'error' => t('teach.pr_err_length')];
    }
    db_exec('INSERT INTO en_cpd_practicums (educator_id, course_id, module_index, response) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE response = VALUES(response)',
        [$user['id'], $course['id'], $module, $response]);
    audit('ednet.practicum_saved', 'user', $user['id'], 'cpd_course', (string) $course['id'], ['module' => $module]);
    return ['ok' => true];
}
