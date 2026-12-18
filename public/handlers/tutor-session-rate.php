<?php
/** IQSkool — POST /handlers/tutor-session-rate: a guardian rates a completed session (1–5) with an optional comment. Roles: parent · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
$r = tutoring_session_rate($user, (string) ($_POST['id'] ?? ''), (int) ($_POST['rating'] ?? 0), (string) ($_POST['review'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('tutoring.rated') : $r['error']);
redirect('/parent/tutors#sessions');
