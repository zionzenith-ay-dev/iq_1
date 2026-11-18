<?php
/**
 * IQSkool — LOCAL ONLY helper for staff two-step verification with demo accounts.
 *
 * Usage: php scripts/dev/totp.php <email>
 *   Enrols an authenticator secret for the account if it has none, then prints the setup key and the current code.
 *   Refused unless APP_ENV=local. Never use on staging or production data.
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (config('app.env') !== 'local') {
    fwrite(STDERR, "Refused: APP_ENV must be local.\n");
    exit(1);
}
$email = $argv[1] ?? '';
$user = auth_find_user_by_email($email);
if ($user === null) {
    fwrite(STDERR, "No account for '$email'. Run: php scripts/db-seed.php --demo\n");
    exit(1);
}
$factor = auth_mfa_factor($user['id']);
if ($factor === null) {
    $secret = totp_base32_encode(random_bytes(20));
    auth_enable_totp($user['id'], $secret);
    echo "Enrolled a new authenticator secret for $email\n";
} else {
    $secret = (string) auth_decrypt((string) $factor['secret_enc']);
    if ($secret === '') {
        fwrite(STDERR, "Could not decrypt the stored secret (APP_KEY changed?). Delete the factor and run again.\n");
        exit(1);
    }
}
$left = 30 - time() % 30;
echo "Setup key: $secret\nCurrent code: " . totp_code($secret) . " (valid for {$left}s)\n";
