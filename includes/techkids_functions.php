<?php
/**
 * IQSkool — TechKids courses. Public catalogue reads now (step 0.6); labs, projects and portfolio in step 1.3.
 * Courses are included in the matching plan tier (Pro ₦4,500, Elite ₦6,500, Genius ₦9,000).
 * Spec: docs/ARCHITECTURE.md §8.2 · content/techkids/
 */
declare(strict_types=1);

const TECHKIDS_TIERS = ['free', 'pro', 'elite', 'genius'];

/** Published courses, optionally filtered by tier, age and category. */
function techkids_courses(?string $tier = null, ?int $age = null, ?string $category = null): array
{
    $sql = "SELECT slug, title, summary, category, tier, min_age, max_age, duration_weeks, runtime FROM tk_courses WHERE status = 'published'";
    $params = [];
    if ($tier !== null && in_array($tier, TECHKIDS_TIERS, true)) {
        $sql .= ' AND tier = ?';
        $params[] = $tier;
    }
    if ($age !== null) {
        $sql .= ' AND min_age <= ? AND max_age >= ?';
        array_push($params, $age, $age);
    }
    if ($category !== null && $category !== '') {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }
    return db_all($sql . ' ORDER BY sort_order, title', $params);
}

function techkids_course(string $slug): ?array
{
    return db_one("SELECT slug, title, summary, category, tier, min_age, max_age, duration_weeks, runtime FROM tk_courses WHERE slug = ? AND status = 'published'", [$slug]);
}

/** Outline sections from content/techkids/<slug>/README.md (outcomes, modules, projects). */
function techkids_outline(string $slug): array
{
    $file = IQS_ROOT . '/content/techkids/' . basename($slug) . '/README.md';
    if (!is_file($file)) {
        return [];
    }
    $sections = [];
    $current = null;
    foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (str_starts_with($line, '## ')) {
            $current = trim(substr($line, 3));
            $sections[$current] = [];
        } elseif ($current !== null && preg_match('/^(?:- |\d+\. )(.+)$/', $line, $m)) {
            $sections[$current][] = $m[1];
        }
    }
    return $sections;
}

/* --- Learner courses (step 1.3 core): modules with lessons, a challenge and a quiz ------------------------------- */

const TECHKIDS_PASS = 2;   // of 3 quiz questions

/** Full course content (content/techkids/<slug>/course.json), or null while the course is an outline. */
function techkids_content(string $slug): ?array
{
    static $cache = [];
    $slug = basename($slug);
    if (!array_key_exists($slug, $cache)) {
        $file = IQS_ROOT . "/content/techkids/$slug/course.json";
        $d = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $cache[$slug] = is_array($d) && ($d['slug'] ?? '') === $slug && !empty($d['modules']) ? $d : null;
    }
    return ($cache[$slug]['status'] ?? '') === 'full' ? $cache[$slug] : null;
}

/** Every course's module list (full or outline): code, title, summary, minutes; plus what arrives later. */
function techkids_modules(string $slug): array
{
    $file = IQS_ROOT . '/content/techkids/' . basename($slug) . '/course.json';
    $d = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    if (!is_array($d) || empty($d['modules'])) {
        return ['status' => 'outline', 'modules' => array_map(fn ($t) => ['title' => $t, 'summary' => '', 'minutes' => null], techkids_outline($slug)['Modules'] ?? []), 'coming_later' => []];
    }
    return ['status' => (string) $d['status'], 'modules' => $d['modules'], 'coming_later' => $d['coming_later'] ?? []];
}

/** Can the learner open module $index? Module 1 is a free taster; the rest need the course's plan tier. */
function techkids_can_open(?array $profile, array $course, int $index): bool
{
    return $index === 0 || learner_has_tier($profile['id'] ?? null, (string) $course['tier']);
}

/** Is the course open to the learner at all (its plan tier reached)? */
function techkids_included(?array $profile, array $course): bool
{
    return learner_has_tier($profile['id'] ?? null, (string) $course['tier']);
}

function techkids_course_id(string $slug): ?string
{
    return db_one("SELECT id FROM tk_courses WHERE slug = ? AND status = 'published'", [$slug])['id'] ?? null;
}

/** Enrolments keyed by course slug, with decoded completed modules. */
function techkids_enrollments_for(string $learnerId): array
{
    $out = [];
    foreach (db_all('SELECT e.*, c.slug FROM tk_enrollments e JOIN tk_courses c ON c.id = e.course_id WHERE e.learner_id = ? ORDER BY e.updated_at DESC', [$learnerId]) as $e) {
        $e['completed_modules'] = json_decode((string) $e['completed_modules'], true) ?: [];
        $out[$e['slug']] = $e;
    }
    return $out;
}

/**
 * Mark a module quiz (2 of 3 to pass). Passing records the module; passing every module completes the course.
 * @return array{ok:bool, error?:string, correct?:int, total?:int, passed?:bool, results?:array, course_completed?:bool}
 */
