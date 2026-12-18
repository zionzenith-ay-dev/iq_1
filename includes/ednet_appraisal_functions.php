<?php
/**
 * IQSkool — EdNet educator appraisal: frameworks, cycles, self-review, evidence, development goals, lesson
 * observations, appraiser review and sign-off. Independent teachers and tutors can run a self-appraisal.
 *
 * Rules: people enter every rating (AI never scores educators); educators see everything written about them;
 * appraisers act only inside their organisation; every change is audited.
 * Flow (school): not_started → self_review (educator saving) → manager_review (self-review submitted) →
 *   appraiser signs (manager_signed_at) → educator adds a comment and acknowledges → signed_off.
 * Flow (self): self_review → signed_off when the educator completes it.
 * Spec: docs/ARCHITECTURE.md §8.6 · docs/DATABASE.md §5.11 · docs/roles.md
 */
declare(strict_types=1);

const APPRAISAL_EVIDENCE_KINDS = ['lesson_plan', 'learner_work', 'cpd_record', 'credential', 'class_outcomes', 'survey_summary', 'other'];

function appraisal_framework(?string $id = null): ?array
{
    $row = $id !== null
        ? db_one('SELECT * FROM en_appraisal_frameworks WHERE id = ?', [$id])
        : db_one("SELECT * FROM en_appraisal_frameworks WHERE org_id IS NULL AND status = 'active' ORDER BY version DESC LIMIT 1");
    if ($row !== null) {
        $row['standards'] = json_decode((string) $row['standards'], true);
    }
    return $row;
}

/** All indicator codes of a framework, in order. */
function appraisal_indicator_codes(array $framework): array
{
    $codes = [];
    foreach ($framework['standards']['domains'] as $d) {
        foreach ($d['indicators'] as $i) {
            $codes[] = $i['code'];
        }
    }
    return $codes;
}

