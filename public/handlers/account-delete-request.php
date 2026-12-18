<?php
/** IQSkool — POST /handlers/account-delete-request: ask to delete the account (14-day grace) or cancel the request. Roles: signed-in adults · Step 0.8 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (!empty($user['is_child']) || !rate_limit('delete:' . $user['id'], 10, 3600)) {
    redirect('/account/privacy');
}
if (($_POST['action'] ?? '') === 'cancel') {
    account_delete_cancel($user);
    flash('success', t('account.delete_cancelled'));
} else {
    $r = account_delete_request($user, $_POST);
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('account.delete_requested', ['date' => format_date(gmdate('Y-m-d', time() + ACCOUNT_DELETE_DAYS * 86400))]) : $r['error']);
}
redirect('/account/privacy');
