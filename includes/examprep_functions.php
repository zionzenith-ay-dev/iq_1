<?php
/**
 * IQSkool — ExamPrep. Public exam catalogue now (step 0.6); CBT sessions, mocks and reports in step 2.1.
 * Spec: docs/ARCHITECTURE.md §8.3 · content/examprep/
 */
declare(strict_types=1);

function examprep_exams(): array
{
    return db_all('SELECT e.code, e.name, e.full_name, e.level_code, e.candidates, e.format, e.is_cbt, l.name AS level_name
                     FROM ep_exams e JOIN cur_levels l ON l.code = e.level_code
                    WHERE e.active = 1 AND e.kind = \'external\' ORDER BY e.sort_order');
}

function examprep_exam(string $code): ?array
{
    foreach (examprep_exams() as $exam) {
        if ($exam['code'] === $code) {
            return $exam;
        }
    }
    return null;
}

/* ------------------------------------------------------------------------------------------------------------------
 * Mocks and the CBT simulator (step 2.1). Until the ExamPrep item bank exists, a mock draws reviewed StudyMate practice
 * questions from the live subjects that prepare for the exam (same level, exam named in subject.json). Ten questions per
 * subject, one minute each, shuffled per sitting. The deadline is server time; answers autosave per question.
 * ---------------------------------------------------------------------------------------------------------------- */

const EP_ITEMS_PER_SUBJECT = 10;
const EP_SECONDS_PER_ITEM = 60;
const EP_READY_PCT = 75;
const EP_NEARLY_PCT = 50;

/** Live StudyMate subjects that prepare for an exam: [['level','subject','title']]. */
function ep_mock_subjects(array $exam): array
{
    $out = [];
    // Compare letters and digits only, either way round: "WAEC WASSCE" matches "WAEC (WASSCE)", "NECO SSCE" matches
    // "NECO", "JAMB UTME (CBT)" matches "JAMB (UTME)", "Common Entrance (NCEE)" matches "Common Entrance".
    $norm = fn (string $s): string => (string) preg_replace('/[^a-z0-9]/', '', strtolower($s));
    $short = $norm((string) preg_replace('/\s*\(.*$/', '', (string) $exam['name']));
    foreach (sm_live_subjects()[$exam['level_code']] ?? [] as $code => $title) {
        foreach (sm_subject($exam['level_code'], $code)['exams'] ?? [] as $label) {
            $l = $norm((string) preg_replace('/\s*\(.*$/', '', (string) $label)) ?: $norm((string) $label);
            if ($short !== '' && $l !== '' && (str_starts_with($l, $short) || str_starts_with($short, $l))) {
                $out[] = ['level' => $exam['level_code'], 'subject' => $code, 'title' => $title];
                break;
            }
        }
    }
    return $out;
}

/** Reviewed practice questions available for one prepared subject. */
function ep_subject_pool(string $level, string $subject): int
{
    $pool = 0;
    foreach (sm_subject($level, $subject)['topics'] ?? [] as $t) {
        $pool += sm_topic_has_content($t) ? count($t['practice']) : 0;
    }
    return $pool;
}

/**
 * What a mock for this exam contains, or null when no subject with lessons prepares for it yet. The exam manager's
 * saved blueprint (ep_mock_blueprints) sets questions per subject and the time; otherwise the default applies.
 */
function ep_blueprint(array $exam): ?array
{
    $subjects = ep_mock_subjects($exam);
    if ($subjects === []) {
        return null;
    }
    $saved = db_one('SELECT title, sections, minutes FROM ep_mock_blueprints WHERE exam_code = ? AND active = 1', [$exam['code']]);
    $wanted = $saved ? array_column(json_decode((string) $saved['sections'], true) ?: [], 'items', 'subject') : [];
    $sections = [];
    foreach ($subjects as $s) {
        $n = $saved ? (int) ($wanted[$s['subject']] ?? 0) : EP_ITEMS_PER_SUBJECT;
        if ($n > 0) {
            $sections[] = $s + ['items' => min($n, ep_subject_pool($s['level'], $s['subject']))];
        }
    }
    if ($sections === []) {
        return null;
    }
    $n = array_sum(array_column($sections, 'items'));
    return ['sections' => $sections, 'items' => $n, 'minutes' => $saved ? (int) $saved['minutes'] : (int) ceil($n * EP_SECONDS_PER_ITEM / 60),
            'title' => $saved['title'] ?? null, 'custom' => $saved !== null];
}

/** A question from its reference ("<level>/<subject>/<topic>#<index>"), with its subject and topic, or null. */
function ep_item(string $ref): ?array
{
    if (str_starts_with($ref, 'bank:')) {
        return preg_match('/^bank:[0-9a-f-]{36}$/', $ref) ? ep_bank_item(substr($ref, 5)) : null;
    }
    if (!preg_match('~^([a-z-]+)/([a-z-]+)/([a-z0-9-]+)#(\d+)$~', $ref, $m)) {
        return null;
    }
    $s = sm_subject($m[1], $m[2]);
    [, $t] = $s ? sm_topic($s, $m[3]) : [null, null];
    $q = $t['practice'][(int) $m[4]] ?? null;
    return $q === null ? null : ['q' => $q, 'level' => $m[1], 'subject' => $s, 'topic' => $t];
}

/** Pick the questions for a sitting: per section, a shuffled spread across the subject's lesson topics. */
function ep_pick_items(array $blueprint): array
{
    $refs = [];
    foreach ($blueprint['sections'] as $sec) {
        $pool = [];
        foreach (sm_subject($sec['level'], $sec['subject'])['topics'] as $t) {
            if (sm_topic_has_content($t)) {
                foreach (array_keys($t['practice']) as $i) {
                    $pool[] = sm_item_ref($sec['level'], $sec['subject'], $t['code'], $i);
                }
            }
        }
        shuffle($pool);
        $refs = array_merge($refs, array_slice($pool, 0, $sec['items']));
    }
    return $refs;
}

/**
 * Start a mock, or resume the sitting already in progress for this exam. $difficulty: std, adv, genius or super-kid.
 * The end-of-term mock uses its exam code ("term-<level>"). One new sitting per exam per calendar month; scheduled
 * mocks are exempt. $termNo (1–3) picks the term for the end-of-term mock (0: this term). @return array{ok:bool, error?:string, id?:string}
 */