function techkids_submit_quiz(?array $profile, string $slug, int $index, array $answers): array
{
    $course = techkids_course($slug);
    $content = techkids_content($slug);
    $module = $content['modules'][$index] ?? null;
    $courseId = techkids_course_id($slug);
    if ($profile === null) {
        return ['ok' => false, 'error' => t('learner.no_profile')];
    }
    if ($course === null || $module === null || $courseId === null) {
        return ['ok' => false, 'error' => t('learner.course_missing')];
    }
    if (!can(current_user(), 'techkids.module', ['learner' => $profile['id'], 'course' => $course, 'index' => $index])) {
        return ['ok' => false, 'error' => t('learner.module_locked', ['tier' => ucfirst((string) $course['tier'])])];
    }
    if (count(array_filter($answers, fn ($a) => $a !== '' && $a !== null)) < count($module['quiz'])) {
        return ['ok' => false, 'error' => t('learner.answer_all')];
    }
    $results = [];
    $correct = 0;
    foreach ($module['quiz'] as $i => $q) {
        $given = (int) $answers[$i];
        $ok = $given === (int) $q['answer'];
        $correct += $ok ? 1 : 0;
        $results[$i] = ['given' => $given, 'correct' => $ok];
    }
    $passed = $correct >= min(TECHKIDS_PASS, count($module['quiz']));
    $e = db_one('SELECT * FROM tk_enrollments WHERE learner_id = ? AND course_id = ?', [$profile['id'], $courseId]);
    $done = $e ? (json_decode((string) $e['completed_modules'], true) ?: []) : [];
    $wasDone = isset($done[(string) $index]);
    if ($passed && !$wasDone) {
        $done[(string) $index] = ['score' => $correct, 'at' => gmdate('Y-m-d H:i:s')];
    }
    $pct = round(100 * count($done) / count($content['modules']), 1);
    $courseDone = count($done) >= count($content['modules']) && ($e['status'] ?? '') !== 'completed';
    db_tx(function () use ($profile, $courseId, $done, $pct, $courseDone, $passed, $wasDone, $slug, $index, $module, $course, $correct): void {
        db_exec("INSERT INTO tk_enrollments (org_id, learner_id, course_id, status, progress_pct, completed_modules) VALUES (?, ?, ?, 'active', ?, ?)
                 ON DUPLICATE KEY UPDATE progress_pct = VALUES(progress_pct), completed_modules = VALUES(completed_modules), updated_at = CURRENT_TIMESTAMP(3)",
            [$profile['org_id'], $profile['id'], $courseId, $pct, json_encode($done, JSON_FORCE_OBJECT)]);
        if ($courseDone) {
            db_exec("UPDATE tk_enrollments SET status = 'completed', completed_at = CURRENT_TIMESTAMP(3) WHERE learner_id = ? AND course_id = ?", [$profile['id'], $courseId]);
        }
        learning_event($profile, 'techkids', $passed ? 'passed' : 'attempted', 'module', "$slug:$index", $passed, (float) $correct, (int) $module['minutes'] * 60000,
            ['subject' => 'techkids', 'course' => $slug, 'title' => $module['title']]);
        if ($courseDone) {
            learning_event($profile, 'techkids', 'completed', 'course', $slug, true, 100.0, 0, ['subject' => 'techkids', 'title' => $course['title']]);
        }
    });
    class_assignment_record($profile, 'techkids', "$slug#$index", (int) round(100 * $correct / count($module['quiz'])), $passed);
    if ($courseDone) {
        emit_event('techkids.course_completed', 'tk_course', $courseId, ['slug' => $slug], $profile['org_id']);
    }
    return ['ok' => true, 'correct' => $correct, 'total' => count($module['quiz']), 'passed' => $passed, 'results' => $results, 'course_completed' => $courseDone];
}

/** Check every course.json. Returns problems. */
function techkids_validate_content(): array
{
    $problems = [];
    foreach (glob(IQS_ROOT . '/content/techkids/*/course.json') ?: [] as $file) {
        $slug = basename(dirname($file));
        $d = json_decode((string) file_get_contents($file), true);
        if (!is_array($d) || ($d['slug'] ?? '') !== $slug || empty($d['modules']) || !in_array($d['status'] ?? '', ['full', 'outline'], true)) {
            $problems[] = "$slug: invalid course.json";
            continue;
        }
        foreach ($d['modules'] as $i => $m) {
            if (empty($m['title']) || mb_strlen((string) ($m['summary'] ?? '')) < 20 || empty($m['minutes'])) {
                $problems[] = "$slug#$i: every module needs a title, a description and minutes";
            }
        }
        if ($d['status'] === 'outline') {
            continue;
        }
        foreach ($d['modules'] as $i => $m) {
            if (empty($m['lessons']) || empty($m['challenge']['steps']) || count($m['quiz'] ?? []) < 3) {
                $problems[] = "$slug#$i: needs lessons, a challenge and 3 quiz questions";
            }
            foreach ($m['quiz'] ?? [] as $qi => $q) {
                if (!isset($q['options'][$q['answer'] ?? -1], $q['explain'])) {
                    $problems[] = "$slug#$i.$qi: answer out of range or no explanation";
                }
            }
        }
    }
    return $problems;
}
