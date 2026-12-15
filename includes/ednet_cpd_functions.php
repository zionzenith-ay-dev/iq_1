<?php
/**
 * IQSkool — EdNet courses: catalogue, enrolment, lessons with short quizzes, progress, completion, CPD hours and
 * signed certificates. Courses serve educators, parents, school leaders, children's homes, special-needs carers
 * and managers. Content lives in content/ednet/cpd/<slug>/course.json; progress in en_cpd_enrollments.
 * A module counts as complete when its quiz is passed (2 of 3 correct); finishing every module issues a certificate.
 * Courses are booked one at a time for 3, 6 or 12 months (checkout type=course); access ends at the expiry date and
 * progress is kept, so booking again continues where the learner stopped.
 * Spec: docs/ARCHITECTURE.md §8.6 · docs/DATABASE.md §5.11 · content/ednet/cpd/
 */
declare(strict_types=1);

const CPD_AUDIENCES = ['educators', 'parents', 'school_leaders', 'childrens_homes', 'special_needs', 'management'];
const CPD_PASS_MARK = 2;

/** All courses (content + DB id), in catalogue order. */
function cpd_catalog(): array
{
    static $all = null;
    if ($all !== null) {
        return $all;
    }
    $rows = array_column(db_all('SELECT id, slug, status, sort_order FROM en_cpd_courses ORDER BY sort_order'), null, 'slug');
    $all = [];
    foreach (glob(IQS_ROOT . '/content/ednet/cpd/*/course.json') ?: [] as $file) {
        $c = json_decode((string) file_get_contents($file), true);
        if (!is_array($c) || !isset($rows[$c['slug']])) {
            continue;   // not seeded yet
        }
        $c['id'] = $rows[$c['slug']]['id'];
        $c['status'] = $rows[$c['slug']]['status'];
        $c['sort'] = (int) $rows[$c['slug']]['sort_order'];
        $all[$c['slug']] = $c;
    }
    uasort($all, fn ($a, $b) => $a['sort'] <=> $b['sort']);
    return $all;
}

function cpd_course(string $slug): ?array
{
    return cpd_catalog()[$slug] ?? null;
}

/** slug => title for published courses (for goal pickers). */
function cpd_course_options(): array
{
    return array_map(fn ($c) => $c['title'], array_filter(cpd_catalog(), fn ($c) => $c['status'] === 'published'));
}

/** The user's enrolment in a course, with decoded completed modules, or null. */
function cpd_enrollment(string $userId, string $courseId): ?array
{
    $e = db_one('SELECT * FROM en_cpd_enrollments WHERE educator_id = ? AND course_id = ?', [$userId, $courseId]);
    if ($e !== null) {
        $e['completed_modules'] = json_decode((string) $e['completed_modules'], true) ?: [];
    }
    return $e;
}

/** All of the user's enrolments keyed by course slug. */
function cpd_enrollments_for(string $userId): array
{
    $bySlug = [];
    $ids = array_column(cpd_catalog(), 'slug', 'id');
    foreach (db_all('SELECT * FROM en_cpd_enrollments WHERE educator_id = ?', [$userId]) as $e) {
        if (isset($ids[$e['course_id']])) {
            $e['completed_modules'] = json_decode((string) $e['completed_modules'], true) ?: [];
            $bySlug[$ids[$e['course_id']]] = $e;
        }
    }
    return $bySlug;
}

/** Enrol after a paid booking (billing_fulfil_line) or when access already exists. */
function cpd_enroll(array $user, string $slug): bool
{
    $c = cpd_course($slug);
    if ($c === null || $c['status'] !== 'published' || !empty($user['is_child']) || course_access_until($user['id'], $slug) === null) {
        return false;
    }
    $org = db_one("SELECT org_id FROM org_memberships WHERE user_id = ? AND status = 'active' ORDER BY role = 'teacher' DESC LIMIT 1", [$user['id']]);
    $n = db_exec("INSERT IGNORE INTO en_cpd_enrollments (educator_id, course_id, org_id, status) VALUES (?, ?, ?, 'active')", [$user['id'], $c['id'], $org['org_id'] ?? null]);
    if ($n > 0) {
        audit('cpd.enrolled', 'user', $user['id'], 'cpd_course', $c['id'], ['slug' => $slug]);
        emit_event('cpd.enrolled', 'cpd_course', $c['id'], ['slug' => $slug], $org['org_id'] ?? null);
    }
    return true;
}

/**
 * Mark a module's quiz. Passing (2 of 3) completes the module; completing every module completes the course,
 * logs CPD hours and issues a signed certificate.
 * @return array{ok:bool, error?:string, correct?:int, total?:int, passed?:bool, results?:array, course_completed?:bool, certificate?:string}
 */
