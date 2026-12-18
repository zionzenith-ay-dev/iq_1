<?php
/** IQSkool — POST /handlers/studymate-practice-submit: mark one round of StudyMate practice (≥ 80% masters the topic). Roles: learner · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$level = (string) ($_POST['level'] ?? '');
$subject = (string) ($_POST['subject'] ?? '');
$topic = (string) ($_POST['topic'] ?? '');
$r = sm_submit_practice(current_learner_profile(), $level, $subject, $topic, (array) ($_POST['a'] ?? []), null, max(1, (int) ($_POST['round'] ?? 1)));
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect(sm_subject($level, $subject) ? sm_url('practice', $level, $subject, $topic) . '&round=' . max(1, (int) ($_POST['round'] ?? 1)) : '/learn/studymate');
}
$_SESSION['sm_result']["$level/$subject/$topic"] = $r;
redirect(sm_url('practice', $level, $subject, $topic) . '#practice');
