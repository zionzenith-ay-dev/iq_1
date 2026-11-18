<?php
/**
 * IQSkool — social sign-in callback (/auth/oauth/callback?code=…&state=…). Register exactly this URL with Google,
 * Meta and LinkedIn: <APP_URL>/auth/oauth/callback. The provider comes from the session (saved with the state).
 * Verifies state, exchanges the code server-side (PKCE), verifies the ID token (Google, LinkedIn), then signs in,
 * links a verified email, links to the signed-in account (intent=link), or asks a new user to finish on
 * /auth/social-complete. Roles: public · Step 0.7 · docs/auth-guide.md §7
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

session_boot();
$provider = (string) ($_SESSION['oauth']['provider'] ?? ($_GET['provider'] ?? ''));
$label = (string) (oauth_providers()[$provider]['label'] ?? ucfirst($provider));
$intent = (string) ($_SESSION['oauth']['intent'] ?? 'login');
$back = match ($intent) { 'register' => '/register', 'link' => '/account/security', default => '/login' };
try {
    $profile = oauth_callback($provider, $_GET);
} catch (Throwable $e) {
    app_log('warning', 'oauth_callback_failed', ['provider' => $provider, 'reason' => $e->getMessage()]);
    $key = match ($e->getMessage()) { 'oauth_state_mismatch' => 'state', 'oauth_denied' => 'denied', default => 'failed' };
    flash('error', t("auth.social.$key", ['provider' => $label]));
    redirect($back);
}
if ($profile['intent'] === 'link') {
    $user = current_user();
    if ($user === null || $user['id'] !== $profile['link_user']) {
        flash('error', t('auth.social.state'));
        redirect('/login');
    }
    $error = oauth_link($user['id'], $profile);
    flash($error === '' ? 'success' : 'error', t($error === '' ? 'auth.social.linked' : "auth.social.$error", ['provider' => $label]));
    redirect('/account/security');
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
