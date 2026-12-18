<?php
/** IQSkool — POST /handlers/parent-consent: record guardian consent, create/confirm the parent account, sign the parent in. Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$raw = (string) ($_POST['token'] ?? '');
if (!rate_limit('consent:' . bin2hex(client_ip_hash()), 10, 3600)) {
    flash('error', t('auth.login.rate_limited'));
    redirect('/parent-consent?token=' . rawurlencode($raw));
}
$token = auth_find_token('guardian_consent', $raw);
$child = $token ? (string) (auth_find_user($token['user_id'])['display_name'] ?? '') : '';
$result = auth_complete_guardian_consent($raw, $_POST);
if (!$result['ok']) {
    form_fail('consent', $result['errors'], $_POST, '/parent-consent?token=' . rawurlencode($raw));
}
$guardian = auth_find_user($result['guardian_id']);
$next = auth_login_user($guardian, 'guardian_consent');
flash('success', t('auth.consent.done', ['child' => $child]));
redirect($next);
