<?php
/**
 * IQSkool — curriculum: StudyMate levels (Elementary, Middle School, High School, A-Level) and subjects.
 * Public read functions now (step 0.6), including the curricula list (cur_frameworks); skill graph and frameworks in step 1.1.
 * Spec: docs/ARCHITECTURE.md §8.1 · content/studymate/
 */
declare(strict_types=1);

function curriculum_levels(): array
{
    $levels = db_all('SELECT code, name, classes, ages, min_age, max_age, summary FROM cur_levels ORDER BY sort_order');
    $subjects = db_all('SELECT level_code, code, name FROM cur_subjects WHERE active = 1 ORDER BY sort_order, name');
    foreach ($levels as &$level) {
        $level['subjects'] = array_values(array_filter($subjects, fn ($s) => $s['level_code'] === $level['code']));
    }
    return $levels;
}

/** The curricula StudyMate topics map to (cur_frameworks), by name, for the StudyMate page. */
function curriculum_frameworks(): array
{
    return db_all('SELECT code, name FROM cur_frameworks ORDER BY name');
}

function curriculum_level(string $code): ?array
{
    foreach (curriculum_levels() as $level) {
        if ($level['code'] === $code) {
            return $level;
        }
    }
    return null;
}

// --- Curriculum page and manager (PL-081) ---------------------------------------------------------------------------
// /curriculum shows every StudyMate subject's topics term by term for a chosen class (Elementary by class group, the
// other categories as a whole), and the MindGames curricula (Chess, Scrabble®, IQ Ninja; the Olympiad runs under its
// own rules and is not a curriculum). /admin/curriculum lets staff move a topic to another term or hide it
// (cur_topic_settings) and switch a subject on or off (cur_subjects.active), without editing the reviewed subject.json.

const CUR_MG_GAMES = ['chess', 'scrabble', 'iq-ninja'];

/** The classes the curriculum can be shown for: Elementary class groups, then the other categories. */
function curriculum_classes(): array
{
    $out = [];
    foreach (['elementary', 'middle-school', 'high-school', 'a-level'] as $level) {
        $stages = sm_stages($level);
        foreach ($stages === [] ? [null] : $stages as $stage) {
            $key = $stage === null ? $level : "$level:$stage";
            $out[$key] = ['key' => $key, 'level' => $level, 'stage' => $stage,
                          'label' => t('curriculum.class_' . str_replace([':', '-'], '_', $key))];
        }
    }
    return $out;
}

/** Staff settings for every topic: "level/subject" => [topic code => ['term' => ?int, 'hidden' => bool]]. */
function cur_topic_settings_all(bool $fresh = false): array
{
    static $all = null;
    if ($all === null || $fresh) {
        $all = [];
        try {
            foreach (db_all('SELECT level_code, subject_code, topic_code, term, hidden FROM cur_topic_settings') as $r) {
                $all[$r['level_code'] . '/' . $r['subject_code']][$r['topic_code']] = ['term' => $r['term'] === null ? null : (int) $r['term'], 'hidden' => (bool) $r['hidden']];
            }
        } catch (Throwable) {
            $all = [];
        }
    }
    return $all;
}

/** The subject with staff settings applied: hidden topics removed, moved topics placed in their term of the diary. */
function cur_apply_settings(array $subject): array
{
    $set = cur_topic_settings_all()[($subject['level'] ?? '') . '/' . ($subject['subject'] ?? '')] ?? [];
    if ($set === [] || empty($subject['topics'])) {
        return $subject;
    }
    $order = [];
    foreach ($subject['topics'] as $i => $t) {
        $order[(string) $t['code']] = $i;
    }
    $terms = array_fill(1, SM_DIARY_TERMS, []);
    $stages = array_unique(array_map(fn ($t) => $t['stage'] ?? null, $subject['topics']), SORT_REGULAR);
    foreach ($stages as $stage) {
        foreach (sm_diary($subject, $stage) as $term => $weeks) {
            foreach ($weeks as $w) {
                if ($w['kind'] !== 'topic') {
                    continue;
                }
                $code = (string) $w['topic']['code'];
                $s = $set[$code] ?? null;
                if ($s !== null && $s['hidden']) {
                    continue;
                }
                $terms[$s['term'] ?? $term][] = $code;
            }
        }
    }
    foreach ($terms as &$codes) {
        usort($codes, fn ($a, $b) => $order[$a] <=> $order[$b]);
    }
    unset($codes);
    $subject['topics'] = array_values(array_filter($subject['topics'], fn ($t) => !($set[(string) $t['code']]['hidden'] ?? false)));
    $subject['diary']['terms'] = array_values($terms);
    return $subject;
}

