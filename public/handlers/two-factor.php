<?php
/**
 * IQSkool — POST /handlers/two-factor: check a TOTP code (or confirm a new authenticator during setup), then
 * finish sign-in. 5 wrong codes in 5 minutes ends the session. Step 0.7 · docs/auth-guide.md §5
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
if (empty($_SESSION['uid'])) {
    redirect('/login');
}
$uid = (string) $_SESSION['uid'];
$code = (string) ($_POST['code'] ?? '');
if (!rate_limit('2fa:' . $uid, 5, 300)) {
    auth_logout();
    session_boot();
    flash('error', t('auth.login.rate_limited'));
    redirect('/login');
}
$setupSecret = $_SESSION['mfa_setup_secret'] ?? null;
if (is_string($setupSecret) && auth_mfa_factor($uid) === null) {
    if (!totp_verify($setupSecret, $code)) {
        form_fail('2fa', ['code' => t('auth.twofa.invalid')], [], '/2fa');
    }
    auth_enable_totp($uid, $setupSecret);
    unset($_SESSION['mfa_setup_secret']);
    flash('success', t('auth.twofa.enabled'));
} elseif (!auth_check_totp($uid, $code)) {
    form_fail('2fa', ['code' => t('auth.twofa.invalid')], [], '/2fa');
}
session_regenerate_id(true);
$_SESSION['mfa_ok'] = true;
$_SESSION['last_seen'] = time();
audit('auth.2fa_passed', 'staff', $uid, 'user', $uid);
$after = $_SESSION['after_login'] ?? null;
unset($_SESSION['after_login']);
redirect(is_string($after) && str_starts_with($after, '/') && !str_starts_with($after, '//') ? $after : auth_home_path());
