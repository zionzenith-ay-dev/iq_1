<?php
/** IQSkool — POST /handlers/forgot-password: email a 30-minute reset link; identical response for unknown emails. Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
if (!bot_check('forgot')) {
    form_fail('forgot', ['email' => t('common.bot.retry')], $_POST, '/forgot-password');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    form_fail('forgot', ['email' => t('common.validation.email')], $_POST, '/forgot-password');
}
if (rate_limit('forgot:' . bin2hex(client_ip_hash()), 5, 3600) && rate_limit('forgot:' . hash('sha256', $email), 3, 3600)) {
    auth_request_password_reset($email);
}
flash('success', t('auth.forgot.sent'));
redirect('/forgot-password');
