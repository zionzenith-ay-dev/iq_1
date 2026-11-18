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
$intent = in_array($_GET['intent'] ?? '', ['register', 'link'], true) ? (string) $_GET['intent'] : 'login';
$back = match ($intent) { 'register' => '/register', 'link' => '/account/security', default => '/login' };
if ($intent === 'link' && current_user() === null) {
    redirect('/login');
}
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
