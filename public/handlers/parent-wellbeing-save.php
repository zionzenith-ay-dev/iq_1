<?php
/**
 * IQSkool — POST /handlers/parent-wellbeing-save: daily learning time, bedtime, leaderboards and (13+) chat for one
 * child. Fields: child, daily_minutes_limit, bedtime_start, bedtime_end, leaderboards_visible, chat_enabled.
 * Roles: parent · Step 1.5 · includes/parent_functions.php parent_wellbeing_save()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
$childId = (string) ($_POST['child'] ?? '');
$r = parent_wellbeing_save($user, $childId, $_POST);
$back = '/parent/wellbeing?child=' . rawurlencode($childId);
if (!$r['ok']) {
    form_fail('wellbeing', $r['errors'], $_POST, $back);
}
flash('success', t('parent.wb_saved', ['child' => parent_child($user, $childId)['display_name'] ?? '']));
redirect($back);
