<?php
/** IQSkool — POST /handlers/olympiad-team: a school enters a team of its learners in a contest. Roles: school (admins) · Step 3.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$org = (string) ($_POST['org'] ?? '');
$r = ol_team_create($user, $org, (string) ($_POST['contest'] ?? ''), (string) ($_POST['name'] ?? ''), array_filter((array) ($_POST['learners'] ?? []), 'is_string'));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('olympiad.tm_entered') : $r['error']);
redirect('/school/olympiad?org=' . rawurlencode($org));
