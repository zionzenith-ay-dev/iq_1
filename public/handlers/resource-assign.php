<?php
/** IQSkool — POST /handlers/resource-assign: assign a worksheet's StudyMate topic to one of the teacher's classes. Roles: teacher · Step 2.4 / 1.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$ref = (string) ($_POST['ref'] ?? '');
$r = class_assignment_create($user, ['class_id' => (string) ($_POST['class_id'] ?? ''), 'work' => 'studymate:' . $ref]);
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('teach.res_assigned') : (string) reset($r['errors']));
redirect('/teach/resources?ws=' . rawurlencode($ref));
