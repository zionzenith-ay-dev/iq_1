<?php
/**
 * IQSkool — StudyMate for learners: subjects by level, topic lessons with worked examples, practice sets with hints
 * and explanations, and topic progress (lesson read, best score, mastered at ≥ 80%).
 * Content lives in content/studymate/<level>/<subject>/subject.json ("full" subjects have lessons and practice for
 * every topic; "outline" subjects list their topics, outcomes and exams until lessons are published).
 * Plans: Free opens the first topic of every subject (taster); Pro, Elite and Genius open every topic.
 * Progress: sm_topic_progress; every lesson and practice answer is also logged to an_learning_events for reports.
 * Placement test, roadmaps and spaced review (step 1.2): sm_roadmaps, sm_roadmap_steps, sm_practice_sessions, sm_attempts and
 * sm_srs_cards (Leitner boxes) — topic-level until the skill graph arrives (step 1.1).
 * Class groups (Elementary only): every topic has a "stage" (Primary 1–2, 3–4, 5–6) and topics are ordered by group.
 * A gap check for a group tests it and the groups before it; its roadmap closes earlier gaps first (sm_roadmap_build).
 * Spec: docs/ARCHITECTURE.md §8.1 · docs/billing.md §1 · content/studymate/
 */
declare(strict_types=1);

const SM_MASTERY_PCT = 80;
const SM_SRS_DAYS = [1 => 1, 2 => 3, 3 => 7, 4 => 14, 5 => 30];   // Leitner box => days until the card is due again
const SM_DIAGNOSTIC_MAX = 12;                                   // placement test: one question per lesson topic, at most this many
const SM_REVIEW_SET = 10;
const SM_BAND_LEVEL = ['little' => 'elementary', 'junior' => 'elementary', 'teen' => 'middle-school', 'senior' => 'high-school'];
const SM_STAGES = ['elementary' => ['p1-2', 'p3-4', 'p5-6']];   // class groups, youngest first
const SM_GAP_EARLIER = 3;                                        // gap check: questions from each earlier class group
const SM_ROUND = 5;                                              // practice is answered in rounds of this many questions
const SM_QUIZ_SIZE = [8, 10];                                    // end-of-topic quiz: at least 8, at most 10 questions

/** The class groups of a level (Elementary: Primary 1–2, 3–4, 5–6), or [] for levels taught as one block. */
function sm_stages(string $level): array
{
    return SM_STAGES[$level] ?? [];
}

/** A class group's name for learners ("Primary 1–2"). */
function sm_stage_label(string $stage): string
{
    return t('learner.stage_' . str_replace('-', '_', $stage));
}

/** The class group for an age: Primary 1 starts at about 6, so up to 7 is Primary 1–2, 8–9 is 3–4, and 10+ is 5–6. */
function sm_stage_for_age(int $age): string
{
    return $age <= 7 ? 'p1-2' : ($age <= 9 ? 'p3-4' : 'p5-6');
}

/** The learner's own class group in a level, or null (no learner, or a level without class groups). */
function sm_stage_for(?array $profile, string $level): ?string
{
    return $profile !== null && sm_stages($level) !== [] ? sm_stage_for_age(learner_age($profile)) : null;
}

/** A valid class group of the level from user input, or null. */
function sm_stage_param(string $level, ?string $stage): ?string
{
    return in_array($stage, sm_stages($level), true) ? $stage : null;
}

/** Topics grouped by class group: stage => [index => topic]. A level without class groups gives one group keyed ''. */
function sm_topics_by_stage(array $subject): array
{
    $out = [];
    foreach ($subject['topics'] as $i => $t) {
        $out[$t['stage'] ?? ''][$i] = $t;
    }
    return $out;
}

/** Is the topic at this index the first of its class group? (The Free taster opens the first topic of each group.) */
function sm_first_of_stage(array $subject, int $index): bool
{
    $stage = $subject['topics'][$index]['stage'] ?? null;
    return $stage !== null && ($index === 0 || ($subject['topics'][$index - 1]['stage'] ?? null) !== $stage);
}

/** The StudyMate level for a learner's age band. */
function sm_level_for_band(?string $band): string
{
    return SM_BAND_LEVEL[$band ?? ''] ?? 'elementary';
}

/** StudyMate class categories in order, with the usual ages for each (the pricing page's "Plan for" menus, PL-075). */
const SM_LEVEL_AGES = ['elementary' => [5, 10], 'middle-school' => [11, 13], 'high-school' => [14, 16], 'a-level' => [17, 19]];

/** The class category for a student's age (a 17-year-old is in A-level; under 5 counts as Elementary). */
function sm_level_for_age(int $age): string
{
    foreach (SM_LEVEL_AGES as $level => [, $max]) {
        if ($age <= $max) {
            return $level;
        }
    }
    return 'a-level';
}

/** A valid class category from user input, or null. */
function sm_level_param(mixed $level): ?string
{
    return is_string($level) && isset(SM_LEVEL_AGES[$level]) ? $level : null;
}

/**
 * The class category the learner's StudyMate is for (PL-075): the one chosen when the plan was bought (kept on the
 * profile as studymate_level), else the one for the age band. The learner dashboard shows only this category.
 */
function sm_learner_level(?array $profile): string
{
    return sm_level_param($profile['studymate_level'] ?? null) ?? sm_level_for_band($profile['band'] ?? null);
}

/**
 * May this learner open StudyMate content in $level? Only their own class category (other categories are shown locked),
 * unless their plan opens every category (PL-083: the Super plan, Elementary 1 to A-Level).
 */
function sm_level_open(?array $profile, string $level): bool
{
    if ($profile === null || $level === sm_learner_level($profile)) {
        return true;
    }
    return sm_all_levels_open($profile);
}

/** Does the learner's plan open every StudyMate class category (Super)? Remembered for the request. */
function sm_all_levels_open(?array $profile): bool
{
    static $seen = [];
    $id = is_string($profile['id'] ?? null) ? $profile['id'] : null;
    if ($id === null) {
        return false;
    }
    return $seen[$id] ??= (bool) site_safe(fn () => learner_plan($id)['all_levels'] ?? false, false);
}

