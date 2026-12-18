<?php
/** IQSkool — POST /handlers/etutor-lesson-join: a learner (or their parent with them) opens a live eTutoring lesson; the join time is recorded, then the room opens. Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$room = etutor_join_lesson($user, (string) ($_POST['learner'] ?? ''), (string) ($_POST['lesson'] ?? ''));
if ($room === null || !str_starts_with($room, 'https://')) {
    flash('error', t('etutor.err_join'));
    redirect($user['active_role'] === 'parent' ? '/parent/etutoring' : '/learn/etutoring');
}
header('Location: ' . $room, true, 303);   // the educator's meeting room (https)
if (PHP_SAPI === 'cli' && getenv('IQS_PAGE_CLIENT') === '1') {
    fwrite(STDERR, "\nIQS_LOCATION:$room\n");
}
exit;
