<?php
/** IQSkool — POST /handlers/join-code-create: replace a class's join code (the old one stops working). Roles: teacher · Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$classId = (string) ($_POST['class_id'] ?? '');
if (class_new_join_code($user, $classId) !== null) {
    flash('success', t('classroom.new_code_done'));
}
redirect('/teach/class?id=' . rawurlencode($classId));
