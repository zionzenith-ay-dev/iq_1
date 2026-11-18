<?php
/** IQSkool — POST /handlers/tutor-session-complete: complete a started session with notes and homework. Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor');
$r = tutoring_session_complete($user, (string) ($_POST['id'] ?? ''), (string) ($_POST['notes'] ?? ''), (string) ($_POST['homework'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('tutoring.completed') : $r['error']);
redirect('/tutor/sessions');
