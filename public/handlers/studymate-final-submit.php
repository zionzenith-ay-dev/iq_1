<?php
/** IQSkool — POST /handlers/studymate-final-submit: mark a Final Round attempt (PL-080; at most 2 per term, 70% to pass). Roles: learner (Pro) · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$level = (string) ($_POST['level'] ?? '');
$subject = (string) ($_POST['subject'] ?? '');
$term = (int) ($_POST['term'] ?? 0);
$back = '/learn/studymate/final-round?level=' . rawurlencode($level) . '&subject=' . rawurlencode($subject) . '&term=' . $term;
$r = sm_final_submit(current_learner_profile(), $level, $subject, $term, (array) ($_POST['a'] ?? []));
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect($back);
}
$_SESSION['sm_final']["$level/$subject/$term"] = $r;
redirect($back);
