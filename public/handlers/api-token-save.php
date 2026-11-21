<?php
/** IQSkool — POST /handlers/api-token-save: create (action=create) or revoke (action=revoke) an app token. Roles: adults · Step 2.6 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (($_POST['action'] ?? '') === 'revoke') {
    flash(api_token_revoke($user, (string) ($_POST['id'] ?? '')) ? 'success' : 'error', t('account.token_revoked'));
    redirect('/account/api-tokens');
}
if (!rate_limit('api-token:' . $user['id'], 10, 3600)) {
    form_fail('api-token', ['name' => t('account.too_many')], $_POST, '/account/api-tokens');
}
$r = api_token_create($user, (string) ($_POST['name'] ?? ''), array_filter((array) ($_POST['scopes'] ?? []), 'is_string'), (int) ($_POST['days'] ?? 0));
if (!$r['ok']) {
    form_fail('api-token', [str_contains($r['error'], 'read') ? 'scopes' : 'name' => $r['error']], $_POST, '/account/api-tokens');
}
$_SESSION['new_api_token'] = $r['token'];   // shown once on the next page view, then forgotten
redirect('/account/api-tokens');