/** Organisations where the user is a school/club admin. */
function appraisal_admin_orgs(string $userId): array
{
    return db_all("SELECT o.id, o.name FROM org_organizations o JOIN org_memberships m ON m.org_id = o.id
                   WHERE m.user_id = ? AND m.role = 'school_admin' AND m.status = 'active' AND o.type IN ('school','club','tutor_org') ORDER BY o.name", [$userId]);
}

/** One appraisal with cycle, framework, people and decoded ratings. */
function appraisal_get(string $id): ?array
{
    $a = db_one('SELECT a.*, c.name AS cycle_name, c.kind AS cycle_kind, c.opens_on, c.closes_on, c.status AS cycle_status, c.framework_id,
                        o.name AS org_name, e.display_name AS educator_name, e.email AS educator_email, r.display_name AS appraiser_name
                 FROM en_appraisals a JOIN en_appraisal_cycles c ON c.id = a.cycle_id JOIN org_organizations o ON o.id = a.org_id
                 JOIN acc_users e ON e.id = a.educator_id JOIN acc_users r ON r.id = a.appraiser_id WHERE a.id = ?', [$id]);
    if ($a === null) {
        return null;
    }
    $a['ratings'] = json_decode((string) ($a['ratings'] ?? '{}'), true) ?: [];
    $a['framework'] = appraisal_framework($a['framework_id']);
    return $a;
}

/** What the user may do with an appraisal: view | educator | appraiser (null = no access). */
function appraisal_access(array $user, array $a): ?string
{
    if ($a['educator_id'] === $user['id']) {
        return $a['cycle_kind'] === 'self' ? 'self' : 'educator';
    }
    if ($a['appraiser_id'] === $user['id'] || in_array($a['org_id'], array_column(appraisal_admin_orgs($user['id']), 'id'), true)) {
        return 'appraiser';
    }
    return null;
}

/** Appraisals where the user is the educator. */
function appraisal_list_for_educator(string $userId): array
{
    return db_all('SELECT a.id, a.status, a.manager_signed_at, a.signed_off_at, c.name AS cycle_name, c.kind, c.closes_on, o.name AS org_name, r.display_name AS appraiser_name
                   FROM en_appraisals a JOIN en_appraisal_cycles c ON c.id = a.cycle_id JOIN org_organizations o ON o.id = a.org_id
                   JOIN acc_users r ON r.id = a.appraiser_id WHERE a.educator_id = ? ORDER BY c.opens_on DESC', [$userId]);
}

/** Cycles in the admin's organisations with progress counts. */
function appraisal_cycles_for_admin(string $userId): array
{
    $orgs = array_column(appraisal_admin_orgs($userId), 'id');
    if ($orgs === []) {
        return [];
    }
    $in = implode(',', array_fill(0, count($orgs), '?'));
    return db_all("SELECT c.*, o.name AS org_name, COUNT(a.id) AS total,
                          SUM(a.status IN ('not_started','self_review')) AS with_educator, SUM(a.status = 'manager_review' AND a.manager_signed_at IS NULL) AS with_appraiser,
                          SUM(a.manager_signed_at IS NOT NULL AND a.status <> 'signed_off') AS awaiting_ack, SUM(a.status = 'signed_off') AS signed_off
                   FROM en_appraisal_cycles c JOIN org_organizations o ON o.id = c.org_id LEFT JOIN en_appraisals a ON a.cycle_id = c.id
                   WHERE c.org_id IN ($in) AND c.kind = 'school' GROUP BY c.id ORDER BY c.opens_on DESC", $orgs);
}

function appraisal_list_for_cycle(string $cycleId): array
{
    return db_all('SELECT a.id, a.status, a.manager_signed_at, a.self_submitted_at, u.display_name AS educator_name,
                          (SELECT COUNT(*) FROM en_observations ob WHERE ob.appraisal_id = a.id) AS observations
                   FROM en_appraisals a JOIN acc_users u ON u.id = a.educator_id WHERE a.cycle_id = ? ORDER BY u.display_name', [$cycleId]);
}

/** Open school appraisals an admin can observe (for the observation form's picker). */
function appraisal_observable_for_admin(string $userId): array
{
    $orgs = array_column(appraisal_admin_orgs($userId), 'id');
    if ($orgs === []) {
        return [];
    }
    $in = implode(',', array_fill(0, count($orgs), '?'));
    return db_all("SELECT a.id, u.display_name AS educator_name, c.name AS cycle_name FROM en_appraisals a
                   JOIN en_appraisal_cycles c ON c.id = a.cycle_id JOIN acc_users u ON u.id = a.educator_id
                   WHERE a.org_id IN ($in) AND c.status = 'open' AND a.status <> 'signed_off' ORDER BY u.display_name", $orgs);
}

/**
 * A school, club or tutor-network admin opens a cycle; every active teacher (or tutor) in the organisation gets an
 * appraisal with the admin as appraiser. Tutor-network appraisals feed the marketplace ranking (marketplace_functions.php).
 * @return array{ok:bool, errors?:array, cycle_id?:string, count?:int}
 */
function appraisal_cycle_create(string $adminId, array $input): array
{
    [$clean, $errors] = validate($input, ['org_id' => 'required', 'name' => 'required|min:3|max:160', 'opens_on' => 'required', 'closes_on' => 'required']);
    if (!in_array($clean['org_id'], array_column(appraisal_admin_orgs($adminId), 'id'), true)) {
        $errors['org_id'] = t('appraisal.not_admin');
    }
    foreach (['opens_on', 'closes_on'] as $f) {
        if (!isset($errors[$f]) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $clean[$f])) {
            $errors[$f] = t('appraisal.date_format');
        }
    }
    if ($errors === [] && $clean['closes_on'] <= $clean['opens_on']) {
        $errors['closes_on'] = t('appraisal.dates_order');
    }
    $framework = appraisal_framework();
    if ($framework === null) {
        $errors['name'] = t('appraisal.no_framework');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $cycleId = uuid7();
    $teachers = db_all("SELECT DISTINCT user_id FROM org_memberships WHERE org_id = ? AND role IN ('teacher','appraiser','tutor') AND status = 'active' AND user_id <> ?",
        [$clean['org_id'], $adminId]);
    db_tx(function () use ($cycleId, $clean, $framework, $adminId, $teachers): void {
        db_exec("INSERT INTO en_appraisal_cycles (id, org_id, framework_id, name, kind, opens_on, closes_on, status, created_by) VALUES (?, ?, ?, ?, 'school', ?, ?, 'open', ?)",
            [$cycleId, $clean['org_id'], $framework['id'], $clean['name'], $clean['opens_on'], $clean['closes_on'], $adminId]);
        foreach ($teachers as $t) {
            db_exec("INSERT INTO en_appraisals (id, org_id, cycle_id, educator_id, appraiser_id, status) VALUES (?, ?, ?, ?, ?, 'not_started')",
                [uuid7(), $clean['org_id'], $cycleId, $t['user_id'], $adminId]);
        }
        emit_event('appraisal.cycle_opened', 'appraisal_cycle', $cycleId, ['educators' => count($teachers)], $clean['org_id']);
    });
    audit('appraisal.cycle_created', 'user', $adminId, 'appraisal_cycle', $cycleId, ['educators' => count($teachers)], $clean['org_id']);
    foreach ($teachers as $t) {
        $u = auth_find_user($t['user_id']);
        if ($u !== null) {
            mail_send_template((string) $u['email'], 'appraisal-opened', ['name' => $u['display_name'], 'cycle' => $clean['name'], 'closes' => $clean['closes_on'], 'url' => url('/teach/appraisal')]);
        }
    }
    return ['ok' => true, 'cycle_id' => $cycleId, 'count' => count($teachers)];
}

/** An educator starts a private self-appraisal (independent teachers, tutors, or anyone wanting a reflection). */
function appraisal_self_start(string $userId): string
{
    $existing = db_one("SELECT a.id FROM en_appraisals a JOIN en_appraisal_cycles c ON c.id = a.cycle_id
                        WHERE a.educator_id = ? AND c.kind = 'self' AND a.status <> 'signed_off' LIMIT 1", [$userId]);
    if ($existing !== null) {
        return $existing['id'];
    }
    $org = db_one("SELECT org_id FROM org_memberships WHERE user_id = ? AND status = 'active' ORDER BY role IN ('teacher','tutor') DESC LIMIT 1", [$userId]);
    $orgId = $org['org_id'] ?? child_household_for($userId);
    $framework = appraisal_framework();
    $cycleId = uuid7();
    $id = uuid7();
    db_tx(function () use ($cycleId, $id, $orgId, $framework, $userId): void {
        db_exec("INSERT INTO en_appraisal_cycles (id, org_id, framework_id, name, kind, opens_on, closes_on, status, created_by)
                 VALUES (?, ?, ?, ?, 'self', CURRENT_DATE, DATE_ADD(CURRENT_DATE, INTERVAL 1 YEAR), 'open', ?)",
            [$cycleId, $orgId, $framework['id'], t('appraisal.self_cycle_name', ['year' => gmdate('Y')]), $userId]);
        db_exec("INSERT INTO en_appraisals (id, org_id, cycle_id, educator_id, appraiser_id, status) VALUES (?, ?, ?, ?, ?, 'self_review')",
            [$id, $orgId, $cycleId, $userId, $userId]);
    });
    audit('appraisal.self_started', 'user', $userId, 'appraisal', $id, [], $orgId);
    return $id;
}

/** Read ratings 1–4 per indicator and notes per domain from a form, for 'self' or 'manager'. */
function appraisal_ratings_from_input(array $framework, array $input): array
{
    $scores = [];
    foreach (appraisal_indicator_codes($framework) as $code) {
        $v = (int) ($input['r'][$code] ?? 0);
        if ($v >= 1 && $v <= 4) {
            $scores[$code] = $v;
        }
    }
    $notes = [];
    foreach ($framework['standards']['domains'] as $d) {
        $n = trim((string) ($input['note'][$d['code']] ?? ''));
        if ($n !== '') {
            $notes[$d['code']] = mb_substr($n, 0, 2000);
        }
    }
    return [$scores, $notes];
}

/**
 * Save (or submit) the educator's self-review.
 * @return array{ok:bool, error?:string}
 */
function appraisal_self_save(array $user, string $id, array $input, bool $submit): array
{
    $a = appraisal_get($id);
    $access = $a ? appraisal_access($user, $a) : null;
    if (!in_array($access, ['educator', 'self'], true) || $a['status'] === 'signed_off' || ($access === 'educator' && $a['self_submitted_at'] !== null)) {
        return ['ok' => false, 'error' => t('appraisal.locked')];
    }
    [$scores, $notes] = appraisal_ratings_from_input($a['framework'], $input);
    if ($submit && count($scores) < count(appraisal_indicator_codes($a['framework']))) {
        return ['ok' => false, 'error' => t('appraisal.rate_all')];
    }
    $ratings = $a['ratings'];
    $ratings['self'] = $scores;
    $ratings['self_notes'] = $notes;
    $status = $submit ? ($access === 'self' ? 'signed_off' : 'manager_review') : 'self_review';
    db_exec('UPDATE en_appraisals SET ratings = ?, status = ?, self_submitted_at = ' . ($submit ? 'CURRENT_TIMESTAMP(3)' : 'self_submitted_at')
        . ($access === 'self' && $submit ? ', signed_off_at = CURRENT_TIMESTAMP(3)' : '') . ', version = version + 1 WHERE id = ?',
        [json_encode($ratings), $status, $id]);
    audit($submit ? 'appraisal.self_submitted' : 'appraisal.self_saved', 'user', $user['id'], 'appraisal', $id, [], $a['org_id']);
    if ($submit && $access === 'educator') {
        $appraiser = auth_find_user($a['appraiser_id']);
        if ($appraiser) {
            mail_send_template((string) $appraiser['email'], 'appraisal-ready', ['name' => $appraiser['display_name'], 'educator' => $a['educator_name'],
                'url' => url('/school/appraisal/review?id=' . $id)]);
        }
    }
    return ['ok' => true];
}

/** The appraiser saves ratings and summary; with $sign the review is signed and sent to the educator to acknowledge. */
function appraisal_manager_save(array $user, string $id, array $input, bool $sign): array
{
    $a = appraisal_get($id);
    if ($a === null || appraisal_access($user, $a) !== 'appraiser' || $a['status'] === 'signed_off' || $a['manager_signed_at'] !== null) {
        return ['ok' => false, 'error' => t('appraisal.locked')];
    }
    [$scores, $notes] = appraisal_ratings_from_input($a['framework'], $input);
    $summary = trim((string) ($input['summary'] ?? ''));
    if ($sign && (count($scores) < count(appraisal_indicator_codes($a['framework'])) || mb_strlen($summary) < 20)) {
        return ['ok' => false, 'error' => t('appraisal.sign_requirements')];
    }
    $ratings = $a['ratings'];
    $ratings['manager'] = $scores;
    $ratings['manager_notes'] = $notes;
    db_exec('UPDATE en_appraisals SET ratings = ?, summary = ?, status = ?, manager_signed_at = ' . ($sign ? 'CURRENT_TIMESTAMP(3)' : 'NULL') . ', version = version + 1 WHERE id = ?',
        [json_encode($ratings), mb_substr($summary, 0, 5000), $sign ? 'manager_review' : $a['status'], $id]);
    audit($sign ? 'appraisal.manager_signed' : 'appraisal.manager_saved', 'user', $user['id'], 'appraisal', $id, [], $a['org_id']);
    if ($sign) {
        mail_send_template((string) $a['educator_email'], 'appraisal-signed', ['name' => $a['educator_name'], 'appraiser' => $user['name'], 'url' => url('/teach/appraisal?id=' . $id)]);
    }
    return ['ok' => true];
}

/** The educator reads the signed review, adds a comment and acknowledges it (final sign-off). */
function appraisal_acknowledge(array $user, string $id, string $comment): array
{
    $a = appraisal_get($id);
    if ($a === null || appraisal_access($user, $a) !== 'educator' || $a['manager_signed_at'] === null || $a['status'] === 'signed_off') {
        return ['ok' => false, 'error' => t('appraisal.locked')];
    }
    db_exec("UPDATE en_appraisals SET educator_comment = ?, status = 'signed_off', signed_off_at = CURRENT_TIMESTAMP(3), version = version + 1 WHERE id = ?",
        [mb_substr(trim($comment), 0, 3000) ?: null, $id]);
    audit('appraisal.signed_off', 'user', $user['id'], 'appraisal', $id, [], $a['org_id']);
    emit_event('appraisal.signed_off', 'appraisal', $id, [], $a['org_id']);
    return ['ok' => true];
}

function appraisal_observation_add(array $user, string $id, array $input): array
{
    $a = appraisal_get($id);
    if ($a === null || appraisal_access($user, $a) !== 'appraiser' || $a['status'] === 'signed_off') {
        return ['ok' => false, 'error' => t('appraisal.locked')];
    }
    [$scores] = appraisal_ratings_from_input($a['framework'], $input);
    if ($scores === []) {
        return ['ok' => false, 'error' => t('appraisal.observe_some')];
    }
    $when = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($input['observed_on'] ?? '')) ? $input['observed_on'] . ' 09:00:00' : gmdate('Y-m-d H:i:s');
    db_exec('INSERT INTO en_observations (id, org_id, appraisal_id, observer_id, observed_at, class_ref, scores, strengths, next_steps) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [uuid7(), $a['org_id'], $id, $user['id'], $when, mb_substr(trim((string) ($input['class_ref'] ?? '')), 0, 60) ?: null, json_encode($scores),
         mb_substr(trim((string) ($input['strengths'] ?? '')), 0, 3000) ?: null, mb_substr(trim((string) ($input['next_steps'] ?? '')), 0, 3000) ?: null]);
    if ($a['status'] === 'not_started') {
        db_exec("UPDATE en_appraisals SET status = 'observation' WHERE id = ?", [$id]);
    }
    audit('appraisal.observation_added', 'user', $user['id'], 'appraisal', $id, ['indicators' => count($scores)], $a['org_id']);
    return ['ok' => true];
}

function appraisal_observations(string $id): array
{
    $rows = db_all('SELECT o.*, u.display_name AS observer_name FROM en_observations o JOIN acc_users u ON u.id = o.observer_id WHERE o.appraisal_id = ? ORDER BY o.observed_at DESC', [$id]);
    foreach ($rows as &$r) {
        $r['scores'] = json_decode((string) $r['scores'], true) ?: [];
    }
    return $rows;
}

function appraisal_evidence_add(array $user, string $id, array $input): array
{
    $a = appraisal_get($id);
    if ($a === null || appraisal_access($user, $a) === null || $a['status'] === 'signed_off') {
        return ['ok' => false, 'error' => t('appraisal.locked')];
    }
    [$clean, $errors] = validate($input, ['kind' => 'required|in:' . implode(',', APPRAISAL_EVIDENCE_KINDS), 'title' => 'required|min:3|max:160', 'ref' => 'required|max:255']);
    if ($errors !== []) {
        return ['ok' => false, 'error' => reset($errors)];
    }
    $indicator = in_array($input['indicator'] ?? '', appraisal_indicator_codes($a['framework']), true) ? $input['indicator'] : null;
    db_exec('INSERT INTO en_appraisal_evidence (id, org_id, appraisal_id, kind, title, ref, indicator_code, added_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [uuid7(), $a['org_id'], $id, $clean['kind'], $clean['title'], $clean['ref'], $indicator, $user['id']]);
    audit('appraisal.evidence_added', 'user', $user['id'], 'appraisal', $id, ['kind' => $clean['kind']], $a['org_id']);
    return ['ok' => true];
}

function appraisal_evidence(string $id): array
{
    return db_all('SELECT e.*, u.display_name AS added_by_name FROM en_appraisal_evidence e JOIN acc_users u ON u.id = e.added_by WHERE e.appraisal_id = ? ORDER BY e.created_at', [$id]);
}

function appraisal_goal_add(array $user, string $id, array $input): array
{
    $a = appraisal_get($id);
    if ($a === null || appraisal_access($user, $a) === null || $a['status'] === 'signed_off') {
        return ['ok' => false, 'error' => t('appraisal.locked')];
    }
    [$clean, $errors] = validate($input, ['title' => 'required|min:5|max:200', 'success_measure' => 'max:255']);
    if ($errors !== []) {
        return ['ok' => false, 'error' => reset($errors)];
    }
    $course = trim((string) ($input['course'] ?? ''));
    $due = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($input['due_on'] ?? '')) ? $input['due_on'] : null;
    db_exec('INSERT INTO en_development_goals (id, org_id, educator_id, appraisal_id, title, success_measure, linked_course_ids, due_on) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [uuid7(), $a['org_id'], $a['educator_id'], $id, $clean['title'], $clean['success_measure'], json_encode($course !== '' ? [$course] : []), $due]);
    audit('appraisal.goal_added', 'user', $user['id'], 'appraisal', $id, [], $a['org_id']);
    return ['ok' => true];
}

function appraisal_goals(string $id): array
{
    $rows = db_all('SELECT * FROM en_development_goals WHERE appraisal_id = ? ORDER BY created_at', [$id]);
    foreach ($rows as &$r) {
        $r['courses'] = json_decode((string) $r['linked_course_ids'], true) ?: [];
    }
    return $rows;
}

/** Average rating per domain for a set of indicator scores (null when not rated). */
function appraisal_domain_averages(array $framework, array $scores): array
{
    $out = [];
    foreach ($framework['standards']['domains'] as $d) {
        $vals = array_values(array_filter(array_map(fn ($i) => $scores[$i['code']] ?? null, $d['indicators'])));
        $out[$d['code']] = $vals ? round(array_sum($vals) / count($vals), 1) : null;
    }
    return $out;
}