/** Set a learner's class category (from checkout or the parent's child page). False for an unknown category. */
function sm_set_learner_level(string $learnerId, ?string $level): bool
{
    if ($level !== null && sm_level_param($level) === null) {
        return false;
    }
    db_exec('UPDATE prf_learner_profiles SET studymate_level = ? WHERE id = ?', [$level, $learnerId]);
    return true;
}

/** A subject's content (subject.json), or null. Level and subject codes are validated against the catalogue. */
/** A subject as learners see it: the reviewed JSON plus lessons and questions published in the authoring studio. */
function sm_subject(string $level, string $subject): ?array
{
    static $cache = [];
    $key = "$level/$subject";
    if (!array_key_exists($key, $cache)) {
        $raw = sm_subject_raw($level, $subject);
        $cache[$key] = $raw === null ? null : cur_apply_settings(cnt_overlay_subject($raw));
    }
    return $cache[$key];
}

/** A subject exactly as reviewed in content/studymate/<level>/<subject>/subject.json (no studio content). */
function sm_subject_raw(string $level, string $subject): ?array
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

/** Does the topic have an end-of-topic quiz (its own questions, never the practice ones)? */
function sm_topic_has_quiz(array $topic): bool
{
    return sm_topic_has_content($topic) && count((array) ($topic['quiz'] ?? [])) >= SM_QUIZ_SIZE[0];
}

/** How many practice rounds (of SM_ROUND questions) a topic has. */
function sm_practice_rounds(array $topic): int
{
    return max(1, (int) ceil(count((array) ($topic['practice'] ?? [])) / SM_ROUND));
}

/** The practice questions of one round (1-based), keyed by their index in the topic's practice list. */
function sm_round_items(array $topic, int $round): array
{
    $round = max(1, min($round, sm_practice_rounds($topic)));
    return array_slice((array) $topic['practice'], ($round - 1) * SM_ROUND, SM_ROUND, true);
}

/**
 * Can this learner open the topic at this index (lesson, practice, quiz)? PL-079: the Free plan is an onboarding plan
 * with the curriculum and subject outlines only (the diary and topic list, no activities); Pro and above open every topic.
 * $index and $subject stay in the signature for callers.
 */
