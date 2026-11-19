<?php
/** IQSkool — POST /handlers/class-create: a teacher creates a class with a join code. Roles: teacher · Steps 0.7 / 1.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$r = class_create($user, $_POST);
if (!$r['ok']) {
    form_fail('class-create', $r['errors'], $_POST, '/teach/classes');
}
flash('success', t('classroom.created'));
redirect('/teach/class?id=' . $r['id']);
