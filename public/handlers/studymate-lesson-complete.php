<?php
/** IQSkool — POST /handlers/studymate-lesson-complete: mark a StudyMate lesson as read, then go to its practice. Roles: learner · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$level = (string) ($_POST['level'] ?? '');
$subject = (string) ($_POST['subject'] ?? '');
$topic = (string) ($_POST['topic'] ?? '');
$r = sm_complete_lesson(current_learner_profile(), $level, $subject, $topic);
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect(sm_subject($level, $subject) ? sm_url('subject', $level, $subject) : '/learn/studymate');
}
flash('success', t('learner.lesson_marked'));
redirect(sm_url('practice', $level, $subject, $topic));
