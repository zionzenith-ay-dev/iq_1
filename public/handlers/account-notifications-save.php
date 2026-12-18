<?php
/** IQSkool — POST /handlers/account-notifications-save: save notification choices. Roles: signed-in adults · Step 0.8 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (empty($user['is_child'])) {
    account_notify_save($user, $_POST);
    flash('success', t('account.notify_saved'));
}
redirect('/account/notifications');
