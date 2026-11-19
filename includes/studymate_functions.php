<?php
/**
 * IQSkool — StudyMate for learners: subjects by level, topic lessons with worked examples, practice sets with hints
 * and explanations, and topic progress (lesson read, best score, mastered at ≥ 80%).
 * Content lives in content/studymate/<level>/<subject>/subject.json ("full" subjects have lessons and practice for
 * every topic; "outline" subjects list their topics, outcomes and exams until lessons are published).
 * Plans: Free opens the first topic of every subject (taster); Pro, Elite and Genius open every topic.
 * Progress: sm_topic_progress; every lesson and practice answer is also logged to an_learning_events for reports.
 * Spec: docs/ARCHITECTURE.md §8.1 · docs/billing.md §1 · content/studymate/
 */
declare(strict_types=1);

const SM_MASTERY_PCT = 80;
const SM_BAND_LEVEL = ['little' => 'elementary', 'junior' => 'elementary', 'teen' => 'middle-school', 'senior' => 'high-school'];

/** The StudyMate level for a learner's age band. */
function sm_level_for_band(?string $band): string
{
    return SM_BAND_LEVEL[$band ?? ''] ?? 'elementary';
}

/** A subject's content (subject.json), or null. Level and subject codes are validated against the catalogue. */
function sm_subject(string $level, string $subject): ?array
{
    static $cache = [];
    if (!preg_match('/^[a-z-]{2,40}$/', $level) || !preg_match('/^[a-z-]{2,40}$/', $subject)) {
        return null;
    }
    $key = "$level/$subject";
    if (!array_key_exists($key, $cache)) {
        $file = IQS_ROOT . "/content/studymate/$level/$subject/subject.json";
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $cache[$key] = is_array($data) && ($data['level'] ?? '') === $level && ($data['subject'] ?? '') === $subject ? $data : null;
    }
    return $cache[$key];
}

/** Subjects for a level (catalogue order) merged with their content summary. */
function sm_subjects(string $level): array
{
    $out = [];
    foreach (db_all('SELECT code, name FROM cur_subjects WHERE level_code = ? AND active = 1 ORDER BY sort_order, name', [$level]) as $row) {
        $s = sm_subject($level, $row['code']);
        $out[] = ['code' => $row['code'], 'name' => $row['name'], 'status' => $s['status'] ?? 'outline', 'summary' => $s['summary'] ?? '',
                  'topics' => count($s['topics'] ?? []), 'exams' => $s['exams'] ?? []];
    }
    return $out;
}

/** [index, topic] for a topic code, or [null, null]. */
function sm_topic(array $subject, string $code): array
{
    foreach ($subject['topics'] as $i => $t) {
        if ($t['code'] === $code) {
            return [$i, $t];
        }
    }
    return [null, null];
}

function sm_topic_has_content(array $topic): bool
{
    return isset($topic['lesson'], $topic['practice']) && $topic['practice'] !== [];
}

/** Can this learner open the topic at this index? Free = first topic only. */
function sm_can_open(?array $profile, int $index): bool
{
    return $index === 0 || learner_has_tier($profile['id'] ?? null, 'pro');
}

/** Progress rows for one subject keyed by topic code. */
function sm_progress(string $learnerId, string $level, string $subject): array
{
    return array_column(db_all('SELECT * FROM sm_topic_progress WHERE learner_id = ? AND level_code = ? AND subject_code = ?', [$learnerId, $level, $subject]), null, 'topic_code');
}

