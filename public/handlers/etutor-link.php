<?php
/** IQSkool — POST /handlers/etutor-link: create an eTutor registration link (action=create), or switch one on or off. Roles: teacher, tutor · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher', 'tutor');
$action = (string) ($_POST['action'] ?? '');
if ($action === 'create') {
    $r = etutor_link_create($user, $_POST);
    if (!$r['ok']) {
        form_fail('etutor_link', $r['errors'], $_POST, '/teach/etutor#et-links');
    }
    flash('success', t('etutor.link_made', ['url' => etutor_join_url($r['code'])]));
    redirect('/teach/etutor#et-links');
}
$ok = in_array($action, ['on', 'off'], true) && etutor_link_set_active($user, (string) ($_POST['id'] ?? ''), $action === 'on');
flash($ok ? 'success' : 'error', t($ok ? 'etutor.link_switched_' . $action : 'etutor.err_link'));
redirect('/teach/etutor#et-links');
