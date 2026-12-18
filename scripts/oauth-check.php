<?php
/**
 * IQSkool — check social sign-in configuration before going live.
 *
 * Usage: php scripts/oauth-check.php [--online]
 *   Lists each provider (Google, Facebook, LinkedIn): whether keys are set, the exact redirect URI to register,
 *   and with --online fetches each OpenID discovery document and key set to confirm the endpoints in
 *   config/auth.php still match. Never prints secrets.
 * Spec: docs/auth-guide.md §7 · docs/local-setup.md §5b
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$online = in_array('--online', $argv, true);
$redirect = oauth_redirect_uri();
$problems = 0;
echo "Redirect URI to register with every provider: $redirect\n";
if (!str_starts_with($redirect, 'https://') && config('app.env') !== 'local') {
    echo "  WARNING: providers require https outside localhost — set APP_URL to the https address.\n";
    $problems++;
}
foreach (['google', 'facebook', 'linkedin'] as $code) {
    $p = (array) config("auth.providers.$code");
    $on = $p['client_id'] !== '' && $p['client_secret'] !== '';
    printf("\n%-9s %s\n", $p['label'], $on ? 'configured (button shown)' : 'not configured (button hidden): set ' . strtoupper($code) . '_CLIENT_ID and _SECRET');
    if (!$online || empty($p['discovery_url'])) {
        continue;
    }
    try {
        $doc = oauth_http((string) $p['discovery_url'], ['Accept: application/json'], null);
        foreach (['authorization_endpoint' => 'authorize_url', 'token_endpoint' => 'token_url', 'userinfo_endpoint' => 'userinfo_url', 'jwks_uri' => 'jwks_url'] as $k => $cfg) {
            $match = ($doc[$k] ?? '') === $p[$cfg];
            echo '  ' . ($match ? 'ok  ' : 'DIFF') . " $k" . ($match ? '' : ": provider says {$doc[$k]}, config has {$p[$cfg]}") . "\n";
            $problems += $match ? 0 : 1;
        }
        $issuerOk = in_array($doc['issuer'] ?? '', (array) $p['issuer'], true);
        echo '  ' . ($issuerOk ? 'ok  ' : 'DIFF') . " issuer {$doc['issuer']}\n";
        $problems += $issuerOk ? 0 : 1;
        $keys = oauth_http((string) $p['jwks_url'], ['Accept: application/json'], null)['keys'] ?? [];
        echo '  ' . ($keys ? 'ok  ' : 'FAIL') . ' signing keys: ' . count($keys) . "\n";
        $problems += $keys ? 0 : 1;
    } catch (Throwable $e) {
        echo "  FAIL could not reach discovery document ({$e->getMessage()})\n";
        $problems++;
    }
}
echo $problems === 0 ? "\nNo problems found.\n" : "\n$problems problem(s) found.\n";
exit($problems === 0 ? 0 : 1);
