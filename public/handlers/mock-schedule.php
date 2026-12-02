<?php
/**
 * IQSkool — POST /handlers/mock-schedule: schedule a mock window (scope=national for exam managers, scope=class for a
 * teacher's class) or cancel one (action=cancel). Roles: exam-manager, teacher · Step 2.1
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$scope = ($_POST['scope'] ?? '') === 'national' ? 'national' : 'class';
$user = $scope === 'national' ? require_role('exam-manager') : require_role('teacher');
$back = $scope === 'national' ? '/exam-manager/mocks' : '/teach/mocks';
if (($_POST['action'] ?? '') === 'cancel') {
    $ok = ep_scheduled_cancel($user, (string) ($_POST['id'] ?? ''));
    flash($ok ? 'success' : 'error', t($ok ? 'examprep.sm_cancelled_done' : 'examprep.sm_err_missing'));
    redirect($back);
}
$r = ep_scheduled_create($user, $_POST, $scope);
if (!$r['ok']) {
    form_fail('mock-schedule', $r['errors'], $_POST, $back . '#sm-new');
}
flash('success', t('examprep.sm_scheduled'));
redirect($back);
