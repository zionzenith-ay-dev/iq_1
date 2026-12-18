<?php
/** IQSkool — POST /handlers/practicum-submit: save what you did when you tried a CPD module's activity. Roles: parent, teacher, tutor, school · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent', 'teacher', 'tutor', 'school');
$slug = (string) ($_POST['slug'] ?? '');
$m = (int) ($_POST['m'] ?? 0);
$back = '/courses/lesson?slug=' . rawurlencode($slug) . '&m=' . $m . '#practicum';
$r = ws_practicum_save($user, $slug, $m, (string) ($_POST['response'] ?? ''));
if (!$r['ok']) {
    form_fail('practicum', ['response' => $r['error']], $_POST, $back);
}
flash('success', t('teach.pr_saved'));
redirect($back);
