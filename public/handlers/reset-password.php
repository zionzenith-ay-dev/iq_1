<?php
/** IQSkool — POST /handlers/reset-password: set a new password with a single-use token, clear lockouts. Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$token = (string) ($_POST['token'] ?? '');
if (!rate_limit('reset:' . bin2hex(client_ip_hash()), 10, 3600)) {
    flash('error', t('auth.login.rate_limited'));
    redirect('/forgot-password');
}
$result = auth_reset_password($token, (string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirm'] ?? ''));
if (!$result['ok']) {
    if (isset($result['errors']['token'])) {
        flash('error', $result['errors']['token']);
        redirect('/forgot-password');
    }
    form_fail('reset', $result['errors'], [], '/reset-password?token=' . rawurlencode($token));
}
auth_logout();
session_boot();
flash('success', t('auth.reset.done'));
redirect('/login');
