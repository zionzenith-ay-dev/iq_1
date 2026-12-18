<?php
/**
 * IQSkool — TechKids courses. Public catalogue reads now (step 0.6); labs, projects and portfolio in step 1.3.
 * Each course has its own one-off fee in the price book (cat_products kind course_addon, code techkids.<slug>), bought
 * from the cart (includes/cart_functions.php); module 1 of every course is a free taster.
 * Spec: docs/ARCHITECTURE.md §8.2 · content/techkids/
 */
declare(strict_types=1);

const TECHKIDS_TIERS = ['free', 'pro', 'elite', 'genius'];
/** The course's current NG fee in kobo from the price book (null when it has none); selected as fee_minor. */
const TECHKIDS_FEE_SQL = "(SELECT pr.amount_minor FROM cat_products p JOIN cat_prices pr ON pr.product_id = p.id AND pr.region_code = 'NG' AND pr.billing_interval = 'one_time'
            AND pr.active_from <= UTC_TIMESTAMP() AND (pr.active_to IS NULL OR pr.active_to > UTC_TIMESTAMP())
          WHERE p.code = CONCAT('techkids.', tk_courses.slug) AND p.active = 1 ORDER BY pr.active_from DESC LIMIT 1) AS fee_minor";
/** IQSkool's own illustrations (public/assets/img/home/), shown when a course photo cannot load. */
const TECHKIDS_ILLUSTRATIONS = [
    'scratch' => 'course-scratch', 'digital-marketing' => 'course-digital-marketing', 'python' => 'course-python',
    'computer-literacy' => 'course-office', 'mobile-app-development' => 'course-mobile-app', 'game-development' => 'course-game-dev',
    'web-design' => 'course-web', 'iot-and-robotics' => 'course-robotics', 'data-science' => 'course-data-science',
];

/** Courses that borrow another track's photo, so courses sharing a track still look different side by side (also in the tk_tracks seed). */
const TECHKIDS_COURSE_PHOTOS = ['game-development' => 'networking'];

/**
 * The 24 skill tracks in the client's order: code => ['title', 'image', 'status' (live|coming), 'courses' => [slug, ...]].
 * Read from tk_tracks and tk_track_courses (seeded from config/techkids_tracks.php); the config file is used when the
 * database is not reachable or not yet seeded.
 */
function techkids_tracks(): array
{
    static $tracks = null;
    if ($tracks !== null) {
        return $tracks;
    }
    $rows = site_safe(fn () => db_all('SELECT t.code, t.title, t.photo_url, t.status, c.course_slug FROM tk_tracks t
        LEFT JOIN tk_track_courses c ON c.track_code = t.code WHERE t.status <> \'retired\' ORDER BY t.sort_order, c.sort_order'), []);
    $tracks = [];
    foreach ($rows as $r) {
        $tracks[$r['code']] ??= ['title' => (string) $r['title'], 'image' => (string) $r['photo_url'], 'status' => (string) $r['status'], 'courses' => []];
        if ($r['course_slug'] !== null) {
            $tracks[$r['code']]['courses'][] = (string) $r['course_slug'];
        }
    }
    if ($tracks === []) {
        $titles = t_list('marketing.techkids.tracks.items');
        foreach ((array) config('techkids_tracks') as $code => $t) {
            $tracks[(string) $code] = ['title' => (string) ($titles[$code] ?? $code), 'image' => (string) $t['image'], 'status' => $t['courses'] ? 'live' : 'coming', 'courses' => $t['courses']];
        }
    }
    return $tracks;
}

/** A usable photo URL: a self-hosted path that exists, or an https URL; else ''. */
function techkids_photo_url(string $url): string
{
    if (str_starts_with($url, '/')) {
        return is_file(IQS_ROOT . '/public' . $url) ? $url : '';
    }
    return str_starts_with($url, 'https://') ? $url : '';
}

/** Photo URL for a skill track: the self-hosted copy once fetched, else the Unsplash URL from config/techkids_tracks.php. */
function techkids_track_image(string $key): string
{
    return techkids_photo_url('/assets/img/courses/' . $key . '.jpg')
        ?: techkids_photo_url((string) (techkids_tracks()[$key]['image'] ?? ''))
        ?: (string) config("techkids_tracks.$key.image", '');
}

