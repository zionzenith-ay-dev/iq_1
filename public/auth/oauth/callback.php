<?php
/**
 * IQSkool — social sign-in callback (/auth/oauth/callback?provider=…&code=…&state=…).
 * Verifies state, exchanges the code server-side, then signs in, links a verified email, or asks the new user to
 * finish registration on /auth/social-complete. Roles: public · Step 0.7 · docs/auth-guide.md §4
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

session_boot();
$provider = (string) ($_GET['provider'] ?? '');
$label = (string) (oauth_providers()[$provider]['label'] ?? ucfirst($provider));
$intent = (string) ($_SESSION['oauth']['intent'] ?? 'login');
$back = $intent === 'register' ? '/register' : '/login';
try {
    $profile = oauth_callback($provider, $_GET);
} catch (Throwable $e) {
    app_log('warning', 'oauth_callback_failed', ['provider' => $provider, 'reason' => $e->getMessage()]);
    $key = match ($e->getMessage()) { 'oauth_state_mismatch' => 'state', 'oauth_denied' => 'denied', default => 'failed' };
    flash('error', t("auth.social.$key", ['provider' => $label]));
    redirect($back);
}
$outcome = oauth_resolve($profile);
if ($outcome['action'] === 'login') {
    $next = auth_login_user($outcome['user'], $provider);
    flash('success', t('auth.login.welcome', ['name' => strtok((string) $outcome['user']['display_name'], ' ')]));
    redirect($next);
}
if ($outcome['action'] === 'complete') {
    if (!feature_on('auth.registration')) {
        flash('error', t('auth.register.closed'));
        redirect('/register');
    }
    $_SESSION['social_pending'] = $profile + ['at' => time()];
    redirect('/auth/social-complete');
}
flash('error', t('auth.social.' . $outcome['reason'], ['provider' => $label]));
redirect($back);
