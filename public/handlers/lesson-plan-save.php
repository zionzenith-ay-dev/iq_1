<?php
/** IQSkool — POST /handlers/lesson-plan-save: save, share, stop sharing or delete a lesson plan. Roles: teacher, tutor · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher', 'tutor');
$id = (string) ($_POST['id'] ?? '');
$action = (string) ($_POST['action'] ?? 'save');
if ($id !== '' && $action === 'delete') {
    en_lesson_plan_delete($user, $id);
    flash('success', t('teach.lp_deleted'));
    redirect('/teach/lesson-plans');
}
$r = en_lesson_plan_save($user, $_POST, $id !== '' ? $id : null);
if (!$r['ok']) {
    form_fail('lesson-plan', $r['errors'], $_POST, '/teach/lesson-plans' . ($id !== '' ? '?id=' . rawurlencode($id) : '?new=1'));
}
if (in_array($action, ['share', 'unshare'], true)) {
    en_lesson_plan_share($user, $r['id'], $action === 'share');
    flash('success', t('teach.lp_share_done'));
} else {
    flash('success', t('teach.lp_saved'));
}
redirect('/teach/lesson-plans?id=' . rawurlencode($r['id']));
