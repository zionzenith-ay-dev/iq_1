<?php
/** IQSkool — POST /handlers/mentoring-apply: a platinum or gold tutor applies to offer premium mentoring (an admin approves). Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor');
$r = mentoring_apply($user, ['specialisms' => (array) ($_POST['specialisms'] ?? []), 'statement' => (string) ($_POST['statement'] ?? '')]);
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('mentoring.applied') : $r['error']);
redirect('/tutor/mentoring');
