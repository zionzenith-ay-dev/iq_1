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
                    WHERE e.active = 1 ORDER BY e.sort_order');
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
    $short = strtolower(trim((string) preg_replace('/\s*\(.*$/', '', (string) $exam['name'])));
    foreach (sm_live_subjects()[$exam['level_code']] ?? [] as $code => $title) {
        foreach (sm_subject($exam['level_code'], $code)['exams'] ?? [] as $label) {
            if ($short !== '' && str_starts_with(strtolower((string) $label), $short)) {
                $out[] = ['level' => $exam['level_code'], 'subject' => $code, 'title' => $title];
                break;
            }
        }
    }
    return $out;
}

/** What a mock for this exam contains, or null when no subject with lessons prepares for it yet. */
function ep_blueprint(array $exam): ?array
{
    $subjects = ep_mock_subjects($exam);
    if ($subjects === []) {
        return null;
    }
    $sections = [];
    foreach ($subjects as $s) {
        $pool = 0;
        foreach (sm_subject($s['level'], $s['subject'])['topics'] as $t) {
            $pool += sm_topic_has_content($t) ? count($t['practice']) : 0;
        }
        $sections[] = $s + ['items' => min(EP_ITEMS_PER_SUBJECT, $pool)];
    }
    $n = array_sum(array_column($sections, 'items'));
    return ['sections' => $sections, 'items' => $n, 'minutes' => (int) ceil($n * EP_SECONDS_PER_ITEM / 60)];
}

/** A question from its reference ("<level>/<subject>/<topic>#<index>"), with its subject and topic, or null. */
function ep_item(string $ref): ?array
{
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

/** Start a mock, or resume the sitting already in progress for this exam. @return array{ok:bool, error?:string, id?:string} */
function ep_cbt_start(?array $profile, string $examCode): array
{
    $exam = examprep_exam($examCode);
    $bp = $exam ? ep_blueprint($exam) : null;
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
    $refs = ep_pick_items($bp);
    $id = uuid7();
    db_exec('INSERT INTO ep_cbt_sessions (id, org_id, learner_id, exam_code, item_refs, minutes, deadline_at, total) VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(UTC_TIMESTAMP(3), INTERVAL ? MINUTE), ?)',
        [$id, $profile['org_id'], $profile['id'], $examCode, json_encode($refs), $bp['minutes'], $bp['minutes'], count($refs)]);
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
    $s['exam'] = examprep_exam($s['exam_code']);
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
