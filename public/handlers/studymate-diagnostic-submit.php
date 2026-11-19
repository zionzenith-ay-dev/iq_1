<?php
/** IQSkool — POST /handlers/studymate-diagnostic-submit: mark a placement test and build the subject roadmap. Roles: learner · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$level = (string) ($_POST['level'] ?? '');
$subject = (string) ($_POST['subject'] ?? '');
$back = '/learn/studymate/diagnostic?level=' . rawurlencode($level) . '&subject=' . rawurlencode($subject);
$r = sm_submit_diagnostic(current_learner_profile(), $level, $subject, (array) ($_POST['a'] ?? []));
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect($back);
}
$_SESSION['sm_diag']["$level/$subject"] = $r;
redirect($back . '#diagnostic');
