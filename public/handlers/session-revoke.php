<?php
/** IQSkool — POST /handlers/session-revoke: sign out of every other device. Roles: signed-in adults · Step 0.8 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (empty($user['is_child'])) {
    account_sign_out_others($user);
    flash('success', t('account.signed_out_others'));
}
redirect('/account/devices');
