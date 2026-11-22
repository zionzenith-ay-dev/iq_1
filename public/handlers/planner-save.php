<?php
/** IQSkool — POST /handlers/planner-save: fill, change or clear a planner slot. Roles: teacher · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$date = (string) ($_POST['lesson_date'] ?? '');
$week = ws_monday(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null);
$r = ws_planner_save($user, $_POST);
if (!$r['ok']) {
    form_fail('planner', $r['errors'], $_POST, '/teach/planner?week=' . $week . '&edit=' . rawurlencode($date . ':' . (int) ($_POST['period'] ?? 0)) . '#pl-edit');
}
flash('success', t('teach.pl_saved'));
redirect('/teach/planner?week=' . $week);