/** The skill track whose photo a course uses (the first track that lists it), or null. */
function techkids_course_track(string $slug): ?string
{
    foreach (techkids_tracks() as $key => $track) {
        if (in_array($slug, $track['courses'], true)) {
            return (string) $key;
        }
    }
    return null;
}

/** Each published course's stored photo (tk_courses.photo_url), by slug. */
function techkids_course_photos(): array
{
    static $photos = null;
    return $photos ??= array_column(site_safe(fn () => db_all("SELECT slug, photo_url FROM tk_courses WHERE status = 'published'"), []), 'photo_url', 'slug');
}

/** Fallback illustration for a course (its own, or the TechKids one). */
function techkids_course_fallback(string $slug): string
{
    return '/assets/img/home/' . (TECHKIDS_ILLUSTRATIONS[$slug] ?? 'techkids') . '.svg';
}

/** Image for a course card: ['src' => photo or illustration, 'fallback' => illustration]. */
function techkids_course_image(string $slug): array
{
    $fallback = techkids_course_fallback($slug);
    $stored = techkids_photo_url((string) (techkids_course_photos()[$slug] ?? ''));
    if ($stored !== '') {
        return ['src' => $stored, 'fallback' => $fallback];
    }
    $track = TECHKIDS_COURSE_PHOTOS[$slug] ?? techkids_course_track($slug);
    return ['src' => $track !== null ? techkids_track_image($track) : $fallback, 'fallback' => $fallback];
}

