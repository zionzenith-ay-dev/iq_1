<?php
/** IQSkool — POST /handlers/seats-assign: give seats to learners (action=assign) or free them (action=release). Roles: school (admins) · Step 2.5 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$orgId = (string) ($_POST['org'] ?? '');
$release = ($_POST['action'] ?? '') === 'release';
$r = school_seat_assign($user, $orgId, array_filter((array) ($_POST['learners'] ?? []), 'is_string'), $release);
if (!$r['ok']) {
    flash('error', $r['error']);
} else {
    flash(isset($r['error']) ? 'warning' : 'success', $r['error'] ?? t($release ? 'school.se_released' : 'school.se_given', ['n' => $r['assigned']]));
}
redirect('/school/seats?org=' . rawurlencode($orgId));
