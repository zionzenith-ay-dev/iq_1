<?php
/** IQSkool — POST /handlers/etutor-lesson: schedule a lesson (action=schedule), or start, save attendance, complete or cancel one. Roles: teacher, tutor · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher', 'tutor');
$action = (string) ($_POST['action'] ?? '');
if ($action === 'schedule') {
    $month = etutor_period((string) ($_POST['month'] ?? ''));
    $r = etutor_lesson_schedule($user, $_POST);
    if (!$r['ok']) {
        form_fail('etutor_lesson', $r['errors'], $_POST, '/teach/etutor/classroom?month=' . $month . '#cr-new');
    }
    flash('success', t('etutor.lesson_added'));
    redirect('/teach/etutor/classroom?month=' . $month . '#cr-lessons');
}
$id = (string) ($_POST['id'] ?? '');
$r = etutor_lesson_update($user, $id, $action, $_POST);
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('etutor.lesson_done_' . $action) : $r['error']);
redirect('/teach/etutor/lesson?id=' . rawurlencode($id));
