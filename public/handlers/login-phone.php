<?php
/**
 * IQSkool — POST /handlers/login-phone: sign in with a code sent to a verified phone number.
 * action=start sends the code (same answer whether or not the number has an account); action=verify signs in.
 * Staff still complete 2FA afterwards. Public · Step 0.7 · docs/auth-guide.md §6
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$action = (string) ($_POST['action'] ?? '');
$ip = bin2hex(client_ip_hash());
if ($action === 'start') {
    if (!bot_check('login-phone')) {
        form_fail('login-phone', ['phone' => t('common.bot.retry')], $_POST, '/login?with=phone');
    }
    if (!rate_limit('login-phone:' . $ip, 10, 900)) {
        form_fail('login-phone', ['phone' => t('auth.phone.too_many')], $_POST, '/login?with=phone');
    }
    $r = auth_phone_login_start((string) ($_POST['phone'] ?? ''));
    if (!$r['ok'] && $r['error'] === 'invalid') {
        form_fail('login-phone', ['phone' => t('auth.phone.invalid')], $_POST, '/login?with=phone');
    }
    $_SESSION['login_phone'] = $r['phone'];
    if (!$r['ok']) {
        flash('error', t('auth.phone.' . $r['error']));
    }
    redirect('/login?with=phone');
}
$phone = (string) ($_SESSION['login_phone'] ?? '');
if ($action === 'verify' && $phone !== '' && rate_limit('login-phone-code:' . $ip, 20, 900)) {
    $user = auth_phone_login($phone, (string) ($_POST['code'] ?? ''));
    if ($user !== null) {
        $next = auth_login_user($user, 'phone_code');
        if ($next === auth_home_path()) {
            flash('success', t('auth.login.welcome', ['name' => strtok((string) $user['display_name'], ' ')]));
        }
        redirect($next);
    }
}
form_fail('login-phone', ['code' => t('auth.phone.wrong_code')], [], '/login?with=phone');
