<?php
/** IQSkool — POST /handlers/class-create: a teacher or school administrator creates a class with a join code. Roles: teacher, school · Steps 0.7 / 1.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher', 'school');
$back = preg_match('#^/school/classes\?org=[0-9a-f-]{36}$#', (string) ($_POST['return'] ?? '')) ? (string) $_POST['return'] : null;
$r = class_create($user, $_POST);
if (!$r['ok']) {
    form_fail('class-create', $r['errors'], $_POST, $back ?? '/teach/classes');
}
flash('success', t('classroom.created'));
redirect($back ?? '/teach/class?id=' . $r['id']);