function cpd_submit_quiz(array $user, string $slug, int $moduleIndex, array $answers): array
{
    $c = cpd_course($slug);
    $e = $c ? cpd_enrollment($user['id'], $c['id']) : null;
    $module = $c['modules'][$moduleIndex] ?? null;
    if ($c === null || $e === null || $module === null) {
        return ['ok' => false, 'error' => t('cpd.not_enrolled')];
    }
    if (course_access_until($user['id'], $slug) === null) {
        return ['ok' => false, 'error' => t('billing.access_expired')];
    }
    $results = [];
    $correct = 0;
    foreach ($module['quiz'] as $i => $q) {
        $given = isset($answers[$i]) && $answers[$i] !== '' ? (int) $answers[$i] : -1;
        $ok = $given === (int) $q['answer'];
        $correct += $ok ? 1 : 0;
        $results[$i] = ['given' => $given, 'correct' => $ok];
    }
    $passed = $correct >= min(CPD_PASS_MARK, count($module['quiz']));
    $completed = $e['completed_modules'];
    if ($passed) {
        $completed[(string) $moduleIndex] = ['score' => $correct, 'at' => gmdate('Y-m-d H:i:s')];
    }
    $progress = round(100 * count($completed) / max(1, count($c['modules'])), 1);
    $courseDone = $passed && count($completed) >= count($c['modules']) && $e['status'] !== 'completed';
    $certificate = null;
    db_tx(function () use ($user, $c, $completed, $progress, $courseDone, &$certificate): void {
        db_exec('UPDATE en_cpd_enrollments SET completed_modules = ?, progress_pct = ?' . ($courseDone ? ", status = 'completed', completed_at = CURRENT_TIMESTAMP(3)" : '')
            . ' WHERE educator_id = ? AND course_id = ?', [json_encode($completed, JSON_FORCE_OBJECT), $progress, $user['id'], $c['id']]);
        if ($courseDone) {
            db_exec("INSERT INTO en_cpd_log (id, educator_id, source, ref_id, title, hours, occurred_on) VALUES (?, ?, 'iqskool_course', ?, ?, ?, CURRENT_DATE)",
                [uuid7(), $user['id'], $c['id'], $c['title'], $c['hours']]);
            $certificate = cred_issue('cpd.' . $c['slug'], $user['id'], (string) $user['name'],
                ['course' => $c['title'], 'course_slug' => $c['slug'], 'cpd_hours' => $c['hours'], 'modules' => count($c['modules'])]);
        }
    });
    audit($passed ? 'cpd.module_passed' : 'cpd.module_failed', 'user', $user['id'], 'cpd_course', $c['id'], ['module' => $moduleIndex, 'score' => $correct]);
    if ($courseDone) {
        emit_event('cpd.completed', 'cpd_course', $c['id'], ['slug' => $c['slug'], 'hours' => $c['hours'], 'educator_id' => $user['id'], 'certificate' => $certificate]);
    }
    return ['ok' => true, 'correct' => $correct, 'total' => count($module['quiz']), 'passed' => $passed, 'results' => $results,
            'course_completed' => $courseDone, 'certificate' => $certificate];
}

/** Total CPD hours logged by a user (all sources). */
function cpd_hours(string $userId): float
{
    return (float) (db_one('SELECT COALESCE(SUM(hours), 0) AS h FROM en_cpd_log WHERE educator_id = ?', [$userId])['h'] ?? 0);
}

/** Course progress for every teacher in the admin's schools/clubs. */
function cpd_staff_progress(string $adminId): array
{
    $orgs = array_column(appraisal_admin_orgs($adminId), 'id');
    if ($orgs === []) {
        return [];
    }
    $in = implode(',', array_fill(0, count($orgs), '?'));
    $staff = db_all("SELECT DISTINCT u.id, u.display_name FROM org_memberships m JOIN acc_users u ON u.id = m.user_id
                     WHERE m.org_id IN ($in) AND m.role IN ('teacher','appraiser','school_admin') AND m.status = 'active' ORDER BY u.display_name", $orgs);
    foreach ($staff as &$s) {
        $s['enrolments'] = cpd_enrollments_for($s['id']);
        $s['hours'] = cpd_hours($s['id']);
    }
    return $staff;
}

/**
 * Published EdNet courses with their 3-, 6- and 12-month prices from the price book, for the EdNet pop-up on /pricing
 * (PL-069): slug => [title, hours, category, prices => [3 => kobo, 6 => kobo, 12 => kobo]]. Courses with no price are left out.
 */
function cpd_price_list(): array
{
    $out = [];
    foreach (cpd_catalog() as $slug => $c) {
        if ($c['status'] !== 'published') {
            continue;
        }
        $prices = [];
        foreach ([3, 6, 12] as $m) {
            $p = billing_price('course.' . $slug, $m);
            if ($p !== null) {
                $prices[$m] = (int) $p['amount_minor'];
            }
        }
        if (isset($prices[3])) {
            $out[$slug] = ['title' => (string) $c['title'], 'hours' => (int) ($c['hours'] ?? 0), 'category' => (string) ($c['category'] ?? ''), 'prices' => $prices];
        }
    }
    return $out;
}
