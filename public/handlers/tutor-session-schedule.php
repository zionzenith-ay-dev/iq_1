<?php
/** IQSkool — POST /handlers/tutor-session-schedule: schedule a live session in an active booking. Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor');
$r = tutoring_session_schedule($user, $_POST);
if (!$r['ok']) {
    form_fail('session', $r['errors'], $_POST, '/tutor/sessions');
}
flash('success', t('tutoring.scheduled'));
redirect('/tutor/sessions');
