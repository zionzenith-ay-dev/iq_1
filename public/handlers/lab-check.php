<?php
/** IQSkool — POST /handlers/lab-check: check a lab answer (published labs, or any lab for authors previewing). Roles: signed-in · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$lab = cnt_lab((string) ($_POST['lab'] ?? ''));
$return = (string) ($_POST['return'] ?? '/learn/studymate/labs');
$return = preg_match('#^/[A-Za-z0-9/_\-?=&.%]*$#', $return) ? $return : '/learn/studymate/labs';
if ($lab === null || ($lab['status'] !== 'published' && !in_array('author', $user['roles'], true))) {
    redirect('/learn/studymate/labs');
}
$ok = cnt_lab_check($lab, $_POST);
if (!empty($user['learner_id']) && ($profile = authz_profile((string) $user['learner_id'])) !== null) {
    learning_event($profile, 'studymate', 'attempted', 'lab', $lab['slug'], $ok, $ok ? 1.0 : 0.0, 0, ['engine' => $lab['engine']]);
}
flash($ok ? 'success' : 'error', t($ok ? 'labs.right' : 'labs.try_again'));
redirect($return);