function ep_cbt_start(?array $profile, string $examCode, string $scheduledId = '', string $difficulty = 'std', int $termNo = 0): array
{
    $difficulty = in_array($difficulty, EP_DIFFICULTIES, true) ? $difficulty : 'std';
    $term = null;
    if (str_starts_with($examCode, 'term-')) {
        $term = ep_term_mock($profile, $termNo ?: null);
        $exam = $term !== null && $term['exam']['code'] === $examCode ? $term['exam'] : null;
        $bp = $term === null ? null : ['sections' => $term['sections'], 'items' => $term['items'], 'minutes' => $term['minutes']];
        $scheduledId = '';
    } else {
        $exam = examprep_exam($examCode);
        $bp = $exam ? ep_blueprint($exam) : null;
    }
    if ($profile === null || $exam === null || $bp === null) {
        return ['ok' => false, 'error' => t('examprep.no_mock')];
    }
    if (!sm_may_study($profile)) {
        return ['ok' => false, 'error' => t('learner.no_consent')];
    }
    if (!learner_has_tier($profile['id'], 'pro')) {
        return ['ok' => false, 'error' => t('examprep.needs_pro')];
    }
    $open = db_one("SELECT id FROM ep_cbt_sessions WHERE learner_id = ? AND exam_code = ? AND status = 'in_progress' AND deadline_at > UTC_TIMESTAMP(3)", [$profile['id'], $examCode]);
    if ($open !== null) {
        return ['ok' => true, 'id' => $open['id'], 'resumed' => true];
    }
    $scheduled = null;
    if ($scheduledId !== '') {
        foreach (ep_scheduled_open_for($profile) as $m) {
            if ($m['id'] === $scheduledId && $m['exam_code'] === $examCode) {
                $scheduled = $m;
            }
        }
        if ($scheduled === null) {
            return ['ok' => false, 'error' => t('examprep.sm_closed')];
        }
        if ($scheduled['my_session'] !== null) {
            return ['ok' => true, 'id' => $scheduled['my_session'], 'resumed' => true];
        }
        $difficulty = 'std';
    } elseif (ep_month_sitting($profile, $examCode) !== null) {
        return ['ok' => false, 'error' => t('examprep.month_used', ['date' => format_date(ep_next_allowed($profile, $examCode))])];
    }
    $levels = $term !== null ? ep_term_difficulties($term) : ep_difficulties($exam, $bp);
    if (!($levels[$difficulty]['ready'] ?? false)) {
        return ['ok' => false, 'error' => t('examprep.level_not_ready')];
    }
    $refs = ep_pick_for($bp['sections'], $difficulty);
    if ($refs === []) {
        return ['ok' => false, 'error' => t('examprep.no_mock')];
    }
    $minutes = (int) max(1, ceil(count($refs) * EP_SECONDS_PER_ITEM / 60));
    $minutes = $difficulty === 'std' && $term === null ? $bp['minutes'] : $minutes;
    $id = uuid7();
    db_exec('INSERT INTO ep_cbt_sessions (id, org_id, learner_id, exam_code, scheduled_id, difficulty, kind, item_refs, minutes, deadline_at, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, DATE_ADD(UTC_TIMESTAMP(3), INTERVAL ? MINUTE), ?)',
        [$id, $profile['org_id'], $profile['id'], $examCode, $scheduled['id'] ?? null, $difficulty, $term !== null ? 'term' : 'mock', json_encode($refs), $minutes, $minutes, count($refs)]);
    db_exec('DELETE FROM ep_mock_plans WHERE learner_id = ? AND exam_code = ?', [$profile['id'], $examCode]);
    return ['ok' => true, 'id' => $id, 'resumed' => false];
}

