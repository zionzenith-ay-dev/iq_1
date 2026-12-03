<?php
/**
 * IQSkool — POST /handlers/login: rate-limited password sign-in with lockout, then 2FA for staff.
 * Generic error messages so the form never reveals whether an email has an account. Step 0.7 · docs/auth-guide.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$scale = (int) config('auth.rate_limit_scale', 1);
[$limit, $window] = config('auth.login_rate_limit');
if (!rate_limit('login:' . bin2hex(client_ip_hash()), (int) $limit * 3 * $scale, (int) $window)
    || !rate_limit('login:' . hash('sha256', $email), (int) $limit * $scale, (int) $window)) {
    form_fail('login', ['email' => t('auth.login.rate_limited')], ['email' => $email], '/login');
}
if (!bot_check('login')) {
    form_fail('login', ['email' => t('common.bot.retry')], ['email' => $email], '/login');
}
if ($email === '' || $password === '') {
    form_fail('login', ['email' => t('auth.login.invalid')], ['email' => $email], '/login');
}
$result = auth_attempt_login($email, $password);
if (!$result['ok']) {
    bot_note_failure();
    if ($result['error'] === 'unverified') {
        auth_send_verification($result['user']['id']);
    } elseif ($result['error'] === 'awaiting_consent' && !empty($result['user']['guardian_email'])) {
        auth_send_guardian_consent($result['user']['id'], (string) $result['user']['guardian_email']);
    }
    form_fail('login', ['email' => t('auth.login.' . $result['error'])], ['email' => $email], '/login');
}
$next = auth_login_user($result['user']);
$after = $_SESSION['after_login'] ?? null;
unset($_SESSION['after_login']);
if ($next !== auth_home_path()) {
    $_SESSION['after_login'] = $after;   // keep it for after the 2FA step
    redirect($next);
}
flash('success', t('auth.login.welcome', ['name' => strtok((string) $result['user']['display_name'], ' ')]));
redirect(is_string($after) && str_starts_with($after, '/') ? $after : $next);
