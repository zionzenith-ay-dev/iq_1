<?php
/** IQSkool — POST /handlers/verify-email: resend the confirmation link (same answer whether or not the email exists). Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
if (rate_limit('verify-resend:' . bin2hex(client_ip_hash()), 5, 3600) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $user = auth_find_user_by_email($email);
    if ($user !== null && $user['email_verified_at'] === null) {
        auth_send_verification($user['id']);
    }
}
flash('success', t('auth.verify.resent'));
$back = (string) ($_POST['back'] ?? '');   // from the banner inside the app: stay on the same page
redirect(current_user() !== null && str_starts_with($back, '/') && !str_starts_with($back, '//') ? $back : '/verify-email');
