<?php
/** IQSkool — POST /handlers/account-2fa-setup: start, confirm or turn off two-step verification for an adult. Roles: signed-in adults · Step 0.8 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (!empty($user['is_child']) || !rate_limit('acct2fa:' . $user['id'], 10, 900)) {
    flash('error', t('account.too_many'));
    redirect('/account/security');
}
$action = (string) ($_POST['action'] ?? '');
$r = account_2fa($user, $action, preg_replace('/\D/', '', (string) ($_POST['code'] ?? '')) ?? '');
if (!$r['ok']) {
    flash('error', $r['error']);
} elseif ($action !== 'start') {
    flash('success', t($action === 'confirm' ? 'account.twofa_enabled' : 'account.twofa_disabled'));
}
redirect('/account/security');