function sm_can_open(?array $profile, int $index, ?array $subject = null): bool
{
    return learner_has_tier($profile['id'] ?? null, 'pro');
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
        if (!sm_topic_has_content($t) || !sm_can_open($profile, $i, $subject) || !sm_order_ok($subject, $i, $progress)) {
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
    if (!sm_level_open($profile, $level)) {   // only the learner's own class category (PL-075)
        return ['ok' => false, 'error' => t('learner.level_locked', ['level' => curriculum_level($level)['name'] ?? $level])];
    }
    if (!can(current_user(), 'studymate.topic', ['learner' => $profile['id'], 'index' => $i, 'subject' => $s])) {
        return ['ok' => false, 'error' => t(authz_has_consent($profile) ? 'learner.topic_locked' : 'learner.no_consent')];
    }
    $b = sm_order_blocker($s, $i, sm_progress((string) $profile['id'], $level, $subject));
    if ($b !== null) {   // strict diary order: read the earlier lessons first
        return ['ok' => false, 'error' => t('learner.diary_order_locked', ['topic' => $b['topic']['title'], 'term' => $b['term'], 'week' => $b['week']]),
                'blocker' => $b, 'subject' => $s];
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
function sm_submit_practice(?array $profile, string $level, string $subject, string $topic, array $answers, ?string $clientId = null, ?int $round = null): array
{
    $r = sm_resolve($profile, $level, $subject, $topic);
    if (!$r['ok']) {
        return $r;
    }
    $answered = array_filter($answers, fn ($a) => $a !== '' && $a !== null);
    if ($round === null && count($answered) >= count($r['topic']['practice'])) {
        $items = $r['topic']['practice'];   // the whole set (offline sync and older forms)
    } else {
        $round ??= $answered === [] ? 1 : intdiv((int) min(array_keys($answered)), SM_ROUND) + 1;
        $items = sm_round_items($r['topic'], $round);
    }
    if (count(array_intersect_key($answered, $items)) < count($items)) {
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
    db_tx(function () use ($profile, $level, $subject, $topic, $pct, $mastered, $items, $results, $newly, $r, $clientId): void {
        db_exec('INSERT INTO sm_topic_progress (learner_id, org_id, level_code, subject_code, topic_code, attempts, best_pct, last_pct, mastered_at)
                 VALUES (?, ?, ?, ?, ?, 1, ?, ?, ' . ($mastered ? 'CURRENT_TIMESTAMP(3)' : 'NULL') . ')
                 ON DUPLICATE KEY UPDATE attempts = attempts + 1, best_pct = GREATEST(COALESCE(best_pct, 0), VALUES(best_pct)), last_pct = VALUES(last_pct),
                                         mastered_at = COALESCE(mastered_at, VALUES(mastered_at))',
            [$profile['id'], $profile['org_id'], $level, $subject, $topic, $pct, $pct]);
        $answers = [];
        foreach ($items as $i => $q) {
            learning_event($profile, 'studymate', 'attempted', 'item', "$subject:$topic:$i", $results[$i]['correct'], null, 45000, ['subject' => $subject, 'level' => $level]);
            $answers[] = ['level' => $level, 'subject' => $subject, 'topic' => $topic, 'index' => $i, 'given' => $results[$i]['given'], 'correct' => $results[$i]['correct']];
        }
        sm_record_answers($profile, 'practice', $answers, ['level' => $level, 'subject' => $subject, 'topic' => $topic, 'client_id' => $clientId]);
        if ($newly) {
            learning_event($profile, 'studymate', 'mastered', 'topic', "$subject:$topic", true, (float) $pct, 0, ['subject' => $subject, 'level' => $level, 'title' => $r['topic']['title']]);
        }
    });
    class_assignment_record($profile, 'studymate', "$level/$subject/$topic", $pct, $mastered);
    return ['ok' => true, 'correct' => $correct, 'total' => count($items), 'pct' => $pct, 'mastered' => $mastered, 'newly_mastered' => $newly, 'results' => $results,
        'round' => $round];
}

/**
 * Mark an end-of-topic quiz: its own questions, no hints, every question answered. 80% or more passes; the best and last
 * score are kept per learner and topic (sm_quiz_results) and each answer is a learning event.
 */
function sm_submit_quiz(?array $profile, string $level, string $subject, string $topic, array $answers): array
{
    $r = sm_resolve($profile, $level, $subject, $topic);
    if (!$r['ok']) {
        return $r;
    }
    if (!sm_topic_has_quiz($r['topic'])) {
        return ['ok' => false, 'error' => t('learner.quiz_none')];
    }
    $items = $r['topic']['quiz'];
    $answered = array_filter($answers, fn ($a) => $a !== '' && $a !== null);
    if (count(array_intersect_key($answered, $items)) < count($items)) {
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
    $passed = $pct >= SM_MASTERY_PCT;
    db_tx(function () use ($profile, $level, $subject, $topic, $pct, $passed, $items, $results, $r): void {
        db_exec('INSERT INTO sm_quiz_results (learner_id, level_code, subject_code, topic_code, org_id, attempts, best_pct, last_pct, passed_at)
                 VALUES (?, ?, ?, ?, ?, 1, ?, ?, ' . ($passed ? 'CURRENT_TIMESTAMP(3)' : 'NULL') . ')
                 ON DUPLICATE KEY UPDATE attempts = attempts + 1, best_pct = GREATEST(best_pct, VALUES(best_pct)), last_pct = VALUES(last_pct),
                                         passed_at = COALESCE(passed_at, VALUES(passed_at))',
            [$profile['id'], $level, $subject, $topic, $profile['org_id'], $pct, $pct]);
        foreach ($items as $i => $q) {
            learning_event($profile, 'studymate', 'attempted', 'quiz_item', "$subject:$topic:quiz:$i", $results[$i]['correct'], null, 45000, ['subject' => $subject, 'level' => $level]);
        }
        learning_event($profile, 'studymate', 'completed', 'quiz', "$subject:$topic", $passed, (float) $pct, 0, ['subject' => $subject, 'level' => $level, 'title' => $r['topic']['title']]);
    });
    return ['ok' => true, 'correct' => $correct, 'total' => count($items), 'pct' => $pct, 'passed' => $passed, 'results' => $results];
}

/** A learner's quiz results in one subject, keyed by topic code. */
function sm_quiz_results(string $learnerId, string $level, string $subject): array
{
    return array_column(db_all('SELECT topic_code, attempts, best_pct, last_pct, passed_at FROM sm_quiz_results WHERE learner_id = ? AND level_code = ? AND subject_code = ?',
        [$learnerId, $level, $subject]), null, 'topic_code');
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
        $stages = sm_stages((string) ($d['level'] ?? ''));
        $seen = array_column($d['topics'], 'stage');
        if ($stages === [] && $seen !== []) {
            $problems[] = "$name: class groups (stage) are only used in " . implode(', ', array_keys(SM_STAGES));
        } elseif ($stages !== []) {
            $order = array_map(fn ($t) => array_search($t['stage'] ?? '', $stages, true), $d['topics']);
            $sorted = $order;
            sort($sorted);
            if (in_array(false, $order, true)) {
                $problems[] = "$name: every topic needs a class group (stage): " . implode(', ', $stages);
            } elseif ($order !== $sorted) {
                $problems[] = "$name: topics must be ordered by class group";
            } elseif ($d['status'] === 'full' && count(array_unique($order)) !== count($stages)) {
                $problems[] = "$name: a full subject needs topics in every class group";
            }
        }
        foreach ($d['topics'] as $t) {
            if (mb_strlen((string) ($t['summary'] ?? '')) < 20 || empty($t['minutes'])) {
                $problems[] = "$name/{$t['code']}: every topic needs a description and minutes";
            }
            if (isset($t['lesson']['media']) && count(lesson_media($t['lesson']['media'])) !== count((array) $t['lesson']['media'])) {
                $problems[] = "$name/{$t['code']}: a media entry has an unknown type, no title or a missing file (PL-086)";
            }
            if ($d['status'] === 'full' && !sm_topic_has_content($t)) {
                $problems[] = "$name/{$t['code']}: full subject topic without lesson and practice";
            }
            foreach (['practice', 'quiz'] as $set) {
                foreach ($t[$set] ?? [] as $i => $q) {
                    if (!isset($q['q'], $q['options'], $q['answer'], $q['hint'], $q['explain']) || !isset($q['options'][$q['answer']])
                        || count($q['options']) !== count(array_unique($q['options']))) {
                        $problems[] = "$name/{$t['code']}#$set$i: $set item incomplete, answer out of range or options repeated";
                    }
                }
            }
            if (sm_topic_has_content($t) && count($t['practice']) < 5) {
                $problems[] = "$name/{$t['code']}: fewer than 5 practice items";
            }
            $quiz = count((array) ($t['quiz'] ?? []));
            if ($quiz > 0 && ($quiz < SM_QUIZ_SIZE[0] || $quiz > SM_QUIZ_SIZE[1])) {
                $problems[] = "$name/{$t['code']}: an end-of-topic quiz has " . SM_QUIZ_SIZE[0] . '–' . SM_QUIZ_SIZE[1] . ' questions';
            }
            $stems = array_map(fn ($q) => mb_strtolower(trim((string) ($q['q'] ?? ''))), array_merge((array) ($t['practice'] ?? []), (array) ($t['quiz'] ?? [])));
            if (count($stems) !== count(array_unique($stems))) {
                $problems[] = "$name/{$t['code']}: the same question appears twice (practice and quiz must all differ)";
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

/* ------------------------------------------------------------------------------------------------------------------
 * Answers, spaced review, placement test and roadmaps (step 1.2)
 * ---------------------------------------------------------------------------------------------------------------- */

/** Stable reference for a question in a content file: "<level>/<subject>/<topic>#<index>". */
function sm_item_ref(string $level, string $subject, string $topic, int $index): string
{
    return "$level/$subject/$topic#$index";
}

/** Next Leitner box and days until due. Right: up one box (max 5). Wrong: box 1, due now after practice, tomorrow after review. */
function sm_srs_next(int $box, bool $correct, string $context = 'practice'): array
{
    if (!$correct) {
        return [1, $context === 'review' ? SM_SRS_DAYS[1] : 0];
    }
    $next = min(5, max(1, $box) + 1);
    return [$next, SM_SRS_DAYS[$next]];
}

/**
 * Record answered questions: one session row, one attempt per answer and (except for placement tests) the review cards.
 * Call inside the caller's transaction. Each answer: level, subject, topic, index, given, correct. $scope: level, subject, topic, client_id (offline sync).
 */
function sm_record_answers(array $profile, string $kind, array $answers, array $scope = []): string
{
    $id = uuid7();
    $correct = count(array_filter($answers, fn ($a) => $a['correct']));
    $total = count($answers);
    db_exec('INSERT INTO sm_practice_sessions (id, org_id, learner_id, kind, level_code, subject_code, topic_code, total, correct, pct) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $profile['org_id'], $profile['id'], $kind, $scope['level'] ?? null, $scope['subject'] ?? null, $scope['topic'] ?? null, $total, $correct,
         $total ? (int) round(100 * $correct / $total) : 0]);
    foreach ($answers as $a) {
        $ref = sm_item_ref($a['level'], $a['subject'], $a['topic'], (int) $a['index']);
        db_exec('INSERT INTO sm_attempts (id, org_id, learner_id, session_id, item_ref, context, given, is_correct, client_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [uuid7(), $profile['org_id'], $profile['id'], $id, $ref, $kind, $a['given'], (int) $a['correct'], $scope['client_id'] ?? null]);
        if ($kind === 'diagnostic') {
            continue;   // a placement test only places the learner; cards start when they practise
        }
        $card = db_one('SELECT box FROM sm_srs_cards WHERE learner_id = ? AND item_ref = ? FOR UPDATE', [$profile['id'], $ref]);
        [$box, $days] = sm_srs_next($card === null ? ($a['correct'] ? 1 : 0) : (int) $card['box'], (bool) $a['correct'], $kind);
        db_exec('INSERT INTO sm_srs_cards (learner_id, item_ref, org_id, level_code, subject_code, topic_code, item_index, box, due_at, reviews, lapses, last_correct)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, DATE_ADD(UTC_TIMESTAMP(3), INTERVAL ? DAY), ?, ?, ?)
                 ON DUPLICATE KEY UPDATE box = VALUES(box), due_at = VALUES(due_at), reviews = reviews + VALUES(reviews), lapses = lapses + VALUES(lapses), last_correct = VALUES(last_correct)',
            [$profile['id'], $ref, $profile['org_id'], $a['level'], $a['subject'], $a['topic'], (int) $a['index'], $box, $days,
             $kind === 'review' ? 1 : 0, $a['correct'] ? 0 : 1, (int) $a['correct']]);
    }
    return $id;
}

/** Does this learner (profile) have active consent and a relationship to study? Uses the always-open first topic. */
function sm_may_study(?array $profile): bool
{
    return $profile !== null && can(current_user(), 'studymate.topic', ['learner' => $profile['id'], 'index' => 0]);
}

/** Subjects that have lessons, for the placement test and roadmaps: [level => [subject code => title]]. */
function sm_live_subjects(): array
{
    $out = [];
    foreach (['elementary', 'middle-school', 'high-school', 'a-level'] as $level) {
        foreach (glob(IQS_ROOT . "/content/studymate/$level/*/subject.json") ?: [] as $f) {
            $s = sm_subject($level, basename(dirname($f)));
            if ($s !== null && array_filter($s['topics'], 'sm_topic_has_content') !== []) {
                $out[$level][$s['subject']] = $s['title'];
            }
        }
        if (isset($out[$level])) {
            asort($out[$level]);
        }
    }
    return $out;
}

/**
 * Placement-test questions: one per lesson topic (the second question, so it differs from the first one practised).
 * A subject with more lesson topics than SM_DIAGNOSTIC_MAX is sampled evenly across all its topics, so the test covers
 * the whole subject. With a class group (gap check): up to SM_GAP_EARLIER topics from each earlier group, then every
 * topic of the group itself (no cap, so the chosen group is always fully checked).
 */
function sm_diagnostic_items(array $subject, ?string $stage = null): array
{
    $stages = sm_stages((string) ($subject['level'] ?? ''));
    $upto = $stage !== null ? array_search($stage, $stages, true) : false;
    $picked = [];
    $per = [];
    foreach ($subject['topics'] as $i => $t) {
        if (!sm_topic_has_content($t)) {
            continue;
        }
        if ($upto !== false) {
            $k = array_search($t['stage'] ?? '', $stages, true);
            if ($k === false || $k > $upto || ($k < $upto && ($per[$k] ?? 0) >= SM_GAP_EARLIER)) {
                continue;
            }
            $per[$k] = ($per[$k] ?? 0) + 1;
        }
        $picked[] = $i;
    }
    $n = count($picked);
    if ($upto === false && $n > SM_DIAGNOSTIC_MAX) {
        $even = [];
        for ($j = 0; $j < SM_DIAGNOSTIC_MAX; $j++) {
            $even[] = $picked[intdiv($j * $n, SM_DIAGNOSTIC_MAX)];
        }
        $picked = $even;
    }
    $out = [];
    foreach ($picked as $i) {
        $t = $subject['topics'][$i];
        $qi = min(1, count($t['practice']) - 1);
        $out[] = ['topic_index' => $i, 'topic' => $t, 'item_index' => $qi, 'q' => $t['practice'][$qi]];
    }
    return $out;
}

/**
 * Mark a placement test and build the learner's roadmap for the subject: topics answered right are marked as known.
 * @return array{ok:bool, error?:string, correct?:int, total?:int, pct?:int, known?:list<string>, gaps?:list<string>, results?:array, roadmap_id?:string}
 */
function sm_submit_diagnostic(?array $profile, string $level, string $subject, array $answers, ?string $stage = null): array
{
    $s = sm_subject($level, $subject);
    $stage = sm_stage_param($level, $stage);
    if ($profile === null) {
        return ['ok' => false, 'error' => t('learner.no_profile')];
    }
    if (!learner_has_tier((string) $profile['id'], 'pro')) {   // PL-079: Free = outlines only, no activities
        return ['ok' => false, 'error' => t('learner.topic_locked')];
    }
    if ($s === null || ($items = sm_diagnostic_items($s, $stage)) === []) {
        return ['ok' => false, 'error' => t('learner.topic_missing')];
    }
    if (!sm_may_study($profile)) {
        return ['ok' => false, 'error' => t('learner.no_consent')];
    }
    if (count(array_filter($answers, fn ($a) => $a !== '' && $a !== null)) < count($items)) {
        return ['ok' => false, 'error' => t('learner.answer_all')];
    }
    $results = [];
    $known = [];
    $gaps = [];
    $rows = [];
    foreach ($items as $k => $it) {
        $given = (int) ($answers[$k] ?? -1);
        $ok = $given === (int) $it['q']['answer'];
        $results[$k] = ['given' => $given, 'correct' => $ok];
        if ($ok) {
            $known[] = $it['topic']['code'];
        } else {
            $gaps[] = $it['topic']['code'];
        }
        $rows[] = ['level' => $level, 'subject' => $subject, 'topic' => $it['topic']['code'], 'index' => $it['item_index'], 'given' => $given, 'correct' => $ok];
    }
    $roadmap = '';
    $tested = array_column(array_column($items, 'topic'), 'code');
    db_tx(function () use ($profile, $level, $subject, $rows, $known, $stage, $tested, &$roadmap): void {
        sm_record_answers($profile, 'diagnostic', $rows, ['level' => $level, 'subject' => $subject]);
        $roadmap = sm_roadmap_build($profile, $level, $subject, $known, 'diagnostic', $stage, $tested);
    });
    $correct = count($known);
    learning_event($profile, 'studymate', 'completed', 'diagnostic', "$level:$subject", true, (float) round(100 * $correct / count($items)), 0,
        ['subject' => $subject, 'level' => $level, 'stage' => $stage]);
    return ['ok' => true, 'correct' => $correct, 'total' => count($items), 'pct' => (int) round(100 * $correct / count($items)),
            'known' => $known, 'gaps' => $gaps, 'results' => $results, 'roadmap_id' => $roadmap, 'stage' => $stage];
}

/**
 * Build (or rebuild) the active roadmap for a subject. Known topics get one skipped practice step (the learner can still
 * practise them); every other lesson topic gets a lesson step then a practice step. Call inside a transaction.
 * With a class group: later groups are left out; an earlier group's topic is included only when the gap check tested it
 * and it was missed (a gap to close first); the group's own topics are all included.
 */
function sm_roadmap_build(array $profile, string $level, string $subject, array $known, string $source, ?string $stage = null, array $tested = []): string
{
    $stages = sm_stages($level);
    $upto = $stage !== null ? array_search($stage, $stages, true) : false;
    $s = sm_subject($level, $subject) ?? ['topics' => []];
    $old = db_one("SELECT id, version FROM sm_roadmaps WHERE learner_id = ? AND level_code = ? AND subject_code = ? AND status = 'active'", [$profile['id'], $level, $subject]);
    if ($old !== null) {
        db_exec("UPDATE sm_roadmaps SET status = 'archived' WHERE id = ?", [$old['id']]);
    }
    $id = uuid7();
    db_exec('INSERT INTO sm_roadmaps (id, org_id, learner_id, level_code, subject_code, stage, source, version) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $profile['org_id'], $profile['id'], $level, $subject, $upto === false ? null : $stage, $source, $old === null ? 1 : (int) $old['version'] + 1]);
    $pos = 0;
    foreach ($s['topics'] as $t) {
        if (!sm_topic_has_content($t)) {
            continue;
        }
        if ($upto !== false) {
            $k = array_search($t['stage'] ?? '', $stages, true);
            if ($k === false || $k > $upto || ($k < $upto && (!in_array($t['code'], $tested, true) || in_array($t['code'], $known, true)))) {
                continue;
            }
        }
        if (in_array($t['code'], $known, true)) {
            db_exec("INSERT INTO sm_roadmap_steps (roadmap_id, position, kind, topic_code, status) VALUES (?, ?, 'practice', ?, 'skipped')", [$id, ++$pos, $t['code']]);
            continue;
        }
        db_exec("INSERT INTO sm_roadmap_steps (roadmap_id, position, kind, topic_code) VALUES (?, ?, 'lesson', ?)", [$id, ++$pos, $t['code']]);
        db_exec("INSERT INTO sm_roadmap_steps (roadmap_id, position, kind, topic_code) VALUES (?, ?, 'practice', ?)", [$id, ++$pos, $t['code']]);
    }
    return $id;
}

/** Make a roadmap from the subject's topic order (no placement test); with a class group, that group's topics only. */
function sm_roadmap_create(?array $profile, string $level, string $subject, ?string $stage = null): array
{
    $stage = sm_stage_param($level, $stage);
    $live = sm_live_subjects();
    if ($profile === null || !isset($live[$level][$subject])) {
        return ['ok' => false, 'error' => t('learner.topic_missing')];
    }
    if (!sm_may_study($profile)) {
        return ['ok' => false, 'error' => t('learner.no_consent')];
    }
    if (!learner_has_tier($profile['id'], 'pro')) {
        return ['ok' => false, 'error' => t('learner.topic_locked')];
    }
    $id = '';
    db_tx(function () use ($profile, $level, $subject, $stage, &$id): void {
        $id = sm_roadmap_build($profile, $level, $subject, [], 'subject', $stage);
    });
    return ['ok' => true, 'id' => $id];
}

/** Step state from progress: skipped stays skipped; a lesson is done once read; practice once the topic is mastered. */
function sm_step_state(array $step, array $progress): string
{
    if ($step['status'] === 'skipped') {
        return 'skipped';
    }
    $p = $progress[$step['topic_code']] ?? null;
    $done = $step['kind'] === 'lesson' ? ($p['lesson_done_at'] ?? null) !== null : ($p['mastered_at'] ?? null) !== null;
    return $done ? 'done' : 'todo';
}

/**
 * The learner's active roadmaps with each step's state, the next step and progress.
 * @return list<array{id:string, level:string, subject:array, stage:?string, source:string, steps:list<array>, next:?array, done:int, total:int}>
 */
function sm_roadmaps(array $profile): array
{
    $out = [];
    foreach (db_all("SELECT * FROM sm_roadmaps WHERE learner_id = ? AND status = 'active' ORDER BY updated_at DESC", [$profile['id']]) as $rm) {
        $s = sm_subject($rm['level_code'], $rm['subject_code']);
        if ($s === null) {
            continue;
        }
        $progress = sm_progress($profile['id'], $rm['level_code'], $rm['subject_code']);
        $steps = [];
        $next = null;
        $done = 0;
        foreach (db_all('SELECT * FROM sm_roadmap_steps WHERE roadmap_id = ? ORDER BY position', [$rm['id']]) as $st) {
            [$i, $t] = sm_topic($s, $st['topic_code']);
            if ($t === null) {
                continue;
            }
            $state = sm_step_state($st, $progress);
            $done += $state === 'todo' ? 0 : 1;
            $row = ['kind' => $st['kind'], 'topic' => $t, 'index' => $i, 'state' => $state, 'open' => sm_can_open($profile, $i, $s) && sm_order_ok($s, $i, $progress),
                    'gap' => $rm['stage'] !== null && ($t['stage'] ?? $rm['stage']) !== $rm['stage'],
                    'url' => sm_url($st['kind'] === 'lesson' ? 'lesson' : 'practice', $rm['level_code'], $rm['subject_code'], $t['code'])];
            if ($state === 'todo' && $next === null) {
                $row['state'] = 'next';
                $next = $row;
            }
            $steps[] = $row;
        }
        $out[] = ['id' => $rm['id'], 'level' => $rm['level_code'], 'subject' => $s, 'stage' => $rm['stage'], 'source' => $rm['source'], 'steps' => $steps, 'next' => $next,
                  'done' => $done, 'total' => count($steps)];
    }
    return $out;
}

/** Review cards due now that the learner can still open, with their questions (at most $limit). */
function sm_review_due(array $profile, int $limit = SM_REVIEW_SET): array
{
    $out = [];
    foreach (db_all('SELECT * FROM sm_srs_cards WHERE learner_id = ? AND due_at <= UTC_TIMESTAMP(3) ORDER BY box, due_at LIMIT 50', [$profile['id']]) as $c) {
        $s = sm_subject($c['level_code'], $c['subject_code']);
        [$i, $t] = $s ? sm_topic($s, $c['topic_code']) : [null, null];
        $q = $t['practice'][(int) $c['item_index']] ?? null;
        if ($q === null || !sm_can_open($profile, (int) $i, $s)) {
            continue;
        }
        $out[] = ['ref' => $c['item_ref'], 'box' => (int) $c['box'], 'level' => $c['level_code'], 'subject' => $s, 'topic' => $t, 'index' => (int) $c['item_index'], 'q' => $q];
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

/** How many review cards are due now (for the learner home and the review page). */
function sm_review_due_count(string $learnerId): int
{
    return (int) (db_one('SELECT COUNT(*) AS n FROM sm_srs_cards WHERE learner_id = ? AND due_at <= UTC_TIMESTAMP(3)', [$learnerId])['n'] ?? 0);
}

/**
 * Mark a review set. Answers are keyed by item_ref; only the learner's own due cards count.
 * @return array{ok:bool, error?:string, correct?:int, total?:int, results?:array}
 */
function sm_submit_review(?array $profile, array $answers): array
{
    if (!sm_may_study($profile)) {
        return ['ok' => false, 'error' => t($profile === null ? 'learner.no_profile' : 'learner.no_consent')];
    }
    if (!learner_has_tier($profile['id'], 'pro')) {
        return ['ok' => false, 'error' => t('learner.topic_locked')];
    }
    $due = array_column(sm_review_due($profile, 50), null, 'ref');
    $rows = [];
    $results = [];
    foreach ($answers as $ref => $given) {
        if (!isset($due[$ref]) || $given === '' || $given === null) {
            continue;
        }
        $c = $due[$ref];
        $ok = (int) $given === (int) $c['q']['answer'];
        $results[$ref] = ['given' => (int) $given, 'correct' => $ok, 'card' => $c];
        $rows[] = ['level' => $c['level'], 'subject' => $c['subject']['subject'], 'topic' => $c['topic']['code'], 'index' => $c['index'], 'given' => (int) $given, 'correct' => $ok];
    }
    if ($rows === []) {
        return ['ok' => false, 'error' => t('learner.answer_all')];
    }
    db_tx(fn () => sm_record_answers($profile, 'review', $rows));
    $correct = count(array_filter($results, fn ($r) => $r['correct']));
    learning_event($profile, 'studymate', 'completed', 'review', 'review', true, (float) round(100 * $correct / count($rows)), count($rows) * 30000, []);
    return ['ok' => true, 'correct' => $correct, 'total' => count($rows), 'results' => $results];
}

// --- Subject diary (PL-071) -----------------------------------------------------------------------------------------
// Every subject starts from its diary: the Nigerian "diary of work" a teacher follows, term by term and week by week.
// Topics run in order and are spread evenly over three terms; each term ends with a revision week and an end-of-term
// test week. Elementary subjects have one diary per class group (Primary 1–2, 3–4, 5–6). A subject.json can set its own
// split with "diary": {"terms": [["code", …], ["code", …], ["code", …]]}; any topic it leaves out goes at the end of term 3.

const SM_DIARY_TERMS = 3;

/**
 * The diary of a subject (or of one class group of it): term => list of weeks. A week is
 * ['week' => n, 'kind' => 'topic', 'index' => i, 'topic' => [...]] or ['week' => n, 'kind' => 'revision'|'test'].
 */
function sm_diary(array $subject, ?string $stage = null): array
{
    $topics = [];
    foreach ($subject['topics'] as $i => $t) {
        if ($stage === null || ($t['stage'] ?? null) === $stage) {
            $topics[$i] = $t;
        }
    }
    $split = array_fill(1, SM_DIARY_TERMS, []);
    $custom = $subject['diary']['terms'] ?? null;
    if (is_array($custom) && count($custom) === SM_DIARY_TERMS) {
        $byCode = array_flip(array_map(fn ($t) => (string) $t['code'], $topics));
        $placed = [];
        foreach (array_values($custom) as $n => $codes) {
            foreach ((array) $codes as $code) {
                if (isset($byCode[$code]) && !isset($placed[$code])) {
                    $split[$n + 1][] = $byCode[$code];
                    $placed[$code] = true;
                }
            }
        }
        foreach ($topics as $i => $t) {
            if (!isset($placed[$t['code']])) {
                $split[SM_DIARY_TERMS][] = $i;
            }
        }
    } else {
        $keys = array_keys($topics);
        $per = intdiv(count($keys), SM_DIARY_TERMS);
        $extra = count($keys) % SM_DIARY_TERMS;
        $pos = 0;
        for ($term = 1; $term <= SM_DIARY_TERMS; $term++) {
            $take = $per + ($term <= $extra ? 1 : 0);
            $split[$term] = array_slice($keys, $pos, $take);
            $pos += $take;
        }
    }
    $diary = [];
    foreach ($split as $term => $indexes) {
        $week = 0;
        $diary[$term] = [];
        foreach ($indexes as $i) {
            $diary[$term][] = ['week' => ++$week, 'kind' => 'topic', 'index' => $i, 'topic' => $subject['topics'][$i]];
        }
        if ($indexes !== []) {
            $diary[$term][] = ['week' => ++$week, 'kind' => 'revision'];
            $diary[$term][] = ['week' => ++$week, 'kind' => 'test'];
        }
    }
    return $diary;
}

/** Where a topic sits in its diary: term, week, and the previous and next topic entries (or null). */
function sm_diary_position(array $subject, int $index): ?array
{
    $stage = $subject['topics'][$index]['stage'] ?? null;
    $flat = [];
    foreach (sm_diary($subject, $stage) as $term => $weeks) {
        foreach ($weeks as $w) {
            if ($w['kind'] === 'topic') {
                $flat[] = $w + ['term' => $term];
            }
        }
    }
    foreach ($flat as $n => $w) {
        if ($w['index'] === $index) {
            return ['term' => $w['term'], 'week' => $w['week'], 'stage' => $stage, 'prev' => $flat[$n - 1] ?? null, 'next' => $flat[$n + 1] ?? null];
        }
    }
    return null;
}

/** A diary week's state for this learner: done (lesson read), next (the lesson to read now), open, waiting (an earlier lesson is unread), locked (plan) or soon. */
function sm_diary_state(array $subject, array $week, array $progress, ?array $profile, ?int $nextIndex): string
{
    $t = $week['topic'];
    if (!sm_topic_has_content($t)) {
        return 'soon';
    }
    if (!sm_can_open($profile, $week['index'], $subject)) {
        return 'locked';
    }
    if (($progress[$t['code']]['lesson_done_at'] ?? null) !== null) {
        return 'done';
    }
    if (!sm_order_ok($subject, $week['index'], $progress)) {
        return 'waiting';   // strict order: opens when the lesson before it is read
    }
    return $week['index'] === $nextIndex ? 'next' : 'open';
}

/** The first diary lesson this learner can open and has not read yet ("This week"), or null. */
function sm_diary_next(array $subject, array $diary, array $progress, ?array $profile): ?int
{
    foreach ($diary as $weeks) {
        foreach ($weeks as $w) {
            if ($w['kind'] === 'topic' && sm_topic_has_content($w['topic']) && sm_can_open($profile, $w['index'], $subject)
                && ($progress[$w['topic']['code']]['lesson_done_at'] ?? null) === null) {
                return $w['index'];
            }
        }
    }
    return null;
}

/**
 * Strict diary order (PL-072): the first earlier diary lesson (same stage) that has content and has not been read, or
 * null when the lesson at $index may be opened. Lessons open one after another; each needs the one before it read.
 * @return array{index:int, topic:array, term:int, week:int}|null
 */
function sm_order_blocker(array $subject, int $index, array $progress): ?array
{
    $stage = $subject['topics'][$index]['stage'] ?? null;
    foreach (sm_diary($subject, $stage) as $term => $weeks) {
        foreach ($weeks as $w) {
            if ($w['kind'] !== 'topic') {
                continue;
            }
            if ($w['index'] === $index) {
                return null;
            }
            if (sm_topic_has_content($w['topic']) && ($progress[$w['topic']['code']]['lesson_done_at'] ?? null) === null) {
                return ['index' => $w['index'], 'topic' => $w['topic'], 'term' => $term, 'week' => $w['week']];
            }
        }
    }
    return null;
}

/** True when every earlier diary lesson has been read, so this one may be opened. */
function sm_order_ok(array $subject, int $index, array $progress): bool
{
    return sm_order_blocker($subject, $index, $progress) === null;
}

/**
 * Basic, advanced and mastery progress for a set of topics (PL-080 subject pills), each 0–100:
 * basic = lessons read, advanced = topics practised (at least one practice attempt), mastery = topics mastered.
 * @param list<array> $topics subject topics (all, or one stage's)
 * @return array{basic:int, adv:int, mastery:int, n:int}
 */
function sm_levels_pct(array $topics, array $progress): array
{
    $n = count($topics);
    $b = $a = $m = 0;
    foreach ($topics as $t) {
        $p = $progress[$t['code']] ?? null;
        if ($p === null) {
            continue;
        }
        $b += $p['lesson_done_at'] !== null ? 1 : 0;
        $a += (int) $p['attempts'] > 0 ? 1 : 0;
        $m += $p['mastered_at'] !== null ? 1 : 0;
    }
    $pct = fn (int $x): int => $n ? (int) round(100 * $x / $n) : 0;
    return ['basic' => $pct($b), 'adv' => $pct($a), 'mastery' => $pct($m), 'n' => $n];
}

/**
 * The learner card for the dashboard's right sidebar on StudyMate pages (PL-080): name, age, class and category,
 * plan, quick study metrics and trackers. Returns the HTML for dashboard_rail().
 */
function sm_learner_rail(?array $profile, string $level): string
{
    if ($profile === null) {
        return '';
    }
    ob_start();
    view('partials/sm-learner-rail', ['profile' => $profile, 'level' => $level]);
    return (string) ob_get_clean();
}

/**
 * The learner's class in their category, from their age (PL-080 learner card): Elementary uses the class group
 * (Primary 1–2 …), Junior Secondary JSS 1–3 from about 11, Senior Secondary SS 1–3 from about 14, A-Level year 1–2.
 */
function sm_class_label(array $profile, string $level): string
{
    $age = learner_age($profile);
    return match ($level) {
        'elementary' => sm_stage_label(sm_stage_for_age($age)),
        'middle-school' => t('learner.class_jss', ['n' => max(1, min(3, $age - 10))]),
        'high-school' => t('learner.class_ss', ['n' => max(1, min(3, $age - 13))]),
        default => t('learner.class_al', ['n' => max(1, min(2, $age - 16))]),
    };
}

// --- Final Round (PL-080) -------------------------------------------------------------------------------------------
// The serious end-of-term test in Practice: two questions from every topic of one term of the subject diary (sm_diary),
// no hints, at most two attempts. It opens once every lesson of the term has been read. Attempt 2 uses different
// questions from attempt 1. Pass mark SM_FINAL_PASS%.

const SM_FINAL_PASS = 70;
const SM_FINAL_ATTEMPTS = 2;
const SM_FINAL_PER_TOPIC = 2;

/** The topics of one term (index => topic) that have content. Elementary uses the learner's class group. */
function sm_final_topics(array $subject, ?string $stage, int $term): array
{
    $out = [];
    foreach (sm_diary($subject, $stage)[$term] ?? [] as $w) {
        if (($w['kind'] ?? '') === 'topic' && sm_topic_has_content($w['topic'])) {
            $out[$w['index']] = $w['topic'];
        }
    }
    return $out;
}

/**
 * The questions of an attempt: SM_FINAL_PER_TOPIC per topic, from the topic quiz when it has one (otherwise from the
 * end of the practice set). Attempt 2 takes the next questions along, so it never repeats attempt 1.
 * @return list<array{topic_index:int, topic:array, src:string, item_index:int, q:array}>
 */
function sm_final_items(array $topics, int $attempt): array
{
    $out = [];
    foreach ($topics as $i => $t) {
        $src = sm_topic_has_quiz($t) ? 'quiz' : 'practice';
        $pool = array_values((array) $t[$src]);
        $n = count($pool);
        for ($k = 0; $k < SM_FINAL_PER_TOPIC && $n > 0; $k++) {
            $idx = $src === 'quiz' ? (($attempt - 1) * SM_FINAL_PER_TOPIC + $k) % $n : ($n - 1 - (($attempt - 1) * SM_FINAL_PER_TOPIC + $k) % $n);
            $out[] = ['topic_index' => $i, 'topic' => $t, 'src' => $src, 'item_index' => $idx, 'q' => $pool[$idx]];
        }
    }
    return $out;
}

/** The learner's class group for Final Round purposes ('' outside Elementary). */
function sm_final_stage(array $profile, string $level): string
{
    return sm_stage_for($profile, $level) ?? '';
}

/**
 * Where a learner stands on one term's Final Round.
 * @return array{topics:array, read:int, total:int, open:bool, attempts:list<array>, best:?int, passed:bool, left:int}
 */
function sm_final_status(array $profile, string $level, array $subject, int $term): array
{
    $stage = sm_final_stage($profile, $level);
    $topics = sm_final_topics($subject, $stage ?: null, $term);
    $progress = sm_progress($profile['id'], $level, $subject['subject']);
    $read = count(array_filter(array_keys($topics), fn ($i) => ($progress[$topics[$i]['code']]['lesson_done_at'] ?? null) !== null));
    $attempts = db_all('SELECT attempt_no, correct, total, pct, passed, created_at FROM sm_final_rounds WHERE learner_id = ? AND level_code = ? AND subject_code = ? AND stage = ? AND term = ? ORDER BY attempt_no',
        [$profile['id'], $level, $subject['subject'], $stage, $term]);
    $passed = in_array(1, array_map('intval', array_column($attempts, 'passed')), true);
    return ['topics' => $topics, 'read' => $read, 'total' => count($topics), 'open' => $topics !== [] && $read === count($topics),
            'attempts' => $attempts, 'best' => $attempts ? max(array_map('intval', array_column($attempts, 'pct'))) : null,
            'passed' => $passed, 'left' => $passed ? 0 : SM_FINAL_ATTEMPTS - count($attempts)];
}

/** Mark a Final Round attempt. @return array{ok:bool, error?:string, attempt?:int, correct?:int, total?:int, pct?:int, passed?:bool, results?:array} */
function sm_final_submit(?array $profile, string $level, string $subject, int $term, array $answers): array
{
    $s = sm_subject($level, $subject);
    if ($profile === null || $s === null || $term < 1 || $term > SM_DIARY_TERMS) {
        return ['ok' => false, 'error' => t('learner.topic_missing')];
    }
    if (!sm_level_open($profile, $level) || !learner_has_tier($profile['id'], 'pro')) {
        return ['ok' => false, 'error' => t('learner.final_locked')];
    }
    $st = sm_final_status($profile, $level, $s, $term);
    if (!$st['open']) {
        return ['ok' => false, 'error' => t('learner.final_not_open', ['read' => $st['read'], 'total' => $st['total']])];
    }
    if ($st['left'] <= 0) {
        return ['ok' => false, 'error' => t($st['passed'] ? 'learner.final_already_passed' : 'learner.final_no_attempts')];
    }
    $attempt = count($st['attempts']) + 1;
    $items = sm_final_items($st['topics'], $attempt);
    if (count(array_filter($answers, fn ($a) => $a !== '' && $a !== null)) < count($items)) {
        return ['ok' => false, 'error' => t('learner.answer_all')];
    }
    $correct = 0;
    $results = [];
    foreach ($items as $n => $it) {
        $given = (int) ($answers[$n] ?? -1);
        $ok = $given === (int) $it['q']['answer'];
        $correct += $ok ? 1 : 0;
        $results[$n] = ['given' => $given, 'correct' => $ok, 'topic' => $it['topic']['code'], 'src' => $it['src'], 'index' => $it['item_index']];
    }
    $pct = (int) round(100 * $correct / max(1, count($items)));
    $passed = $pct >= SM_FINAL_PASS;
    db_exec('INSERT INTO sm_final_rounds (id, learner_id, level_code, subject_code, stage, term, attempt_no, correct, total, pct, passed, answers) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [uuid7(), $profile['id'], $level, $subject, sm_final_stage($profile, $level), $term, $attempt, $correct, count($items), $pct, (int) $passed, json_encode(array_values($results))]);
    learning_event($profile, 'studymate', 'completed', 'final_round', "$subject:t$term:a$attempt", $passed, $pct / 100, 0, ['subject' => $subject, 'level' => $level, 'term' => $term]);
    return ['ok' => true, 'attempt' => $attempt, 'correct' => $correct, 'total' => count($items), 'pct' => $pct, 'passed' => $passed, 'results' => $results];
}
