<?php
/** IQSkool — POST /handlers/assignment-create: a teacher sets a StudyMate topic or TechKids module for a class. Roles: teacher · Step 1.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$classId = (string) ($_POST['class_id'] ?? '');
$back = '/teach/assignments?class=' . rawurlencode($classId);
$r = class_assignment_create($user, $_POST);
if (!$r['ok']) {
    form_fail('assignment-create', $r['errors'], $_POST, $back);
}
flash('success', t('classroom.assign_created'));
redirect($back);
