<?php
/** IQSkool — POST /handlers/mentoring-review: an admin approves, rejects or suspends a mentor. Roles: admin · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('admin');
$r = mentoring_review($user, (string) ($_POST['user'] ?? ''), (string) ($_POST['decision'] ?? ''), (string) ($_POST['note'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('mentoring.reviewed') : $r['error']);
redirect('/admin/mentors');
