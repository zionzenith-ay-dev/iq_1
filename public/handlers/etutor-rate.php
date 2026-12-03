<?php
/** IQSkool — POST /handlers/etutor-rate: a parent rates their child's eTutoring class for this month (once a month; the aggregate decides the educator's bonus). Roles: parent · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
$r = etutor_rate_class($user, (string) ($_POST['id'] ?? ''), (int) ($_POST['rating'] ?? 0), (string) ($_POST['comment'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('etutor.rated') : $r['error']);
redirect('/parent/etutoring');
