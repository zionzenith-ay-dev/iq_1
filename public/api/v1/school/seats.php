<?php
/**
 * IQSkool — GET /api/v1/school/seats?org=<id>: the school's seats (bought, assigned, free, periods) and which learners
 * hold one (ids and first names only). Auth: a school administrator's session. Step 2.5 · docs/API.md §8
 */
declare(strict_types=1);

require __DIR__ . '/../../../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    api_error(405, 'method_not_allowed');
}
$user = current_user();
if ($user === null) {
    api_error(401, 'sign_in_required');
}
$org = in_array('school', $user['roles'], true) ? school_for_admin($user, (string) ($_GET['org'] ?? '')) : null;
if ($org === null) {
    api_error(403, 'forbidden');
}
$s = school_seats($org['id']);
api_json(['data' => [
    'org_id' => $org['id'], 'free' => $s['free'], 'assigned' => $s['assigned'],
    'subscriptions' => array_map(fn ($x) => ['id' => $x['id'], 'status' => $x['status'], 'seats' => (int) $x['seats'], 'assigned' => (int) $x['assigned'],
        'period_start' => $x['current_period_start'], 'period_end' => $x['current_period_end']], $s['subscriptions']),
    'learners' => array_map(fn ($l) => ['id' => $l['id'], 'name' => $l['display_name'], 'class' => $l['class_name'], 'seat_until' => $l['seat_until']], $s['learners']),
]]);
