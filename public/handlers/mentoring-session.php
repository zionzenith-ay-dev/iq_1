<?php
/** IQSkool — POST /handlers/mentoring-session: a mentor schedules or completes a mentoring session; the mentor or the family cancels an upcoming one. Roles: tutor, parent · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor', 'parent');
$tutor = $user['active_role'] === 'tutor';
$back = $tutor ? '/tutor/mentoring' : '/parent/etutoring#specialists';
$action = (string) ($_POST['action'] ?? '');
if ($action === 'schedule' && $tutor) {
    $r = mentoring_session_schedule($user, $_POST);
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('mentoring.scheduled') : implode(' ', $r['errors']));
    redirect($back . '#mentees');
}
if ($action === 'complete' && $tutor) {
    $r = mentoring_session_complete($user, (string) ($_POST['id'] ?? ''), (string) ($_POST['notes'] ?? ''));
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('mentoring.completed') : $r['error']);
    redirect($back . '#sessions');
}
if ($action === 'cancel') {
    $r = mentoring_session_cancel($user, (string) ($_POST['id'] ?? ''));
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('mentoring.session_cancelled') : $r['error']);
}
redirect($back);
