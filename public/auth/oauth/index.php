<?php
/**
 * IQSkool — start social sign-in (/auth/oauth?provider=google|facebook|linkedin&intent=login|register).
 * Stores state, nonce and PKCE verifier in the session and redirects to the provider.
 * Roles: public · Step 0.7 · docs/auth-guide.md §4
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

session_boot();
$provider = (string) ($_GET['provider'] ?? '');
$intent = ($_GET['intent'] ?? 'login') === 'register' ? 'register' : 'login';
$back = $intent === 'register' ? '/register' : '/login';
if (!isset(oauth_providers()[$provider])) {
    flash('error', t('auth.social.none'));
    redirect($back);
}
if (!rate_limit('oauth:' . bin2hex(client_ip_hash()), 20, 900)) {
    flash('error', t('auth.login.rate_limited'));
    redirect($back);
}
$url = oauth_start($provider, $intent);
header('Location: ' . $url, true, 303);   // external redirect to the provider (redirect() only allows local paths)
exit;
