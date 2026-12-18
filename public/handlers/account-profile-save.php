<?php
/** IQSkool — POST /handlers/account-profile-save: save name and country. Roles: signed-in adults · Step 0.8 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (!empty($user['is_child'])) {
    redirect('/account/profile');
}
$r = account_profile_save($user, $_POST);
if (!$r['ok']) {
    form_fail('account-profile', $r['errors'], $_POST, '/account/profile');
}
flash('success', t('account.saved'));
redirect('/account/profile');
