<?php
/** IQSkool — POST /handlers/account-password-change: change (or add) the password; other devices are signed out. Roles: signed-in adults · Step 0.8 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (!empty($user['is_child']) || !rate_limit('pwchange:' . $user['id'], 10, 3600)) {
    flash('error', t('account.too_many'));
    redirect('/account/profile');
}
$r = account_password_change($user, $_POST);
if (!$r['ok']) {
    form_fail('account-password', $r['errors'], [], '/account/profile');
}
flash('success', t('account.password_changed'));
redirect('/account/profile');
