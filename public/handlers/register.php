<?php
/**
 * IQSkool — POST /handlers/register: create an account with email + password and sign it straight in (adults and
 * students 18+ confirm their email later; students under 18 wait for their guardian's approval). With
 * VERIFY_EMAIL_BEFORE_USE=1 everyone confirms their email first. Rate-limited, honeypot; an existing email gets an
 * email to its owner instead of a second account.
 * Step 0.7 · docs/auth-guide.md §2
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
if (!feature_on('auth.registration')) {
    redirect('/register');
}
if (trim((string) ($_POST['website'] ?? '')) !== '') {   // honeypot
    redirect('/verify-email?sent=1');
}
if (!bot_check('register')) {
    form_fail('register', ['email' => t('common.bot.retry')], $_POST, '/register');
}
$scale = (int) config('auth.rate_limit_scale', 1);
[$limit, $window] = config('auth.register_rate_limit');
if (!rate_limit('register:' . bin2hex(client_ip_hash()), (int) $limit * $scale, (int) $window)) {
    form_fail('register', ['email' => t('auth.register.rate_limited')], $_POST, '/register');
}
$result = auth_register($_POST);
if (!$result['ok']) {
    form_fail('register', $result['errors'], $_POST, '/register' . (isset($_POST['role']) ? '?role=' . rawurlencode((string) $_POST['role']) : ''));
}
$etutor = (string) ($_POST['etutor'] ?? '');
if ($etutor !== '') {
    etutor_note_signup((string) ($_POST['email'] ?? ''), $etutor);   // sign-up through an educator's eTutor link
}
if (!empty($result['signed_in']) && ($user = auth_find_user((string) $result['user_id'])) !== null) {
    $after = (string) ($_SESSION['after_login'] ?? '');   // e.g. /checkout?type=cart when sign-up started from the cart
    $next = auth_login_user($user, 'register');   // straight in: the email is confirmed later from the banner
    if ($after !== '' && str_starts_with($after, '/') && !str_starts_with($after, '//')) {
        unset($_SESSION['after_login']);
        $next = $after;
    }
    flash('success', t('auth.register.welcome', ['name' => explode(' ', (string) $user['display_name'])[0]]));
    redirect($next);
}
session_boot();
$_SESSION['verify_email_hint'] = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
redirect('/verify-email?sent=1' . (!empty($result['needs_consent']) ? '&guardian=1' : ''));
