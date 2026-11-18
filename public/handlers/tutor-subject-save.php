<?php
/** IQSkool — POST /handlers/tutor-subject-save: save a tutor StudyMate subject draft or submit it for review. Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor');
$result = market_subject_save($user, $_POST);
if (!$result['ok']) {
    form_fail('subject', $result['errors'], $_POST, '/tutor/subjects' . (!empty($_POST['id']) ? '?id=' . rawurlencode((string) $_POST['id']) : ''));
}
flash('success', t(($_POST['action'] ?? '') === 'submit' ? 'market.subject_submitted' : 'market.subject_saved'));
redirect('/tutor/subjects');
