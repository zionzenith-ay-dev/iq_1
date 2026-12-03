<?php
/** IQSkool — POST /handlers/add-child: add a child profile (with consent) or change a child's PIN/picture sign-in. Step 0.7b */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
if (!empty($_POST['learner_id'])) {
    $id = (string) $_POST['learner_id'];
    $result = child_set_login($user['id'], $id, $_POST);
    if (!$result['ok']) {
        form_fail('add-child', $result['errors'], $_POST, '/children/add?id=' . rawurlencode($id));
    }
    flash('success', t('child.changed', ['name' => child_for_guardian($user['id'], $id)['display_name'] ?? '']));
    redirect('/parent/children');
}
require_confirmed_email('/children/add');   // a child's account needs a parent whose email is confirmed
$result = child_add($user['id'], $_POST);
if (!$result['ok']) {
    form_fail('add-child', $result['errors'], $_POST, '/children/add');
}
flash('success', t('child.added', ['name' => trim((string) $_POST['name'])]));
redirect(device_current() === null ? '/parent/devices' : '/parent/children');
