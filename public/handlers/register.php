<?php
/**
 * IQSkool — POST /handlers/register: create an account with email + password, then email verification
 * (and guardian consent for students under 18). Rate-limited, honeypot, never reveals existing emails.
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
session_boot();
$_SESSION['verify_email_hint'] = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
redirect('/verify-email?sent=1');
