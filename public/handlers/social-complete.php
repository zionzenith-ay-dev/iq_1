<?php
/** IQSkool — POST /handlers/social-complete: create the account for a pending social profile, then sign in or await consent. Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$pending = $_SESSION['social_pending'] ?? null;
if (!is_array($pending) || time() - (int) $pending['at'] > 900 || !feature_on('auth.registration')) {
    unset($_SESSION['social_pending']);
    flash('error', t('auth.register.social_expired'));
    redirect('/register');
}
$input = $_POST;
$input['email'] = (string) $pending['email'];
$result = auth_register($input, $pending);
if (!$result['ok']) {
    form_fail('social', $result['errors'], $_POST, '/auth/social-complete');
}
unset($_SESSION['social_pending']);
if (!empty($result['needs_consent'])) {
    flash('success', t('auth.register.check_guardian'));
    redirect('/login');
}
if (!empty($result['needs_verification']) || empty($result['user_id'])) {
    redirect('/verify-email?sent=1');
}
$user = auth_find_user($result['user_id']);
redirect(auth_login_user($user, (string) $pending['provider']));
