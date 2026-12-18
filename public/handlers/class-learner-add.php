<?php
/** IQSkool — POST /handlers/class-learner-add: add a school-provisioned learner with a picture password. Roles: teacher · Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$classId = (string) ($_POST['class_id'] ?? '');
$r = class_add_learner($user, $classId, $_POST);
if (!$r['ok']) {
    form_fail('class-learner', $r['errors'], array_intersect_key($_POST, array_flip(['name', 'birth_year', 'birth_month'])), '/teach/class?id=' . rawurlencode($classId));
}
flash('success', t('classroom.added', ['name' => trim((string) $_POST['name'])]));
redirect('/teach/class?id=' . rawurlencode($classId));
