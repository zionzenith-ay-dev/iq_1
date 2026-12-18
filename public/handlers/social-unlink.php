<?php
/** IQSkool — POST /handlers/social-unlink: remove a linked Google / Facebook / LinkedIn sign-in (never the last way in). Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$provider = (string) ($_POST['provider'] ?? '');
$label = (string) (config("auth.providers.$provider.label") ?? $provider);
$ok = oauth_unlink($user['id'], $provider);
flash($ok ? 'success' : 'error', t($ok ? 'auth.social.unlinked' : 'auth.social.unlink_blocked', ['provider' => $label]));
redirect('/account/security');