/** A sitting the learner owns (expired sittings are scored on the way), with its questions and saved answers. */
function ep_session(array $profile, string $id): ?array
{
    $s = db_one('SELECT s.*, s.deadline_at <= UTC_TIMESTAMP(3) AS past, TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(3), s.deadline_at) AS seconds_left
                 FROM ep_cbt_sessions s WHERE s.id = ? AND s.learner_id = ?', [$id, $profile['id']]);
    if ($s === null) {
        return null;
    }
    if ($s['status'] === 'in_progress' && (int) $s['past'] === 1) {
        ep_finish($profile, $s, 'expired');
        return ep_session($profile, $id);
    }
    $s['refs'] = json_decode((string) $s['item_refs'], true) ?: [];
    $s['responses'] = array_column(db_all('SELECT position, given, flagged FROM ep_cbt_responses WHERE session_id = ?', [$id]), null, 'position');
    $s['exam'] = examprep_exam($s['exam_code']) ?? ep_exam_row((string) $s['exam_code']);
    $s['seconds_left'] = max(0, (int) $s['seconds_left']);
    return $s;
}

/** Save one answer (and the review flag) while the sitting is open. Returns false when it has closed. */
function ep_save_answer(array $profile, string $id, int $position, ?int $given, bool $flagged): bool
{
    $s = ep_session($profile, $id);
    if ($s === null || $s['status'] !== 'in_progress' || !isset($s['refs'][$position])) {
        return false;
    }
    $item = ep_item($s['refs'][$position]);
    if ($given !== null && ($item === null || !isset($item['q']['options'][$given]))) {
        $given = null;
    }
    db_exec('INSERT INTO ep_cbt_responses (session_id, position, item_ref, given, flagged) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE given = COALESCE(VALUES(given), given), flagged = VALUES(flagged)',
        [$id, $position, $s['refs'][$position], $given, (int) $flagged]);
    return true;
}

/** Score a sitting and close it ('submitted' by the learner, 'expired' at the deadline). */
function ep_finish(array $profile, array $s, string $status): void
{
    $refs = json_decode((string) $s['item_refs'], true) ?: [];
    $given = array_column(db_all('SELECT position, given FROM ep_cbt_responses WHERE session_id = ?', [$s['id']]), 'given', 'position');
    $correct = 0;
    $by = [];
    foreach ($refs as $pos => $ref) {
        $it = ep_item($ref);
        if ($it === null) {
            continue;
        }
        $key = $it['subject']['title'];
        $by[$key] ??= ['correct' => 0, 'total' => 0];
        $by[$key]['total']++;
        $ok = isset($given[$pos]) && $given[$pos] !== null && (int) $given[$pos] === (int) $it['q']['answer'];
        $by[$key]['correct'] += $ok ? 1 : 0;
        $correct += $ok ? 1 : 0;
    }
    $pct = $refs ? (int) round(100 * $correct / count($refs)) : 0;
    $n = db_exec("UPDATE ep_cbt_sessions SET status = ?, submitted_at = UTC_TIMESTAMP(3), correct = ?, pct = ?, by_subject = ? WHERE id = ? AND status = 'in_progress'",
        [$status, $correct, $pct, json_encode($by, JSON_UNESCAPED_UNICODE), $s['id']]);
    if ($n === 1) {
        learning_event($profile, 'examprep', 'completed', 'mock', $s['exam_code'], true, (float) $pct, (int) $s['minutes'] * 60000, ['exam' => $s['exam_code']]);
        ep_predict($profile, (string) $s['exam_code']);
    }
}

/** Submit a sitting (the learner's choice). */
function ep_submit(array $profile, string $id): bool
{
    $s = ep_session($profile, $id);
    if ($s === null) {
        return false;
    }
    if ($s['status'] === 'in_progress') {
        ep_finish($profile, $s, 'submitted');
    }
    return true;
}

/** Readiness band from a mock score. */
function ep_readiness(int $pct): string
{
    return $pct >= EP_READY_PCT ? 'ready' : ($pct >= EP_NEARLY_PCT ? 'nearly' : 'not_yet');
}

/**
 * Report for a finished sitting: score, readiness, by subject, every question with the right answer and explanation,
 * and the topics to revise (each wrong answer's topic, once).
 */
function ep_report(array $profile, string $id): ?array
{
    $s = ep_session($profile, $id);
    if ($s === null || $s['status'] === 'in_progress') {
        return null;
    }
    $items = [];
    $revise = [];
    foreach ($s['refs'] as $pos => $ref) {
        $it = ep_item($ref);
        if ($it === null) {
            continue;
        }
        $given = $s['responses'][$pos]['given'] ?? null;
        $ok = $given !== null && (int) $given === (int) $it['q']['answer'];
        $items[] = $it + ['position' => $pos, 'given' => $given === null ? null : (int) $given, 'correct' => $ok];
        if (!$ok) {
            $revise[$it['level'] . '/' . $it['subject']['subject'] . '/' . $it['topic']['code']] = ['title' => $it['topic']['title'], 'subject' => $it['subject']['title'],
                'url' => sm_url('lesson', $it['level'], $it['subject']['subject'], $it['topic']['code'])];
        }
    }
    $used = max(0, min((int) $s['minutes'] * 60, strtotime((string) $s['submitted_at']) - strtotime((string) $s['started_at'])));
    return ['session' => $s, 'items' => $items, 'revise' => array_values($revise), 'by_subject' => json_decode((string) $s['by_subject'], true) ?: [],
            'readiness' => ep_readiness((int) $s['pct']), 'minutes_used' => (int) ceil($used / 60)];
}

/** The learner's sittings, newest first (optionally for one exam). */
function ep_history(array $profile, ?string $examCode = null): array
{
    return $examCode === null
        ? db_all('SELECT * FROM ep_cbt_sessions WHERE learner_id = ? ORDER BY started_at DESC LIMIT 50', [$profile['id']])
        : db_all('SELECT * FROM ep_cbt_sessions WHERE learner_id = ? AND exam_code = ? ORDER BY started_at DESC LIMIT 50', [$profile['id'], $examCode]);
}

/* ------------------------------------------------------------------------------------------------------------------
 * Score predictions (step 2.1): from the learner's last three finished sittings for an exam, newest weighted most
 * (3:2:1). Shown as a band with how many sittings it rests on — a guide, never a promise.
 * ---------------------------------------------------------------------------------------------------------------- */

/** Recompute and store the learner's predicted score for an exam. Returns the prediction or null (no sittings). */
function ep_predict(array $profile, string $examCode): ?array
{
    $rows = db_all("SELECT pct FROM ep_cbt_sessions WHERE learner_id = ? AND exam_code = ? AND status IN ('submitted', 'expired') AND pct IS NOT NULL
                    ORDER BY submitted_at DESC LIMIT 3", [$profile['id'], $examCode]);
    if ($rows === []) {
        return null;
    }
    $weights = [3, 2, 1];
    $sum = 0;
    $w = 0;
    foreach ($rows as $i => $r) {
        $sum += (int) $r['pct'] * $weights[$i];
        $w += $weights[$i];
    }
    $pct = (int) round($sum / $w);
    db_exec('INSERT INTO ep_score_predictions (learner_id, exam_code, org_id, predicted_pct, band, sittings) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE predicted_pct = VALUES(predicted_pct), band = VALUES(band), sittings = VALUES(sittings), computed_at = UTC_TIMESTAMP(3)',
        [$profile['id'], $examCode, $profile['org_id'], $pct, ep_readiness($pct), count($rows)]);
    return ['pct' => $pct, 'band' => ep_readiness($pct), 'sittings' => count($rows)];
}

/** The learner's stored prediction for an exam, or null. */
function ep_prediction(string $learnerId, string $examCode): ?array
{
    return db_one('SELECT predicted_pct, band, sittings, computed_at FROM ep_score_predictions WHERE learner_id = ? AND exam_code = ?', [$learnerId, $examCode]);
}

/* ------------------------------------------------------------------------------------------------------------------
 * Scheduled mocks (step 2.1): national mocks set by the exam manager and class mocks set by a teacher, each with an
 * opening window. A learner sees the ones open now for exams at their level (national) or in their classes.
 * ---------------------------------------------------------------------------------------------------------------- */

/**
 * Schedule a mock. Exam managers schedule national mocks; teachers schedule mocks for a class they teach.
 * $input: exam_code, title, class_id (class mocks), opens_at, closes_at ("Y-m-d\TH:i", Lagos time).
 * @return array{ok:bool, errors?:array<string,string>, id?:string}
 */
function ep_scheduled_create(array $user, array $input, string $scope): array
{
    $exam = examprep_exam((string) ($input['exam_code'] ?? ''));
    $title = trim((string) ($input['title'] ?? ''));
    $errors = [];
    if ($exam === null || ep_blueprint($exam) === null) {
        $errors['exam_code'] = t('examprep.sm_err_exam');
    }
    if (mb_strlen($title) < 3 || mb_strlen($title) > 160) {
        $errors['title'] = t('examprep.sm_err_title');
    }
    $tz = new DateTimeZone('Africa/Lagos');
    $open = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', (string) ($input['opens_at'] ?? ''), $tz);
    $close = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', (string) ($input['closes_at'] ?? ''), $tz);
    if (!$open || !$close || $close <= $open || $close->getTimestamp() < time() || $close->getTimestamp() - $open->getTimestamp() > 30 * 86400) {
        $errors['closes_at'] = t('examprep.sm_err_window');
    }
    $class = null;
    if ($scope === 'class') {
        $class = class_for_user($user['id'], (string) ($input['class_id'] ?? ''));
        if ($class === null) {
            $errors['class_id'] = t('classroom.err_class');
        }
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    $utc = new DateTimeZone('UTC');
    db_exec('INSERT INTO ep_scheduled_mocks (id, exam_code, title, scope, class_id, org_id, opens_at, closes_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $exam['code'], $title, $scope, $class['id'] ?? null, $class['org_id'] ?? null, $open->setTimezone($utc)->format('Y-m-d H:i:s'), $close->setTimezone($utc)->format('Y-m-d H:i:s'), $user['id']]);
    audit('examprep.mock_scheduled', 'user', $user['id'], 'scheduled_mock', $id, ['scope' => $scope, 'exam' => $exam['code']], $class['org_id'] ?? null);
    return ['ok' => true, 'id' => $id];
}

/** Cancel a scheduled mock (its creator, or an exam manager for national ones). */
function ep_scheduled_cancel(array $user, string $id): bool
{
    return db_exec("UPDATE ep_scheduled_mocks SET status = 'cancelled' WHERE id = ? AND status = 'scheduled' AND (created_by = ? OR (scope = 'national' AND ? = 1))",
        [$id, $user['id'], in_array('exam-manager', $user['roles'] ?? [], true) ? 1 : 0]) > 0;
}

/**
 * Scheduled mocks with sitting counts: national ones (scope national) or a teacher's own (created_by), upcoming and
 * recent (closed within 30 days) first.
 */
function ep_scheduled_list(string $scope, ?string $createdBy = null): array
{
    return db_all("SELECT m.*, c.name AS class_name, e.name AS exam_name,
                   (SELECT COUNT(*) FROM ep_cbt_sessions s WHERE s.scheduled_id = m.id) AS sittings,
                   (SELECT ROUND(AVG(s.pct)) FROM ep_cbt_sessions s WHERE s.scheduled_id = m.id AND s.status <> 'in_progress') AS avg_pct
                   FROM ep_scheduled_mocks m JOIN ep_exams e ON e.code = m.exam_code LEFT JOIN cls_classes c ON c.id = m.class_id
                   WHERE m.scope = ? AND (? IS NULL OR m.created_by = ?) AND m.closes_at > UTC_TIMESTAMP(3) - INTERVAL 30 DAY
                   ORDER BY m.status = 'scheduled' DESC, m.opens_at DESC LIMIT 100", [$scope, $createdBy, $createdBy]);
}

/** Mocks open now for this learner: national ones for exams at their level, and their classes' mocks; with their sitting. */
function ep_scheduled_open_for(array $profile): array
{
    $level = sm_learner_level($profile);
    return db_all("SELECT m.id, m.exam_code, m.title, m.scope, m.closes_at, e.name AS exam_name,
                   (SELECT s.id FROM ep_cbt_sessions s WHERE s.scheduled_id = m.id AND s.learner_id = ? ORDER BY s.started_at DESC LIMIT 1) AS my_session
                   FROM ep_scheduled_mocks m JOIN ep_exams e ON e.code = m.exam_code
                   WHERE m.status = 'scheduled' AND m.opens_at <= UTC_TIMESTAMP(3) AND m.closes_at > UTC_TIMESTAMP(3)
                     AND ((m.scope = 'national' AND (? = '' OR e.level_code = ?))
                          OR (m.scope = 'class' AND m.class_id IN (SELECT class_id FROM cls_class_members WHERE member_type = 'learner' AND member_id = ?)))
                   ORDER BY m.closes_at", [$profile['id'], $level, $level, $profile['id']]);
}

/** Results of a scheduled mock: sittings (learner first name, score, readiness), average and score spread. */
function ep_scheduled_results(string $id): ?array
{
    $m = db_one('SELECT m.*, e.name AS exam_name FROM ep_scheduled_mocks m JOIN ep_exams e ON e.code = m.exam_code WHERE m.id = ?', [$id]);
    if ($m === null) {
        return null;
    }
    $rows = db_all('SELECT p.display_name, s.pct, s.status, s.submitted_at FROM ep_cbt_sessions s JOIN prf_learner_profiles p ON p.id = s.learner_id
                    WHERE s.scheduled_id = ? ORDER BY s.pct DESC', [$id]);
    $bands = ['ready' => 0, 'nearly' => 0, 'not_yet' => 0];
    foreach ($rows as $r) {
        if ($r['pct'] !== null) {
            $bands[ep_readiness((int) $r['pct'])]++;
        }
    }
    $scores = array_filter(array_column($rows, 'pct'), fn ($v) => $v !== null);
    return ['mock' => $m, 'rows' => $rows, 'bands' => $bands, 'avg' => $scores ? (int) round(array_sum($scores) / count($scores)) : null];
}

/* ------------------------------------------------------------------------------------------------------------------
 * Exam manager console (step 2.1): the exam catalogue, the item bank behind each exam (reviewed StudyMate practice by
 * subject and topic, with how learners do on each item), blueprints, and results with item analysis.
 * ---------------------------------------------------------------------------------------------------------------- */

const EM_FACILITY_LOW = 0.2;
const EM_FACILITY_HIGH = 0.95;

/** Every exam (active or not) with its prepared subjects, question pool and sittings in the last 30 days. */
function em_exams(): array
{
    $rows = db_all("SELECT e.*, l.name AS level_name,
                    (SELECT COUNT(*) FROM ep_cbt_sessions s WHERE s.exam_code = e.code AND s.started_at > UTC_TIMESTAMP(3) - INTERVAL 30 DAY) AS sittings_30d,
                    (SELECT ROUND(AVG(s.pct)) FROM ep_cbt_sessions s WHERE s.exam_code = e.code AND s.status <> 'in_progress' AND s.started_at > UTC_TIMESTAMP(3) - INTERVAL 30 DAY) AS avg_pct_30d
                    FROM ep_exams e JOIN cur_levels l ON l.code = e.level_code WHERE e.kind = 'external' ORDER BY e.sort_order");
    foreach ($rows as &$e) {
        $e['subjects'] = ep_mock_subjects($e);
        $e['pool'] = array_sum(array_map(fn ($s) => ep_subject_pool($s['level'], $s['subject']), $e['subjects']));
        $e['blueprint'] = ep_blueprint($e);
    }
    unset($e);
    return $rows;
}

/** The overview: counts for the console home. */
function em_overview(): array
{
    $exams = em_exams();
    return [
        'exams' => count($exams), 'active' => count(array_filter($exams, fn ($e) => (int) $e['active'] === 1)),
        'mock_ready' => count(array_filter($exams, fn ($e) => $e['blueprint'] !== null)),
        'items' => array_sum(array_column($exams, 'pool')),
        'sittings_30d' => (int) (db_one('SELECT COUNT(*) AS n FROM ep_cbt_sessions WHERE started_at > UTC_TIMESTAMP(3) - INTERVAL 30 DAY')['n'] ?? 0),
        'avg_pct_30d' => db_one("SELECT ROUND(AVG(pct)) AS a FROM ep_cbt_sessions WHERE status <> 'in_progress' AND started_at > UTC_TIMESTAMP(3) - INTERVAL 30 DAY")['a'] ?? null,
        'flagged_items' => count(array_filter(em_item_analysis(null), fn ($i) => $i['flag'] !== null)),
        'upcoming' => array_slice(array_filter(ep_scheduled_list('national'), fn ($m) => $m['status'] === 'scheduled' && $m['closes_at'] > gmdate('Y-m-d H:i:s')), 0, 5),
        'exams_list' => $exams,
    ];
}

/** Edit an exam's public details and whether it is offered. @return array{ok:bool, errors?:array<string,string>} */
function em_exam_save(array $staff, string $code, array $input): array
{
    if (db_one('SELECT code FROM ep_exams WHERE code = ?', [$code]) === null) {
        return ['ok' => false, 'errors' => ['format' => t('examprep.em_err_exam')]];
    }
    $format = trim((string) ($input['format'] ?? ''));
    $candidates = trim((string) ($input['candidates'] ?? ''));
    $errors = [];
    if (mb_strlen($format) > 160) {
        $errors['format'] = t('examprep.em_err_long', ['n' => 160]);
    }
    if (mb_strlen($candidates) > 120) {
        $errors['candidates'] = t('examprep.em_err_long', ['n' => 120]);
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    db_exec('UPDATE ep_exams SET format = ?, candidates = ?, is_cbt = ?, active = ? WHERE code = ?', [$format, $candidates, empty($input['is_cbt']) ? 0 : 1, empty($input['active']) ? 0 : 1, $code]);
    audit('examprep.exam_saved', 'staff', $staff['id'], 'exam', null, ['exam' => $code]);
    return ['ok' => true];
}

/** The item bank behind an exam: per prepared subject, its topics with question counts and how learners do. */
function em_item_bank(array $exam): array
{
    $stats = array_column(em_item_analysis($exam['code']), null, 'ref');
    $out = [];
    foreach (ep_mock_subjects($exam) as $s) {
        $topics = [];
        foreach (sm_subject($s['level'], $s['subject'])['topics'] as $t) {
            if (!sm_topic_has_content($t)) {
                continue;
            }
            $items = [];
            foreach ($t['practice'] as $i => $q) {
                $ref = sm_item_ref($s['level'], $s['subject'], $t['code'], $i);
                $items[] = ['ref' => $ref, 'q' => $q['q'], 'stat' => $stats[$ref] ?? null];
            }
            $topics[] = ['code' => $t['code'], 'title' => $t['title'], 'items' => $items];
        }
        $out[] = $s + ['topics' => $topics];
    }
    return $out;
}

/**
 * Item analysis from mock responses (optionally one exam): per question, attempts, share correct (facility) and a
 * flag when it is too hard (< 20%) or too easy (> 95%) with at least 10 attempts.
 */
function em_item_analysis(?string $examCode): array
{
    $rows = db_all("SELECT r.item_ref, COUNT(*) AS attempts, SUM(r.given IS NOT NULL) AS answered
                    FROM ep_cbt_responses r JOIN ep_cbt_sessions s ON s.id = r.session_id
                    WHERE s.status <> 'in_progress' AND (? IS NULL OR s.exam_code = ?) GROUP BY r.item_ref", [$examCode, $examCode]);
    $out = [];
    foreach ($rows as $r) {
        $it = ep_item((string) $r['item_ref']);
        if ($it === null) {
            continue;
        }
        $correct = (int) (db_one('SELECT COUNT(*) AS n FROM ep_cbt_responses r JOIN ep_cbt_sessions s ON s.id = r.session_id
                                  WHERE r.item_ref = ? AND r.given = ? AND s.status <> \'in_progress\' AND (? IS NULL OR s.exam_code = ?)',
            [$r['item_ref'], (int) $it['q']['answer'], $examCode, $examCode])['n'] ?? 0);
        $n = (int) $r['attempts'];
        $f = $n > 0 ? $correct / $n : null;
        $out[] = ['ref' => $r['item_ref'], 'q' => $it['q']['q'], 'subject' => $it['subject']['title'], 'topic' => $it['topic']['title'], 'attempts' => $n,
                  'facility' => $f, 'flag' => $n >= 10 && $f !== null ? ($f < EM_FACILITY_LOW ? 'hard' : ($f > EM_FACILITY_HIGH ? 'easy' : null)) : null];
    }
    usort($out, fn ($a, $b) => [$b['flag'] !== null, $b['attempts']] <=> [$a['flag'] !== null, $a['attempts']]);
    return $out;
}

/**
 * Save an exam's blueprint: questions per prepared subject (0 leaves it out, capped by the pool) and minutes.
 * @return array{ok:bool, errors?:array<string,string>}
 */
function em_blueprint_save(array $staff, string $code, array $input): array
{
    $exam = examprep_exam($code) ?? db_one('SELECT * FROM ep_exams WHERE code = ?', [$code]);
    if ($exam === null || ep_mock_subjects($exam) === []) {
        return ['ok' => false, 'errors' => ['title' => t('examprep.em_err_exam')]];
    }
    $title = trim((string) ($input['title'] ?? ''));
    $minutes = (int) ($input['minutes'] ?? 0);
    $sections = [];
    foreach (ep_mock_subjects($exam) as $s) {
        $n = max(0, min(100, (int) ($input['items'][$s['subject']] ?? 0)));
        $sections[] = ['subject' => $s['subject'], 'items' => min($n, ep_subject_pool($s['level'], $s['subject']))];
    }
    $errors = [];
    if (mb_strlen($title) < 3 || mb_strlen($title) > 160) {
        $errors['title'] = t('examprep.sm_err_title');
    }
    if ($minutes < 5 || $minutes > 300) {
        $errors['minutes'] = t('examprep.em_err_minutes');
    }
    if (array_sum(array_column($sections, 'items')) === 0) {
        $errors['items'] = t('examprep.em_err_items');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    db_exec('INSERT INTO ep_mock_blueprints (id, exam_code, title, sections, minutes, active, updated_by) VALUES (?, ?, ?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE title = VALUES(title), sections = VALUES(sections), minutes = VALUES(minutes), active = 1, updated_by = VALUES(updated_by)',
        [uuid7(), $code, $title, json_encode($sections), $minutes, $staff['id']]);
    audit('examprep.blueprint_saved', 'staff', $staff['id'], 'exam', null, ['exam' => $code, 'items' => array_sum(array_column($sections, 'items')), 'minutes' => $minutes]);
    return ['ok' => true];
}

/** Go back to the default blueprint for an exam. */
function em_blueprint_reset(array $staff, string $code): void
{
    db_exec('DELETE FROM ep_mock_blueprints WHERE exam_code = ?', [$code]);
    audit('examprep.blueprint_reset', 'staff', $staff['id'], 'exam', null, ['exam' => $code]);
}

/** Results for the console: per exam, sittings, average, readiness spread and prediction counts (last N days). */
function em_results(int $days = 90): array
{
    $rows = db_all("SELECT s.exam_code, e.name, COUNT(*) AS sittings, COUNT(DISTINCT s.learner_id) AS learners, ROUND(AVG(s.pct)) AS avg_pct,
                    SUM(s.pct >= ?) AS ready, SUM(s.pct >= ? AND s.pct < ?) AS nearly, SUM(s.pct < ?) AS not_yet
                    FROM ep_cbt_sessions s JOIN ep_exams e ON e.code = s.exam_code
                    WHERE s.status <> 'in_progress' AND s.started_at > UTC_TIMESTAMP(3) - INTERVAL ? DAY GROUP BY s.exam_code, e.name ORDER BY sittings DESC",
        [EP_READY_PCT, EP_NEARLY_PCT, EP_READY_PCT, EP_NEARLY_PCT, max(1, min(365, $days))]);
    foreach ($rows as &$r) {
        $r['predicted'] = db_one('SELECT COUNT(*) AS n, ROUND(AVG(predicted_pct)) AS avg FROM ep_score_predictions WHERE exam_code = ?', [$r['exam_code']]);
    }
    unset($r);
    return $rows;
}

/* ------------------------------------------------------------------------------------------------------------------
 * Difficulty levels, mock dates and the end-of-term mock (PL-081).
 * - Difficulty: 'std' draws the StudyMate practice questions (as before); 'adv', 'genius' and 'super-kid' draw the
 *   ExamPrep bank (ep_items): 'adv' is imported from the StudyMate end-of-topic quizzes, 'genius' and 'super-kid' are
 *   authored for ExamPrep (content/examprep/bank/*.json). A level is offered when its bank has EP_BANK_MIN questions
 *   for the exam's subjects. Bank questions are referenced as "bank:<id>".
 * - One attempt per exam per calendar month (UTC). Resuming an open sitting and scheduled mocks are not counted.
 * - "Set date": the learner plans the date of their next attempt (ep_mock_plans), on or after the next allowed day.
 * - End-of-term mock: for learners not in a terminal class (Primary 6, JSS 3, SS 3, A-Level year 2). The class comes
 *   from the learner's age, the term from the date (Sep–Dec 1, Jan–Apr 2, May–Aug 3); every live subject of the
 *   learner's category contributes questions from that term's topics in the subject diary.
 * ---------------------------------------------------------------------------------------------------------------- */

const EP_DIFFICULTIES = ['std', 'adv', 'genius', 'super-kid'];
const EP_BANK_MIN = 10;
const EP_TERM_PER_SUBJECT = 5;
const EP_TERMINAL_YEAR = ['elementary' => 6, 'middle-school' => 3, 'high-school' => 3, 'a-level' => 2];

/** Any active exam row by code, external or end-of-term, with its level name. */
function ep_exam_row(string $code): ?array
{
    return db_one('SELECT e.*, l.name AS level_name FROM ep_exams e JOIN cur_levels l ON l.code = e.level_code WHERE e.code = ? AND e.active = 1', [$code]);
}

/** Bank questions per difficulty for some subjects ([['level','subject']]), optionally limited to topic codes. */
function ep_bank_counts(array $subjects, ?array $topics = null): array
{
    $out = array_fill_keys(EP_DIFFICULTIES, 0);
    foreach ($subjects as $s) {
        foreach (db_all('SELECT difficulty, topic_code, COUNT(*) AS n FROM ep_items WHERE level_code = ? AND subject_code = ? AND active = 1 GROUP BY difficulty, topic_code', [$s['level'], $s['subject']]) as $r) {
            if ($topics === null || in_array($r['topic_code'], $topics[$s['subject']] ?? [], true)) {
                $out[$r['difficulty']] += (int) $r['n'];
            }
        }
    }
    return $out;
}

/** The difficulty levels for an exam's mock: code => ['pool' => questions, 'ready' => bool]. */
function ep_difficulties(array $exam, ?array $bp = null): array
{
    $bp ??= ep_blueprint($exam);
    $std = $bp === null ? 0 : array_sum(array_map(fn ($s) => ep_subject_pool($s['level'], $s['subject']), $bp['sections']));
    $counts = $bp === null ? [] : ep_bank_counts($bp['sections']);
    $out = [];
    foreach (EP_DIFFICULTIES as $d) {
        $pool = $d === 'std' ? $std : ($counts[$d] ?? 0);
        $out[$d] = ['pool' => $pool, 'ready' => $pool >= ($d === 'std' ? 1 : EP_BANK_MIN)];
    }
    return $out;
}

/** Bank question references for one subject and difficulty (optionally only some topics), shuffled. */
function ep_bank_refs(string $level, string $subject, string $difficulty, ?array $topics = null): array
{
    $rows = db_all('SELECT id, topic_code FROM ep_items WHERE level_code = ? AND subject_code = ? AND difficulty = ? AND active = 1', [$level, $subject, $difficulty]);
    $refs = [];
    foreach ($rows as $r) {
        if ($topics === null || in_array($r['topic_code'], $topics, true)) {
            $refs[] = 'bank:' . $r['id'];
        }
    }
    shuffle($refs);
    return $refs;
}

/** A bank question as ep_item() returns it, or null. */
function ep_bank_item(string $id): ?array
{
    $r = db_one('SELECT * FROM ep_items WHERE id = ?', [$id]);
    if ($r === null) {
        return null;
    }
    $s = sm_subject($r['level_code'], $r['subject_code']);
    if ($s === null) {
        return null;
    }
    [, $t] = sm_topic($s, $r['topic_code']);
    $q = ['q' => $r['question'], 'options' => json_decode((string) $r['options'], true) ?: [], 'answer' => (int) $r['answer'], 'explain' => (string) ($r['explanation'] ?? '')];
    return ['q' => $q, 'level' => $r['level_code'], 'subject' => $s, 'topic' => $t ?? ['code' => $r['topic_code'], 'title' => $s['title']], 'difficulty' => $r['difficulty']];
}

/** The learner's sitting this calendar month for an exam (scheduled mocks not counted), or null. */
function ep_month_sitting(array $profile, string $examCode): ?array
{
    return db_one("SELECT id, started_at, status FROM ep_cbt_sessions WHERE learner_id = ? AND exam_code = ? AND scheduled_id IS NULL
                   AND started_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01') ORDER BY started_at DESC LIMIT 1", [$profile['id'], $examCode]);
}

/** The first day the learner may start this exam's mock again (Y-m-d): today, or the 1st of next month. */
function ep_next_allowed(array $profile, string $examCode): string
{
    return ep_month_sitting($profile, $examCode) === null ? gmdate('Y-m-d') : gmdate('Y-m-01', strtotime('first day of next month'));
}

/** The learner's planned date for their next attempt at an exam, or null. */
function ep_plan(array $profile, string $examCode): ?array
{
    return db_one('SELECT planned_for, difficulty FROM ep_mock_plans WHERE learner_id = ? AND exam_code = ?', [$profile['id'], $examCode]);
}

/** Set (or clear, with $date '') the date of the learner's next attempt. @return array{ok:bool, error?:string} */
function ep_plan_set(array $profile, string $examCode, string $date, string $difficulty = 'std'): array
{
    if (ep_exam_row($examCode) === null) {
        return ['ok' => false, 'error' => t('examprep.no_mock')];
    }
    if ($date === '') {
        db_exec('DELETE FROM ep_mock_plans WHERE learner_id = ? AND exam_code = ?', [$profile['id'], $examCode]);
        return ['ok' => true];
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));
    $first = ep_next_allowed($profile, $examCode);
    if ($d === false || $d->format('Y-m-d') !== $date || $date < $first || $date > gmdate('Y-m-d', strtotime('+1 year'))) {
        return ['ok' => false, 'error' => t('examprep.date_invalid', ['date' => format_date($first)])];
    }
    $difficulty = in_array($difficulty, EP_DIFFICULTIES, true) ? $difficulty : 'std';
    db_exec('INSERT INTO ep_mock_plans (learner_id, exam_code, planned_for, difficulty) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE planned_for = VALUES(planned_for), difficulty = VALUES(difficulty)', [$profile['id'], $examCode, $date, $difficulty]);
    return ['ok' => true];
}

/** A stable UUID-shaped id from a name (bank imports stay idempotent across databases). */
function ep_uuid(string $name): string
{
    $h = md5($name);
    return sprintf('%s-%s-5%s-%s-%s', substr($h, 0, 8), substr($h, 8, 4), substr($h, 13, 3), dechex(8 | (hexdec($h[16]) & 3)) . substr($h, 17, 3), substr($h, 20, 12));
}

/** The learner's school year in their category (Primary 1–6, JSS 1–3, SS 1–3, A-Level 1–2) from age, and whether it is terminal. */
function ep_learner_year(array $profile, string $level): array
{
    $age = learner_age($profile);
    [$base, $max] = match ($level) {
        'elementary' => [5, 6], 'middle-school' => [10, 3], 'high-school' => [13, 3], default => [16, 2],
    };
    $year = max(1, min($max, $age - $base));
    return ['year' => $year, 'terminal' => $year >= (EP_TERMINAL_YEAR[$level] ?? $max)];
}

/** School term for a date: Sep–Dec 1, Jan–Apr 2, May–Aug 3. */
function ep_school_term(?int $ts = null): int
{
    $m = (int) gmdate('n', $ts ?? time());
    return $m >= 9 ? 1 : ($m <= 4 ? 2 : 3);
}

/**
 * The end-of-term mock for this learner, or null when they are in a terminal class (they take their external exam's
 * mocks instead) or nothing is ready: ['exam', 'term', 'year', 'sections' => [[level, subject, title, items, topics]], 'items', 'minutes'].
 */
function ep_term_mock(?array $profile, ?int $term = null): ?array
{
    if ($profile === null) {
        return null;
    }
    $level = sm_learner_level($profile);
    $y = ep_learner_year($profile, $level);
    $exam = $y['terminal'] ? null : ep_exam_row('term-' . $level);
    if ($exam === null || ($exam['kind'] ?? '') !== 'term') {
        return null;
    }
    $term = in_array($term, [1, 2, 3], true) ? $term : ep_school_term();   // PL-086: the learner may pick 1st, 2nd or 3rd term
    $stage = sm_stage_for($profile, $level);
    $sections = [];
    foreach (sm_live_subjects()[$level] ?? [] as $code => $title) {
        $s = sm_subject($level, $code);
        $topics = [];
        $pool = 0;
        foreach (sm_diary($s, $stage)[$term] ?? [] as $w) {
            if ($w['kind'] === 'topic' && sm_topic_has_content($w['topic'])) {
                $topics[] = (string) $w['topic']['code'];
                $pool += count($w['topic']['practice']);
            }
        }
        if ($topics !== []) {
            $sections[] = ['level' => $level, 'subject' => $code, 'title' => $title, 'items' => min(EP_TERM_PER_SUBJECT, $pool), 'topics' => $topics];
        }
    }
    if ($sections === []) {
        return null;
    }
    $n = array_sum(array_column($sections, 'items'));
    return ['exam' => $exam, 'term' => $term, 'year' => $y['year'], 'stage' => $stage, 'sections' => $sections, 'items' => $n,
            'minutes' => (int) ceil($n * EP_SECONDS_PER_ITEM / 60)];
}

/** Difficulty levels for the end-of-term mock (bank questions from this term's topics only). */
function ep_term_difficulties(array $tm): array
{
    $topics = array_column($tm['sections'], 'topics', 'subject');
    $counts = ep_bank_counts($tm['sections'], $topics);
    $out = [];
    foreach (EP_DIFFICULTIES as $d) {
        $pool = $d === 'std' ? $tm['items'] : $counts[$d];
        $out[$d] = ['pool' => $pool, 'ready' => $pool >= ($d === 'std' ? 1 : EP_BANK_MIN)];
    }
    return $out;
}

/** Pick questions for a sitting at a difficulty. Sections may carry 'topics' (only those topics count). */
function ep_pick_for(array $sections, string $difficulty): array
{
    if ($difficulty === 'std') {
        $refs = [];
        foreach ($sections as $sec) {
            $pool = [];
            foreach (sm_subject($sec['level'], $sec['subject'])['topics'] as $t) {
                if (sm_topic_has_content($t) && (!isset($sec['topics']) || in_array((string) $t['code'], $sec['topics'], true))) {
                    foreach (array_keys($t['practice']) as $i) {
                        $pool[] = sm_item_ref($sec['level'], $sec['subject'], $t['code'], $i);
                    }
                }
            }
            shuffle($pool);
            $refs = array_merge($refs, array_slice($pool, 0, $sec['items']));
        }
        return $refs;
    }
    $refs = [];
    foreach ($sections as $sec) {
        $refs = array_merge($refs, array_slice(ep_bank_refs($sec['level'], $sec['subject'], $difficulty, $sec['topics'] ?? null), 0, $sec['items']));
    }
    return $refs;
}

/**
 * Import the ExamPrep bank: 'adv' from every StudyMate end-of-topic quiz, 'genius' and 'super-kid' from
 * content/examprep/bank/*.json. Idempotent (source_ref). Returns counts per difficulty.
 */
function ep_bank_import(): array
{
    $rows = [];
    foreach (['elementary', 'middle-school', 'high-school', 'a-level'] as $level) {
        foreach (glob(IQS_ROOT . "/content/studymate/$level/*/subject.json") ?: [] as $f) {
            $s = sm_subject_raw($level, basename(dirname($f)));
            foreach ($s['topics'] ?? [] as $t) {
                foreach ((array) ($t['quiz'] ?? []) as $i => $q) {
                    $rows[] = [$level, $s['subject'], (string) $t['code'], 'adv', $q, "quiz:$level/{$s['subject']}/{$t['code']}#$i"];
                }
            }
        }
    }
    foreach (glob(IQS_ROOT . '/content/examprep/bank/*.json') ?: [] as $f) {
        $b = json_decode((string) file_get_contents($f), true);
        foreach ((array) ($b['banks'] ?? []) as $diff => $items) {
            foreach ((array) $items as $i => $q) {
                $rows[] = [(string) $b['level'], (string) $b['subject'], (string) $q['topic'], (string) $diff, $q, 'bank:' . basename($f, '.json') . "/$diff#$i"];
            }
        }
    }
    $counts = array_fill_keys(EP_DIFFICULTIES, 0);
    db_tx(function () use ($rows, &$counts): void {
        foreach ($rows as [$level, $subject, $topic, $diff, $q, $ref]) {
            if (!in_array($diff, ['adv', 'genius', 'super-kid'], true) || !isset($q['q'], $q['options'], $q['answer'])) {
                continue;
            }
            db_exec('INSERT INTO ep_items (id, level_code, subject_code, topic_code, difficulty, question, options, answer, explanation, source_ref)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE level_code = VALUES(level_code), subject_code = VALUES(subject_code), topic_code = VALUES(topic_code), difficulty = VALUES(difficulty),
                       question = VALUES(question), options = VALUES(options), answer = VALUES(answer), explanation = VALUES(explanation), active = 1',
                [ep_uuid('ep-item:' . $ref), $level, $subject, $topic, $diff, (string) $q['q'], json_encode(array_values($q['options']), JSON_UNESCAPED_UNICODE),
                 (int) $q['answer'], (string) ($q['explain'] ?? ''), $ref]);
            $counts[$diff]++;
        }
    });
    return $counts;
}

/* ------------------------------------------------------------------------------------------------------------------
 * PL-086: exam overview (key concepts, formulas, subtopics, practicals, key points per exam subject), sample questions,
 * performance (mine, the platform's best and average, and the real exam's last official results), and a choice of term
 * for the end-of-term mock.
 * ---------------------------------------------------------------------------------------------------------------- */

/** Curated overview extras for a subject (content/examprep/overview/<level>/<subject>.json): formulas, practicals, tips. */
function ep_overview_extras(string $level, string $subject): array
{
    $file = IQS_ROOT . '/content/examprep/overview/' . basename($level) . '/' . basename($subject) . '.json';
    $d = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    return ['formulas' => (array) ($d['formulas'] ?? []), 'practicals' => (array) ($d['practicals'] ?? []), 'tips' => (array) ($d['tips'] ?? []), 'curated' => is_array($d)];
}

/**
 * Everything needed for one exam subject, from its StudyMate lessons plus the curated extras: subtopics (each topic with
 * its lesson parts), key concepts (each topic's big idea), formulas and rules (curated, plus lesson key points that are
 * formulas), practicals and key points. Null when the subject does not prepare for this exam.
 */
function ep_overview(array $exam, string $subject): ?array
{
    $sub = null;
    foreach (ep_mock_subjects($exam) as $s) {
        if ($s['subject'] === $subject) {
            $sub = $s;
        }
    }
    $data = $sub ? sm_subject($sub['level'], $subject) : null;
    if ($data === null) {
        return null;
    }
    $topics = [];
    $rules = [];
    foreach ($data['topics'] as $t) {
        $l = (array) ($t['lesson'] ?? []);
        $topics[] = ['code' => (string) $t['code'], 'title' => (string) $t['title'], 'summary' => (string) ($t['summary'] ?? ''),
                     'parts' => array_values(array_map(fn ($x) => (string) $x['heading'], (array) ($l['sections'] ?? []))),
                     'idea' => (string) ($l['intro'] ?? ''), 'key_points' => array_values(array_map('strval', (array) ($l['key_points'] ?? []))),
                     'ready' => sm_topic_has_content($t)];
        foreach ((array) ($l['key_points'] ?? []) as $kp) {
            if (preg_match('/[=≤≥×÷√²³]/u', (string) $kp) === 1) {
                $rules[] = ['topic' => (string) $t['title'], 'rule' => (string) $kp];
            }
        }
    }
    $extras = ep_overview_extras($sub['level'], $subject);
    return ['level' => $sub['level'], 'subject' => $subject, 'title' => $sub['title'], 'summary' => (string) ($data['summary'] ?? ''),
            'outcomes' => (array) ($data['outcomes'] ?? []), 'topics' => $topics, 'rules' => $rules] + $extras;
}

/**
 * Sample questions for an exam subject: one IQSkool practice question from each of up to $n topics spread across the
 * course, always the same ones (so the page is stable), with the answer and explanation for a reveal.
 * @return list<array{topic:string, q:string, options:list<string>, answer:int, explain:string}>
 */
function ep_samples(string $level, string $subject, int $n = 6): array
{
    $ready = array_values(array_filter(sm_subject($level, $subject)['topics'] ?? [], 'sm_topic_has_content'));
    if ($ready === []) {
        return [];
    }
    $step = max(1, intdiv(count($ready), $n));
    $out = [];
    for ($i = 0; $i < count($ready) && count($out) < $n; $i += $step) {
        $t = $ready[$i];
        $q = $t['practice'][count($out) % count($t['practice'])];
        $out[] = ['topic' => (string) $t['title'], 'q' => (string) $q['q'], 'options' => array_values(array_map('strval', $q['options'])),
                  'answer' => (int) $q['answer'], 'explain' => (string) ($q['explain'] ?? '')];
    }
    return $out;
}

/** The learner's own results in an exam: finished sittings, best, average and last score (null when none). */
function ep_my_stats(array $profile, string $examCode): ?array
{
    $r = db_one("SELECT COUNT(*) AS n, MAX(pct) AS best, AVG(pct) AS avg FROM ep_cbt_sessions WHERE learner_id = ? AND exam_code = ? AND status <> 'in_progress' AND pct IS NOT NULL",
        [$profile['id'], $examCode]);
    if ((int) ($r['n'] ?? 0) === 0) {
        return null;
    }
    $last = db_one("SELECT pct, submitted_at FROM ep_cbt_sessions WHERE learner_id = ? AND exam_code = ? AND status <> 'in_progress' AND pct IS NOT NULL ORDER BY started_at DESC LIMIT 1",
        [$profile['id'], $examCode]);
    return ['sittings' => (int) $r['n'], 'best' => (int) $r['best'], 'avg' => (int) round((float) $r['avg']), 'last' => (int) $last['pct']];
}

/** Minimum finished sittings before platform-wide figures are shown (fewer would say little and could point to a person). */
const EP_PLATFORM_MIN = 5;

/** Best and average score on IQSkool for an exam, across all learners (anonymous totals), or null under EP_PLATFORM_MIN sittings. */
function ep_platform_stats(string $examCode): ?array
{
    $r = db_one("SELECT COUNT(*) AS n, COUNT(DISTINCT learner_id) AS learners, MAX(pct) AS best, AVG(pct) AS avg FROM ep_cbt_sessions
                 WHERE exam_code = ? AND status <> 'in_progress' AND pct IS NOT NULL", [$examCode]);
    if ((int) ($r['n'] ?? 0) < EP_PLATFORM_MIN) {
        return null;
    }
    return ['sittings' => (int) $r['n'], 'learners' => (int) $r['learners'], 'best' => (int) $r['best'], 'avg' => (int) round((float) $r['avg'])];
}

/** The real exam's official results (content/examprep/real-results.json), newest first; empty when none are recorded. */
function ep_real_results(string $examCode): array
{
    static $all = null;
    $all ??= json_decode((string) @file_get_contents(IQS_ROOT . '/content/examprep/real-results.json'), true) ?: [];
    $rows = array_values(array_filter((array) ($all[$examCode] ?? []), fn ($r) => is_array($r) && isset($r['year'], $r['pct'], $r['metric'], $r['source'], $r['url'])));
    usort($rows, fn ($a, $b) => $b['year'] <=> $a['year']);
    return $rows;
}