/** Published courses, optionally filtered by tier, age and category. */
function techkids_courses(?string $tier = null, ?int $age = null, ?string $category = null): array
{
    $sql = 'SELECT slug, title, summary, category, tier, level, min_age, max_age, duration_weeks, runtime, photo_url, ' . TECHKIDS_FEE_SQL . " FROM tk_courses WHERE status = 'published'";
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

/** The course's tier and level as the client names them: "Pro-1", "Pro-2", "Elite-1", "Elite-2", "Genius" (PL-072). */
function techkids_level_label(array $course): string
{
    $tier = (string) ($course['tier'] ?? '');
    $name = t('common.tiers.' . $tier);
    return $tier === 'genius' || !isset($course['level']) ? $name : t('common.tier_level', ['tier' => $name, 'level' => (int) $course['level']]);
}

/** A course fee in kobo as "₦13,500"; '' when the course has no fee in the price book. */
function techkids_fee_label(mixed $feeMinor): string
{
    return is_numeric($feeMinor) ? '₦' . number_format(intdiv((int) $feeMinor, 100)) : '';
}

function techkids_course(string $slug): ?array
{
    return db_one('SELECT slug, title, summary, category, tier, level, min_age, max_age, duration_weeks, runtime, ' . TECHKIDS_FEE_SQL . " FROM tk_courses WHERE slug = ? AND status = 'published'", [$slug]);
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

/**
 * Can the learner open module $index? Module 1 is a free taster; the rest open once the course is bought (TechKids
 * courses are premium add-ons, not part of the StudyMate + MindGames plans — PL-064).
 */
function techkids_can_open(?array $profile, array $course, int $index): bool
{
    return $index === 0 || techkids_included($profile, $course);
}

/** Has the learner bought the whole course? */
function techkids_included(?array $profile, array $course): bool
{
    return techkids_owned($profile['id'] ?? null, (string) ($course['slug'] ?? ''));
}

/** True when the learner holds a current "techkids:<slug>" entitlement (bought from the cart, or granted by staff). */
function techkids_owned(?string $learnerId, string $slug): bool
{
    static $cache = [];
    if ($learnerId === null || $slug === '') {
        return false;
    }
    return $cache["$learnerId|$slug"] ??= db_one('SELECT 1 AS x FROM bil_entitlements WHERE learner_id = ? AND feature = ?
        AND starts_at <= UTC_TIMESTAMP(3) AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP(3)) LIMIT 1', [$learnerId, 'techkids:' . $slug]) !== null;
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
    db_tx(function () use ($profile, $courseId, $done, $pct, $courseDone, $passed, $slug, $index, $module, $course, $correct): void {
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
            if (isset($m['media']) && count(lesson_media($m['media'])) !== count((array) $m['media'])) {
                $problems[] = "$slug#$i: a media entry has an unknown type, no title or a missing file (PL-086)";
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

/* ------------------------------------------------------------------------------------------------------------------
 * Projects and portfolio (step 1.3): a learner plans their own project on a board (to do, doing, done) and moves cards
 * with buttons, so the board works by keyboard and screen reader (accessibility.md AX-11). Finished projects and
 * completed courses can go in the portfolio, seen by the learner and their adults (class visibility adds teachers).
 * ---------------------------------------------------------------------------------------------------------------- */

const TK_COLUMNS = ['todo', 'doing', 'done'];
const TK_STARTER_TASKS = ['Decide what your project will do', 'Build a first small version', 'Test it with someone', 'Improve it from what you learned', 'Show it to your family or class'];

function tk_projects_for(array $profile): array
{
    return db_all("SELECT p.*, (SELECT COUNT(*) FROM tk_project_tasks t WHERE t.project_id = p.id) AS tasks,
                          (SELECT COUNT(*) FROM tk_project_tasks t WHERE t.project_id = p.id AND t.column_code = 'done') AS done_tasks
                   FROM tk_projects p WHERE p.learner_id = ? AND p.status <> 'archived' ORDER BY p.status, p.updated_at DESC", [$profile['id']]);
}

/** One of the learner's projects with its tasks by column, or null. */
function tk_project(array $profile, string $id): ?array
{
    $p = db_one('SELECT * FROM tk_projects WHERE id = ? AND learner_id = ?', [$id, $profile['id']]);
    if ($p === null) {
        return null;
    }
    $p['columns'] = array_fill_keys(TK_COLUMNS, []);
    foreach (db_all('SELECT * FROM tk_project_tasks WHERE project_id = ? ORDER BY position, created_at', [$id]) as $t) {
        $p['columns'][$t['column_code']][] = $t;
    }
    return $p;
}

/** @return array{ok:bool, errors?:array, id?:string} */
function tk_project_create(array $profile, array $input): array
{
    $title = trim((string) ($input['title'] ?? ''));
    $goal = trim((string) ($input['goal'] ?? ''));
    $course = (string) ($input['course'] ?? '');
    $errors = [];
    if (mb_strlen($title) < 3 || mb_strlen($title) > 120) {
        $errors['title'] = t('learner.project_err_title');
    }
    if (mb_strlen($goal) > 500) {
        $errors['goal'] = t('learner.project_err_goal');
    }
    if ($course !== '' && techkids_course($course) === null) {
        $course = '';
    }
    if (!authz_has_consent($profile)) {
        $errors['title'] = t('learner.no_consent');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    db_tx(function () use ($profile, $id, $title, $goal, $course): void {
        db_exec('INSERT INTO tk_projects (id, org_id, learner_id, course_slug, title, goal) VALUES (?, ?, ?, ?, ?, ?)',
            [$id, $profile['org_id'], $profile['id'], $course ?: null, $title, $goal ?: null]);
        foreach (TK_STARTER_TASKS as $i => $task) {
            db_exec("INSERT INTO tk_project_tasks (id, project_id, title, column_code, position) VALUES (?, ?, ?, 'todo', ?)", [uuid7(), $id, $task, $i]);
        }
    });
    return ['ok' => true, 'id' => $id];
}

/** Next position at the end of a column. */
function tk_next_position(string $projectId, string $column): int
{
    return (int) (db_one('SELECT COALESCE(MAX(position), -1) + 1 AS n FROM tk_project_tasks WHERE project_id = ? AND column_code = ?', [$projectId, $column])['n'] ?? 0);
}

/**
 * Change a project board. Actions: add (title), left / right / up / down / delete (task), done, reopen.
 * @return array{ok:bool, error?:string}
 */
function tk_project_update(array $profile, string $projectId, string $action, array $input): array
{
    $p = tk_project($profile, $projectId);
    if ($p === null) {
        return ['ok' => false, 'error' => t('learner.project_missing')];
    }
    $task = null;
    if (in_array($action, ['left', 'right', 'up', 'down', 'delete'], true)) {
        $task = db_one('SELECT * FROM tk_project_tasks WHERE id = ? AND project_id = ?', [(string) ($input['task'] ?? ''), $projectId]);
        if ($task === null) {
            return ['ok' => false, 'error' => t('learner.project_missing')];
        }
    }
    switch ($action) {
        case 'add':
            $title = trim((string) ($input['title'] ?? ''));
            if (mb_strlen($title) < 2 || mb_strlen($title) > 140) {
                return ['ok' => false, 'error' => t('learner.project_err_task')];
            }
            db_exec("INSERT INTO tk_project_tasks (id, project_id, title, column_code, position) VALUES (?, ?, ?, 'todo', ?)", [uuid7(), $projectId, $title, tk_next_position($projectId, 'todo')]);
            break;
        case 'left':
        case 'right':
            $i = array_search($task['column_code'], TK_COLUMNS, true) + ($action === 'right' ? 1 : -1);
            if (isset(TK_COLUMNS[$i])) {
                db_exec('UPDATE tk_project_tasks SET column_code = ?, position = ? WHERE id = ?', [TK_COLUMNS[$i], tk_next_position($projectId, TK_COLUMNS[$i]), $task['id']]);
            }
            break;
        case 'up':
        case 'down':
            $col = array_values($p['columns'][$task['column_code']]);
            $k = array_search($task['id'], array_column($col, 'id'), true);
            $j = $k + ($action === 'down' ? 1 : -1);
            if ($k !== false && isset($col[$j])) {
                db_tx(function () use ($col, $k, $j): void {
                    db_exec('UPDATE tk_project_tasks SET position = ? WHERE id = ?', [$j, $col[$k]['id']]);
                    db_exec('UPDATE tk_project_tasks SET position = ? WHERE id = ?', [$k, $col[$j]['id']]);
                });
            }
            break;
        case 'delete':
            db_exec('DELETE FROM tk_project_tasks WHERE id = ?', [$task['id']]);
            break;
        case 'done':
            if ($p['status'] !== 'done') {
                db_exec("UPDATE tk_projects SET status = 'done', done_at = UTC_TIMESTAMP(3) WHERE id = ?", [$projectId]);
                learning_event($profile, 'techkids', 'completed', 'project', $projectId, true, null, 0, ['title' => $p['title'], 'course' => $p['course_slug']]);
            }
            break;
        case 'reopen':
            db_exec("UPDATE tk_projects SET status = 'active' WHERE id = ?", [$projectId]);
            break;
        case 'visibility':
            db_exec('UPDATE tk_projects SET visibility = ? WHERE id = ?', [($input['visibility'] ?? '') === 'class' ? 'class' : 'private', $projectId]);
            break;
        default:
            return ['ok' => false, 'error' => t('learner.project_missing')];
    }
    db_exec('UPDATE tk_projects SET updated_at = UTC_TIMESTAMP(3) WHERE id = ?', [$projectId]);
    return ['ok' => true];
}

/** Portfolio items, plus what could be added: finished projects and completed courses not yet in it. */
function tk_portfolio(array $profile): array
{
    $items = db_all('SELECT * FROM tk_portfolio_items WHERE learner_id = ? ORDER BY created_at DESC', [$profile['id']]);
    $have = array_flip(array_map(fn ($i) => $i['kind'] . ':' . $i['ref'], $items));
    $suggest = [];
    foreach (db_all("SELECT id, title FROM tk_projects WHERE learner_id = ? AND status = 'done'", [$profile['id']]) as $p) {
        if (!isset($have['project:' . $p['id']])) {
            $suggest[] = ['kind' => 'project', 'ref' => $p['id'], 'title' => $p['title']];
        }
    }
    foreach (db_all("SELECT c.slug, c.title FROM tk_enrollments e JOIN tk_courses c ON c.id = e.course_id WHERE e.learner_id = ? AND e.status = 'completed'", [$profile['id']]) as $c) {
        if (!isset($have['course:' . $c['slug']])) {
            $suggest[] = ['kind' => 'course', 'ref' => $c['slug'], 'title' => $c['title']];
        }
    }
    return ['items' => $items, 'suggest' => $suggest];
}

/** Add a finished project or completed course to the portfolio, or remove an item. */
function tk_portfolio_change(array $profile, string $action, string $kind, string $ref, string $note = ''): bool
{
    if ($action === 'remove') {
        return db_exec('DELETE FROM tk_portfolio_items WHERE learner_id = ? AND kind = ? AND ref = ?', [$profile['id'], $kind, $ref]) > 0;
    }
    foreach (tk_portfolio($profile)['suggest'] as $s) {
        if ($s['kind'] === $kind && $s['ref'] === $ref) {
            db_exec('INSERT IGNORE INTO tk_portfolio_items (id, org_id, learner_id, kind, ref, title, note) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [uuid7(), $profile['org_id'], $profile['id'], $kind, $ref, $s['title'], mb_substr(trim($note), 0, 500) ?: null]);
            return true;
        }
    }
    return false;
}

// --- code lab: HTML and CSS projects with a script-free preview (step 1.3) -------------------------------------------

const TK_LAB_MAX = 20000;
const TK_LAB_STARTER = "<h1>My first page</h1>\n<p>Hello! Change this text.</p>\n\n<style>\n  body { font-family: sans-serif; background: #fff7fb; }\n  h1 { color: #b51f7d; }\n</style>";

function tk_lab_projects(array $profile): array
{
    return db_all('SELECT id, title, language, shared_at, updated_at FROM tk_lab_runs WHERE learner_id = ? ORDER BY updated_at DESC LIMIT 50', [$profile['id']]);
}

function tk_lab_project(array $profile, string $id): ?array
{
    return db_one('SELECT * FROM tk_lab_runs WHERE id = ? AND learner_id = ?', [$id, $profile['id']]);
}

/** Create or save a project (the learner's own only). @return array{ok:bool, error?:string, id?:string} */
function tk_lab_save(array $profile, string $title, string $code, ?string $id = null): array
{
    $title = trim($title) === '' ? t('techkids.lab_untitled') : mb_substr(trim($title), 0, 120);
    if (strlen($code) > TK_LAB_MAX) {
        return ['ok' => false, 'error' => 'too_long'];
    }
    if ($id === null) {
        if ((int) (db_one('SELECT COUNT(*) AS n FROM tk_lab_runs WHERE learner_id = ?', [$profile['id']])['n'] ?? 0) >= 50) {
            return ['ok' => false, 'error' => 'too_many'];
        }
        $id = uuid7();
        db_exec("INSERT INTO tk_lab_runs (id, learner_id, org_id, title, language, code) VALUES (?, ?, ?, ?, 'html', ?)", [$id, $profile['id'], $profile['org_id'], $title, $code]);
        learning_event($profile, 'techkids', 'started', 'lab_project', $id);
    } elseif (db_exec('UPDATE tk_lab_runs SET title = ?, code = ? WHERE id = ? AND learner_id = ?', [$title, $code, $id, $profile['id']]) === 0
              && tk_lab_project($profile, $id) === null) {
        return ['ok' => false, 'error' => 'missing'];
    }
    return ['ok' => true, 'id' => $id];
}

/** Share a project to the learner's private portfolio (once). */
function tk_lab_share(array $profile, string $id): bool
{
    $p = tk_lab_project($profile, $id);
    if ($p === null || $p['shared_at'] !== null) {
        return false;
    }
    db_tx(function () use ($profile, $p): void {
        db_exec("INSERT INTO tk_portfolio_items (id, org_id, learner_id, kind, ref, title, note) VALUES (?, ?, ?, 'project', ?, ?, ?)",
            [uuid7(), $profile['org_id'], $profile['id'], 'lab:' . $p['id'], mb_substr($p['title'], 0, 160), t('techkids.lab_portfolio_note')]);
        db_exec('UPDATE tk_lab_runs SET shared_at = UTC_TIMESTAMP(3) WHERE id = ?', [$p['id']]);
    });
    learning_event($profile, 'techkids', 'completed', 'lab_project', $id, true);
    return true;
}

/**
 * The learner's page as a standalone document for the preview frame. Scripts, event handlers, embedded frames and
 * javascript: links are removed (the preview also runs in a sandbox with a CSP that allows no scripts at all).
 */
function tk_lab_document(string $code): string
{
    $clean = preg_replace([
        '#<\s*(script|iframe|object|embed|frame|frameset|base|meta|link)\b[^>]*>.*?<\s*/\s*\1\s*>#is',
        '#<\s*(script|iframe|object|embed|frame|frameset|base|meta|link)\b[^>]*/?>#is',
        '#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i',
        '#(href|src|action)\s*=\s*(["\']?)\s*javascript:[^"\'\s>]*\2#i',
    ], ['', '', '', '$1="#"'], $code) ?? '';
    return "<!doctype html>\n<html lang=\"en\"><head><meta charset=\"utf-8\"><title>Preview</title></head><body>\n" . $clean . "\n</body></html>\n";
}

// --- PL-085: TechKids at a glance, Activity, and the read-only portfolio link ---------------------------------------

const TK_SHARE_DAYS = [7, 30, 90];

/**
 * Counts for the TechKids header: courses in progress and completed, modules passed, projects finished, code-lab pages
 * and portfolio items.
 * @return array{courses:int, completed:int, modules:int, projects:int, pages:int, portfolio:int}
 */
function tk_stats(?array $profile): array
{
    $out = ['courses' => 0, 'completed' => 0, 'modules' => 0, 'projects' => 0, 'pages' => 0, 'portfolio' => 0];
    if ($profile === null) {
        return $out;
    }
    foreach (techkids_enrollments_for($profile['id']) as $e) {
        $out[$e['status'] === 'completed' ? 'completed' : 'courses']++;
        $out['modules'] += count($e['completed_modules']);
    }
    $id = $profile['id'];
    $out['projects'] = (int) (db_one("SELECT COUNT(*) AS n FROM tk_projects WHERE learner_id = ? AND status = 'done'", [$id])['n'] ?? 0);
    $out['pages'] = (int) (db_one('SELECT COUNT(*) AS n FROM tk_lab_runs WHERE learner_id = ?', [$id])['n'] ?? 0);
    $out['portfolio'] = (int) (db_one('SELECT COUNT(*) AS n FROM tk_portfolio_items WHERE learner_id = ?', [$id])['n'] ?? 0);
    return $out;
}

/**
 * The learner's TechKids activity, newest first, from their own TechKids records: courses started and completed,
 * module quizzes passed, projects started and finished, project tasks done, code-lab pages made and shared, portfolio
 * items added and certificates.
 * @return list<array{at:string, kind:string, icon:string, title:string, detail:string, href:string}>
 */
function tk_activity(array $profile, int $limit = 60): array
{
    $id = $profile['id'];
    $rows = [];
    $add = function (?string $at, string $kind, string $icon, string $title, string $detail = '', string $href = '') use (&$rows): void {
        if ($at !== null && $at !== '') {
            $rows[] = ['at' => substr($at, 0, 19), 'kind' => $kind, 'icon' => $icon, 'title' => $title, 'detail' => $detail, 'href' => $href];
        }
    };
    foreach (techkids_enrollments_for($id) as $slug => $e) {
        $c = techkids_course((string) $slug);
        $name = $c['title'] ?? (string) $slug;
        $href = '/learn/techkids/course?slug=' . rawurlencode((string) $slug);
        $add($e['started_at'], 'course_started', 'play', $name, '', $href);
        if ($e['status'] === 'completed') {
            $add($e['completed_at'], 'course_completed', 'award', $name, '', $href);
        }
        $mods = techkids_modules((string) $slug)['modules'];
        foreach ($e['completed_modules'] as $i => $m) {
            $add((string) ($m['at'] ?? ''), 'module_passed', 'check', (string) ($mods[(int) $i]['title'] ?? t('learner.module_n', ['n' => (int) $i + 1])),
                $name . ' · ' . t('learner.tk_act_score', ['n' => (int) ($m['score'] ?? 0)]), $href . '&m=' . (int) $i);
        }
    }
    foreach (db_all("SELECT id, title, status, created_at, done_at FROM tk_projects WHERE learner_id = ? AND status <> 'archived'", [$id]) as $p) {
        $href = '/learn/techkids/project?id=' . rawurlencode((string) $p['id']);
        $add($p['created_at'], 'project_started', 'kanban', (string) $p['title'], '', $href);
        if ($p['status'] === 'done') {
            $add($p['done_at'], 'project_done', 'flag', (string) $p['title'], '', $href);
        }
    }
    foreach (db_all("SELECT t.title, t.updated_at, p.id, p.title AS project FROM tk_project_tasks t JOIN tk_projects p ON p.id = t.project_id
                     WHERE p.learner_id = ? AND p.status <> 'archived' AND t.column_code = 'done' ORDER BY t.updated_at DESC LIMIT 30", [$id]) as $t) {
        $add($t['updated_at'], 'task_done', 'target', (string) $t['title'], (string) $t['project'], '/learn/techkids/project?id=' . rawurlencode((string) $t['id']));
    }
    foreach (db_all('SELECT id, title, created_at, shared_at FROM tk_lab_runs WHERE learner_id = ?', [$id]) as $l) {
        $href = '/learn/techkids/lab?id=' . rawurlencode((string) $l['id']);
        $add($l['created_at'], 'page_made', 'code', (string) $l['title'], '', $href);
        $add($l['shared_at'], 'page_shared', 'share', (string) $l['title'], '', '/learn/techkids/portfolio');
    }
    foreach (db_all('SELECT title, created_at FROM tk_portfolio_items WHERE learner_id = ?', [$id]) as $it) {
        $add($it['created_at'], 'portfolio_added', 'star', (string) $it['title'], '', '/learn/techkids/portfolio');
    }
    foreach (db_all('SELECT c.title, x.issued_at FROM tk_certificates x JOIN tk_courses c ON c.id = x.course_id WHERE x.learner_id = ? AND x.revoked_at IS NULL', [$id]) as $x) {
        $add($x['issued_at'], 'certificate', 'award', (string) $x['title']);
    }
    // a lab page shared to the portfolio is listed once, as shared
    $rows = array_values(array_filter($rows, fn ($r) => !($r['kind'] === 'portfolio_added' && in_array($r['title'], array_column(array_filter($rows, fn ($x) => $x['kind'] === 'page_shared'), 'title'), true))));
    usort($rows, fn ($a, $b) => [$b['at'], $a['kind']] <=> [$a['at'], $b['kind']]);
    return array_slice($rows, 0, max(1, $limit));
}

/**
 * The portfolio as it is shown (to the learner, their adults and a read-only link): each item with its story, and the
 * skills the learner has shown. A project's story is its goal and the milestones finished on its board; a code-lab
 * page's story is the learner's note; a completed course lists its learning outcomes as skills.
 * @return array{items:list<array<string,mixed>>, skills:list<string>, stats:array<string,int>}
 */
function tk_portfolio_view(array $profile): array
{
    $items = [];
    $skills = [];
    foreach (db_all('SELECT * FROM tk_portfolio_items WHERE learner_id = ? ORDER BY created_at DESC', [$profile['id']]) as $it) {
        $it['story'] = [];
        $it['milestones'] = [];
        $it['skills'] = [];
        $it['kind_label'] = $it['kind'];
        if ($it['kind'] === 'course') {
            $c = techkids_course((string) $it['ref']);
            $it['skills'] = array_values((array) (techkids_outline((string) $it['ref'])['Learning outcomes'] ?? []));
            $it['subtitle'] = $c !== null ? techkids_level_label($c) : '';
            $skills = array_merge($skills, $it['skills']);
        } elseif (str_starts_with((string) $it['ref'], 'lab:')) {
            $it['kind_label'] = 'page';
            $it['subtitle'] = '';
        } else {
            $p = db_one('SELECT goal, done_at, course_slug FROM tk_projects WHERE id = ? AND learner_id = ?', [$it['ref'], $profile['id']]);
            if ($p !== null) {
                if (!empty($p['goal'])) {
                    $it['story'][] = (string) $p['goal'];
                }
                $it['milestones'] = array_column(db_all("SELECT title FROM tk_project_tasks WHERE project_id = ? AND column_code = 'done' ORDER BY position, created_at LIMIT 12", [$it['ref']]), 'title');
                $course = $p['course_slug'] ? techkids_course((string) $p['course_slug']) : null;
                $it['subtitle'] = $course['title'] ?? '';
            }
        }
        $items[] = $it;
    }
    $stats = tk_stats($profile);
    return ['items' => $items, 'skills' => array_values(array_unique($skills)), 'stats' => $stats];
}

/** Who may create or turn off a read-only portfolio link: a guardian, or the learner when they are an adult (as for reports). */
function tk_portfolio_can_share(array $user, array $profile): bool
{
    return can($user, 'report.share', ['learner' => (string) $profile['id']]);
}

/** The learner's live portfolio link (one at a time), or null. */
function tk_portfolio_share_active(string $learnerId): ?array
{
    return db_one('SELECT id, expires_at, view_count, last_viewed_at, created_at FROM tk_portfolio_shares
                   WHERE learner_id = ? AND revoked_at IS NULL AND expires_at > CURRENT_TIMESTAMP(3) ORDER BY created_at DESC LIMIT 1', [$learnerId]);
}

/** Create a read-only portfolio link (any older one is turned off). Returns the raw token; only its hash is stored. */
function tk_portfolio_share_create(array $user, array $profile, int $days): string
{
    $token = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
    $days = in_array($days, TK_SHARE_DAYS, true) ? $days : 30;
    db_tx(function () use ($user, $profile, $token, $days): void {
        db_exec('UPDATE tk_portfolio_shares SET revoked_at = CURRENT_TIMESTAMP(3) WHERE learner_id = ? AND revoked_at IS NULL', [$profile['id']]);
        db_exec('INSERT INTO tk_portfolio_shares (id, org_id, learner_id, token_hash, created_by, expires_at) VALUES (?, ?, ?, ?, ?, DATE_ADD(CURRENT_TIMESTAMP(3), INTERVAL ? DAY))',
            [uuid7(), $profile['org_id'], $profile['id'], hash('sha256', $token, true), $user['id'], $days]);
    });
    audit('portfolio.shared', 'user', $user['id'], 'learner', $profile['id'], ['expires_days' => $days], $profile['org_id']);
    return $token;
}

/** Turn off the learner's portfolio link. */
function tk_portfolio_share_revoke(array $user, array $profile): bool
{
    $n = db_exec('UPDATE tk_portfolio_shares SET revoked_at = CURRENT_TIMESTAMP(3) WHERE learner_id = ? AND revoked_at IS NULL', [$profile['id']]);
    if ($n > 0) {
        audit('portfolio.share_revoked', 'user', $user['id'], 'learner', $profile['id'], [], $profile['org_id']);
    }
    return $n > 0;
}

/** The active learner behind a live portfolio token (the view is counted), or null. */
function tk_portfolio_share_open(string $token): ?array
{
    if (!preg_match('/^[A-Za-z0-9_-]{32}$/', $token)) {
        return null;
    }
    $share = db_one('SELECT * FROM tk_portfolio_shares WHERE token_hash = ? AND revoked_at IS NULL AND expires_at > CURRENT_TIMESTAMP(3)', [hash('sha256', $token, true)]);
    if ($share === null) {
        return null;
    }
    db_exec('UPDATE tk_portfolio_shares SET view_count = view_count + 1, last_viewed_at = CURRENT_TIMESTAMP(3) WHERE id = ?', [$share['id']]);
    return db_one("SELECT * FROM prf_learner_profiles WHERE id = ? AND status = 'active'", [$share['learner_id']]);
}
