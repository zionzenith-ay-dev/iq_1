<?php
/** IQSkool — POST /handlers/studymate-diagnostic-submit: mark a placement test or a class-group gap check and build the subject roadmap. Roles: learner · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$level = (string) ($_POST['level'] ?? '');
$subject = (string) ($_POST['subject'] ?? '');
$stage = sm_stage_param($level, (string) ($_POST['stage'] ?? ''));
$back = '/learn/studymate/diagnostic?level=' . rawurlencode($level) . '&subject=' . rawurlencode($subject) . ($stage !== null ? '&stage=' . $stage : '');
$r = sm_submit_diagnostic(current_learner_profile(), $level, $subject, (array) ($_POST['a'] ?? []), $stage);
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect($back);
}
$_SESSION['sm_diag']["$level/$subject/" . ($stage ?? '')] = $r;
redirect($back . '#diagnostic');
