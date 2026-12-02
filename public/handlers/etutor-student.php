<?php
/** IQSkool — POST /handlers/etutor-student: end the link between an educator and a learner (the educator, or the learner's family). Paid places run to the end of their term. Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$educator = (string) ($_POST['educator'] ?? '');
$ok = etutor_student_remove($user, $educator, (string) ($_POST['learner'] ?? ''));
flash($ok ? 'success' : 'error', t($ok ? 'etutor.removed' : 'etutor.err_remove'));
redirect(match (true) {
    $educator === $user['id'] => '/teach/etutor#et-students',
    $user['active_role'] === 'parent' => '/parent/etutoring',
    default => '/learn/etutoring',
});
