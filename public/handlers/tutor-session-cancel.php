<?php
/** IQSkool — POST /handlers/tutor-session-cancel: the tutor or a guardian cancels an upcoming session. Roles: tutor, parent · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor', 'parent');
$r = tutoring_session_cancel($user, (string) ($_POST['id'] ?? ''), (string) ($_POST['reason'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('tutoring.cancelled') : $r['error']);
redirect($user['active_role'] === 'tutor' ? '/tutor/sessions' : '/parent/tutors');