/** Per-subject progress for a learner: level/subject => [topics_started, lessons, mastered, best_avg, updated_at]. */
function sm_progress_summary(string $learnerId): array
{
    $out = [];
    foreach (db_all('SELECT level_code, subject_code, COUNT(*) AS started, SUM(lesson_done_at IS NOT NULL) AS lessons, SUM(mastered_at IS NOT NULL) AS mastered,
                            AVG(best_pct) AS best_avg, MAX(updated_at) AS updated_at
                     FROM sm_topic_progress WHERE learner_id = ? GROUP BY level_code, subject_code ORDER BY MAX(updated_at) DESC', [$learnerId]) as $r) {
        $out[$r['level_code'] . '/' . $r['subject_code']] = ['level' => $r['level_code'], 'subject' => $r['subject_code'], 'started' => (int) $r['started'],
            'lessons' => (int) $r['lessons'], 'mastered' => (int) $r['mastered'], 'best_avg' => $r['best_avg'] === null ? null : (int) round((float) $r['best_avg']),
            'updated_at' => $r['updated_at']];
    }
    return $out;
}

/** Mastered-topic percentage of a subject (0–100). */
function sm_subject_pct(array $subject, array $progress): int
{
    $n = count($subject['topics']);
    $m = count(array_filter($progress, fn ($p) => $p['mastered_at'] !== null));
    return $n ? (int) round(100 * $m / $n) : 0;
}

/** The next thing to do in a subject: first topic (that the learner can open) not yet mastered. */
function sm_next_step(array $subject, array $progress, ?array $profile): ?array
{
    foreach ($subject['topics'] as $i => $t) {
        if (!sm_topic_has_content($t) || !sm_can_open($profile, $i)) {
            continue;
        }
        $p = $progress[$t['code']] ?? null;
        if ($p === null || $p['lesson_done_at'] === null) {
            return ['action' => 'lesson', 'index' => $i, 'topic' => $t];
        }
        if ($p['mastered_at'] === null) {
            return ['action' => 'practice', 'index' => $i, 'topic' => $t];
        }
    }
    return null;
}

/** The most recent subject the learner worked on, with its next step (for "continue where you left off"). */
function sm_continue(array $profile): ?array
{
    foreach (sm_progress_summary($profile['id']) as $row) {
        $s = sm_subject($row['level'], $row['subject']);
        if ($s === null) {
            continue;
        }
        $next = sm_next_step($s, sm_progress($profile['id'], $row['level'], $row['subject']), $profile);
        if ($next !== null) {
            return ['subject' => $s, 'next' => $next];
        }
    }
    return null;
}

function sm_url(string $page, string $level, string $subject, ?string $topic = null): string
{
    return '/learn/studymate/' . $page . '?level=' . rawurlencode($level) . '&subject=' . rawurlencode($subject) . ($topic !== null ? '&topic=' . rawurlencode($topic) : '');
}

/** Log one learning event for reports (pseudonymous: pseudo_id, band, org only). */
function learning_event(array $profile, string $module, string $verb, string $objectType, string $objectId, ?bool $success = null, ?float $score = null, int $durationMs = 0, array $props = []): void
{
    db_exec('INSERT INTO an_learning_events (id, event_time, org_id, subject_pseudo_id, band, country, module, verb, object_type, object_id, success, score, duration_ms, props)
             VALUES (?, CURRENT_TIMESTAMP(3), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [uuid7(), $profile['org_id'], $profile['pseudo_id'], $profile['band'], 'NG', $module, $verb, $objectType, substr($objectId, 0, 60),
         $success === null ? null : (int) $success, $score, $durationMs, json_encode($props, JSON_UNESCAPED_UNICODE)]);
}

/** Resolve level/subject/topic for an action, checking content and plan. @return array{ok:bool, error?:string, subject?:array, index?:int, topic?:array} */
function sm_resolve(?array $profile, string $level, string $subject, string $topic): array
{
    $s = sm_subject($level, $subject);
    [$i, $t] = $s ? sm_topic($s, $topic) : [null, null];
    if ($profile === null) {
        return ['ok' => false, 'error' => t('learner.no_profile')];
    }
    if ($s === null || $t === null || !sm_topic_has_content($t)) {
        return ['ok' => false, 'error' => t('learner.topic_missing')];
    }
    if (!can(current_user(), 'studymate.topic', ['learner' => $profile['id'], 'index' => $i])) {
        return ['ok' => false, 'error' => t(authz_has_consent($profile) ? 'learner.topic_locked' : 'learner.no_consent')];
    }
    return ['ok' => true, 'subject' => $s, 'index' => $i, 'topic' => $t];
}

/** Mark a topic's lesson as read. */
function sm_complete_lesson(?array $profile, string $level, string $subject, string $topic): array
{
    $r = sm_resolve($profile, $level, $subject, $topic);
    if (!$r['ok']) {
        return $r;
    }
    $n = db_exec('INSERT INTO sm_topic_progress (learner_id, org_id, level_code, subject_code, topic_code, lesson_done_at) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP(3))
                  ON DUPLICATE KEY UPDATE lesson_done_at = COALESCE(lesson_done_at, VALUES(lesson_done_at))',
        [$profile['id'], $profile['org_id'], $level, $subject, $topic]);
    if ($n === 1) {   // first time only (an update of an existing row reports 2 or 0)
        learning_event($profile, 'studymate', 'completed', 'lesson', "$subject:$topic", true, null, (int) $r['topic']['minutes'] * 60000,
            ['subject' => $subject, 'level' => $level, 'title' => $r['topic']['title']]);
    }
    return ['ok' => true];
}

/**
 * Mark a practice set. Every answer is logged (for accuracy in reports); ≥ 80% masters the topic.
 * @return array{ok:bool, error?:string, correct?:int, total?:int, pct?:int, mastered?:bool, newly_mastered?:bool, results?:array}
 */
function sm_submit_practice(?array $profile, string $level, string $subject, string $topic, array $answers): array
{
    $r = sm_resolve($profile, $level, $subject, $topic);
    if (!$r['ok']) {
        return $r;
    }
    $items = $r['topic']['practice'];
    $answered = array_filter($answers, fn ($a) => $a !== '' && $a !== null);
    if (count($answered) < count($items)) {
        return ['ok' => false, 'error' => t('learner.answer_all')];
    }
    $results = [];
    $correct = 0;
    foreach ($items as $i => $q) {
        $given = (int) $answers[$i];
        $ok = $given === (int) $q['answer'];
        $correct += $ok ? 1 : 0;
        $results[$i] = ['given' => $given, 'correct' => $ok];
    }
    $pct = (int) round(100 * $correct / count($items));
    $mastered = $pct >= SM_MASTERY_PCT;
    $before = db_one('SELECT mastered_at FROM sm_topic_progress WHERE learner_id = ? AND level_code = ? AND subject_code = ? AND topic_code = ?', [$profile['id'], $level, $subject, $topic]);
    $newly = $mastered && ($before === null || $before['mastered_at'] === null);
    db_tx(function () use ($profile, $level, $subject, $topic, $pct, $mastered, $items, $results, $newly, $r): void {
        db_exec('INSERT INTO sm_topic_progress (learner_id, org_id, level_code, subject_code, topic_code, attempts, best_pct, last_pct, mastered_at)
                 VALUES (?, ?, ?, ?, ?, 1, ?, ?, ' . ($mastered ? 'CURRENT_TIMESTAMP(3)' : 'NULL') . ')
                 ON DUPLICATE KEY UPDATE attempts = attempts + 1, best_pct = GREATEST(COALESCE(best_pct, 0), VALUES(best_pct)), last_pct = VALUES(last_pct),
                                         mastered_at = COALESCE(mastered_at, VALUES(mastered_at))',
            [$profile['id'], $profile['org_id'], $level, $subject, $topic, $pct, $pct]);
        foreach ($items as $i => $q) {
            learning_event($profile, 'studymate', 'attempted', 'item', "$subject:$topic:$i", $results[$i]['correct'], null, 45000, ['subject' => $subject, 'level' => $level]);
        }
        if ($newly) {
            learning_event($profile, 'studymate', 'mastered', 'topic', "$subject:$topic", true, (float) $pct, 0, ['subject' => $subject, 'level' => $level, 'title' => $r['topic']['title']]);
        }
    });
    return ['ok' => true, 'correct' => $correct, 'total' => count($items), 'pct' => $pct, 'mastered' => $mastered, 'newly_mastered' => $newly, 'results' => $results];
}

/** Check every subject.json: structure, answer indexes, at least 5 practice items per full topic. Returns problems. */
function sm_validate_content(): array
{
    $problems = [];
    foreach (glob(IQS_ROOT . '/content/studymate/*/*/subject.json') ?: [] as $file) {
        $d = json_decode((string) file_get_contents($file), true);
        $name = basename(dirname($file, 2)) . '/' . basename(dirname($file));
        if (!is_array($d) || !isset($d['title'], $d['summary'], $d['outcomes'], $d['topics'], $d['status'])) {
            $problems[] = "$name: missing title, summary, outcomes, topics or status";
            continue;
        }
        if ($d['topics'] === [] || count($d['outcomes']) < 2) {
            $problems[] = "$name: needs topics and at least 2 outcomes";
        }
        $codes = array_column($d['topics'], 'code');
        if (count($codes) !== count(array_unique($codes))) {
            $problems[] = "$name: duplicate topic codes";
        }
        foreach ($d['topics'] as $t) {
            if (mb_strlen((string) ($t['summary'] ?? '')) < 20 || empty($t['minutes'])) {
                $problems[] = "$name/{$t['code']}: every topic needs a description and minutes";
            }
            if ($d['status'] === 'full' && !sm_topic_has_content($t)) {
                $problems[] = "$name/{$t['code']}: full subject topic without lesson and practice";
            }
            foreach ($t['practice'] ?? [] as $i => $q) {
                if (!isset($q['q'], $q['options'], $q['answer'], $q['hint'], $q['explain']) || !isset($q['options'][$q['answer']])) {
                    $problems[] = "$name/{$t['code']}#$i: practice item incomplete or answer out of range";
                }
            }
            if (sm_topic_has_content($t) && count($t['practice']) < 5) {
                $problems[] = "$name/{$t['code']}: fewer than 5 practice items";
            }
        }
    }
    return $problems;
}

/** Checkout link for a plan upgrade when the signed-in learner may pay (an adult learner on their own profile), else null. */
function learner_upgrade_url(array $user, ?array $profile, string $tier): ?string
{
    if ($profile === null || !empty($user['is_child']) || $profile['user_id'] !== $user['id']
        || auth_age((int) $profile['birth_year'], (int) $profile['birth_month']) < (int) config('auth.adult_age')) {
        return null;
    }
    return '/checkout?type=plan&code=plan.' . rawurlencode($tier) . '&months=3&learner[]=' . rawurlencode($profile['id']);
}

/** Learner's age now (for course recommendations). */
function learner_age(array $profile): int
{
    return auth_age((int) $profile['birth_year'], (int) $profile['birth_month']);
}

/** Number of topics a learner has mastered (all subjects). */
function sm_mastered_count(string $learnerId): int
{
    return (int) (db_one('SELECT COUNT(*) AS n FROM sm_topic_progress WHERE learner_id = ? AND mastered_at IS NOT NULL', [$learnerId])['n'] ?? 0);
}

/** Topics to practise next: not yet mastered first, then most recent. */
function sm_practice_queue(string $learnerId, int $limit = 12): array
{
    return db_all('SELECT * FROM sm_topic_progress WHERE learner_id = ? ORDER BY mastered_at IS NOT NULL, updated_at DESC LIMIT ' . max(1, $limit), [$learnerId]);
}
