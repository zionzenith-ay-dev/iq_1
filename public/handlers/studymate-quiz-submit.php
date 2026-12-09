<?php
/** IQSkool — POST /handlers/studymate-quiz-submit: mark a StudyMate end-of-topic quiz (≥ 80% passes). Roles: learner · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$level = (string) ($_POST['level'] ?? '');
$subject = (string) ($_POST['subject'] ?? '');
$topic = (string) ($_POST['topic'] ?? '');
$r = sm_submit_quiz(current_learner_profile(), $level, $subject, $topic, (array) ($_POST['a'] ?? []));
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect(sm_subject($level, $subject) ? sm_url('quiz', $level, $subject, $topic) : '/learn/studymate');
}
$_SESSION['sm_quiz_result']["$level/$subject/$topic"] = $r;
redirect(sm_url('quiz', $level, $subject, $topic) . '#quiz');
