<?php
/** IQSkool — POST /handlers/verify-phone: action=start (send a code), confirm (check it), reset (change number). Adults only · Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$action = (string) ($_POST['action'] ?? '');
if ($action === 'reset') {
    unset($_SESSION['phone_pending']);
    redirect('/verify-phone');
}
if ($action === 'start') {
    if (!rate_limit('phone-start:' . $user['id'], 10, 3600)) {
        form_fail('verify-phone', ['phone' => t('auth.phone.too_many')], $_POST, '/verify-phone');
    }
    $r = auth_phone_start($user, (string) ($_POST['phone'] ?? ''));
    if (!$r['ok']) {
        form_fail('verify-phone', ['phone' => t('auth.phone.' . $r['error'])], $_POST, '/verify-phone');
    }
    $_SESSION['phone_pending'] = $r['phone'];
    redirect('/verify-phone');
}
$pending = (string) ($_SESSION['phone_pending'] ?? '');
if ($action === 'confirm' && $pending !== '' && auth_phone_confirm($user, $pending, (string) ($_POST['code'] ?? ''))) {
    unset($_SESSION['phone_pending']);
    flash('success', t('auth.phone.verified'));
    redirect('/account/security');
}
form_fail('verify-phone', ['code' => t('auth.phone.wrong_code')], [], '/verify-phone');