/** A subject's diary for the curriculum page: term => [topics in order], with staff settings applied. */
function curriculum_subject_terms(string $level, string $code, ?string $stage): ?array
{
    $s = sm_subject($level, $code);
    if ($s === null) {
        return null;
    }
    $terms = [];
    foreach (sm_diary($s, $stage) as $term => $weeks) {
        $terms[$term] = array_values(array_map(fn ($w) => $w['topic'] + ['week' => $w['week']], array_filter($weeks, fn ($w) => $w['kind'] === 'topic')));
    }
    return ['subject' => $s, 'terms' => $terms, 'count' => array_sum(array_map('count', $terms))];
}

/** Every subject of a level for the manager, switched off ones included. */
function cur_admin_subjects(string $level): array
{
    return db_all('SELECT code, name, active FROM cur_subjects WHERE level_code = ? ORDER BY sort_order, name', [$level]);
}

/** The manager's view of one subject: every topic as reviewed (studio content included) with its term and setting. */
function cur_admin_topics(string $level, string $code, ?string $stage): ?array
{
    $raw = sm_subject_raw($level, $code);
    if ($raw === null) {
        return null;
    }
    $subject = cnt_overlay_subject($raw);
    $set = cur_topic_settings_all(true)["$level/$code"] ?? [];
    $out = [];
    foreach (sm_diary($subject, $stage) as $term => $weeks) {
        foreach ($weeks as $w) {
            if ($w['kind'] === 'topic') {
                $c = (string) $w['topic']['code'];
                $out[] = ['code' => $c, 'title' => $w['topic']['title'], 'default_term' => $term,
                          'term' => $set[$c]['term'] ?? null, 'hidden' => $set[$c]['hidden'] ?? false];
            }
        }
    }
    return ['title' => $subject['title'], 'topics' => $out];
}

/** Save the manager's term and hidden settings for one subject. $terms: topic code => '' (as reviewed) or 1–3. */
function cur_topics_save(array $staff, string $level, string $code, array $terms, array $hidden): bool
{
    $raw = sm_subject_raw($level, $code);
    if ($raw === null) {
        return false;
    }
    $codes = array_map(fn ($t) => (string) $t['code'], cnt_overlay_subject($raw)['topics']);
    $hidden = array_flip(array_map('strval', $hidden));
    db_tx(function () use ($level, $code, $codes, $terms, $hidden, $staff): void {
        foreach ($codes as $c) {
            $term = (int) ($terms[$c] ?? 0);
            $term = $term >= 1 && $term <= SM_DIARY_TERMS ? $term : null;
            $hide = isset($hidden[$c]);
            if ($term === null && !$hide) {
                db_exec('DELETE FROM cur_topic_settings WHERE level_code = ? AND subject_code = ? AND topic_code = ?', [$level, $code, $c]);
                continue;
            }
            db_exec('INSERT INTO cur_topic_settings (level_code, subject_code, topic_code, term, hidden, updated_by) VALUES (?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE term = VALUES(term), hidden = VALUES(hidden), updated_by = VALUES(updated_by)',
                [$level, $code, $c, $term, $hide ? 1 : 0, $staff['id']]);
        }
    });
    audit('curriculum.topics.save', 'user', $staff['id'], 'subject', "$level/$code", ['hidden' => count($hidden)]);
    cur_topic_settings_all(true);
    return true;
}

/** Switch a subject on or off for learners (cur_subjects.active). */
function cur_subject_set_active(array $staff, string $level, string $code, bool $active): bool
{
    $n = db_exec('UPDATE cur_subjects SET active = ? WHERE level_code = ? AND code = ?', [$active ? 1 : 0, $level, $code]);
    audit('curriculum.subject.' . ($active ? 'on' : 'off'), 'user', $staff['id'], 'subject', "$level/$code", []);
    return $n > 0;
}

/** A MindGames curriculum (content/mindgames/curriculum/<game>.json), or null. */
function curriculum_mindgame(string $game): ?array
{
    static $cache = [];
    if (!in_array($game, CUR_MG_GAMES, true)) {
        return null;
    }
    if (!array_key_exists($game, $cache)) {
        $file = IQS_ROOT . "/content/mindgames/curriculum/$game.json";
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $cache[$game] = is_array($data) && ($data['game'] ?? '') === $game ? $data : null;
    }
    return $cache[$game];
}
