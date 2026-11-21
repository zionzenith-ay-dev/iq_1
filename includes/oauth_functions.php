<?php
/**
 * IQSkool — social sign-in with Google, Facebook and LinkedIn (OAuth 2.0 authorization code + PKCE, OpenID Connect
 * where the provider supports it). A local-only "devmock" provider lets the whole flow be tested without real keys.
 *
 * Rules: state, nonce and PKCE verifier live in the session and are single use; tokens are exchanged server-side;
 * an existing account is linked only when the provider says the email is verified; new social accounts still choose
 * a role and accept the terms on /auth/social-complete; staff accounts may not use social sign-in.
 * Spec: docs/auth-guide.md §4 · config/auth.php
 */
declare(strict_types=1);

/** Providers that are configured (client ID + secret set). devmock only when APP_ENV=local and AUTH_DEVMOCK=1. */
function oauth_providers(): array
{
    $out = [];
    foreach ((array) config('auth.providers') as $code => $p) {
        if ($code === 'devmock') {
            if (config('app.env') === 'local' && env('AUTH_DEVMOCK', '0') === '1') {
                $out[$code] = $p;
            }
            continue;
        }
        if ($p['client_id'] !== '' && $p['client_secret'] !== '') {
            $out[$code] = $p;
        }
    }
    return $out;
}

/**
 * The one callback URL to register with every provider: <APP_URL>/auth/oauth/callback (no query string, so it matches
 * exactly on Google, Meta and LinkedIn). The provider is remembered in the session with the state.
 */
function oauth_redirect_uri(string $provider = ''): string
{
    return config('auth.redirect_base') . '/auth/oauth/callback';
}

function oauth_b64url(string $bin): string
{
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

/** Build the provider's authorisation URL and remember state/nonce/PKCE in the session. */
function oauth_start(string $provider, string $intent): string
{
    $p = oauth_providers()[$provider] ?? null;
    if ($p === null) {
        throw new InvalidArgumentException('Unknown provider');
    }
    session_boot();
    $linkUser = $intent === 'link' ? (current_user()['id'] ?? null) : null;
    $state = oauth_b64url(random_bytes(24));
    $verifier = oauth_b64url(random_bytes(48));
    $nonce = oauth_b64url(random_bytes(16));
    $_SESSION['oauth'] = ['provider' => $provider, 'state' => $state, 'verifier' => $verifier, 'nonce' => $nonce,
                          'intent' => in_array($intent, ['register', 'link'], true) ? $intent : 'login', 'link_user' => $linkUser, 'at' => time()];
    $params = ['response_type' => 'code', 'client_id' => $p['client_id'], 'redirect_uri' => oauth_redirect_uri($provider),
               'scope' => $p['scope'], 'state' => $state, 'code_challenge' => oauth_b64url(hash('sha256', $verifier, true)),
               'code_challenge_method' => 'S256'] + $p['extra'];
    if (str_contains($p['scope'], 'openid')) {
        $params['nonce'] = $nonce;
    }
    return $p['authorize_url'] . (str_contains($p['authorize_url'], '?') ? '&' : '?') . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

/**
 * Handle the callback: check state, exchange the code, fetch the profile.
 * @return array{provider:string, subject:string, email:?string, email_verified:bool, name:string, intent:string, link_user:?string}  link_user: who started a "link" sign-in
 */
function oauth_callback(string $provider, array $query): array
{
    session_boot();
    $saved = $_SESSION['oauth'] ?? null;
    unset($_SESSION['oauth']);
    if (!is_array($saved) || $saved['provider'] !== $provider || time() - (int) $saved['at'] > 600
        || !hash_equals((string) $saved['state'], (string) ($query['state'] ?? ''))) {
        throw new RuntimeException('oauth_state_mismatch');
    }
    if (!empty($query['error'])) {
        throw new RuntimeException('oauth_denied');
    }
    $code = (string) ($query['code'] ?? '');
    if ($code === '') {
        throw new RuntimeException('oauth_no_code');
    }
    $profile = $provider === 'devmock' ? oauth_devmock_profile($code) : oauth_fetch_profile($provider, $code, (string) $saved['verifier'], (string) $saved['nonce']);
    return $profile + ['intent' => $saved['intent'], 'link_user' => $saved['link_user'] ?? null];
}

function oauth_fetch_profile(string $provider, string $code, string $verifier, string $nonce = ''): array
{
    $p = oauth_providers()[$provider];
    $token = oauth_http_post($p['token_url'], ['grant_type' => 'authorization_code', 'code' => $code,
        'redirect_uri' => oauth_redirect_uri($provider), 'client_id' => $p['client_id'], 'client_secret' => $p['client_secret'],
        'code_verifier' => $verifier]);
    $access = (string) ($token['access_token'] ?? '');
    if ($access === '') {
        throw new RuntimeException('oauth_token_failed');
    }
    if ($provider === 'facebook') {
        // Facebook Login is OAuth 2.0 (no ID token): read the profile from the Graph API with appsecret_proof.
        $url = $p['userinfo_url'] . (!empty($p['appsecret_proof']) ? '&appsecret_proof=' . hash_hmac('sha256', $access, $p['client_secret']) : '');
        $info = oauth_http_get($url, $access);
        return ['provider' => $provider, 'subject' => (string) ($info['id'] ?? ''),
                'email' => isset($info['email']) ? mb_strtolower((string) $info['email']) : null,
                'email_verified' => isset($info['email']),   // Graph only returns an email the person confirmed with Facebook
                'name' => (string) ($info['name'] ?? '')];
    }
    // Google and LinkedIn are OpenID Connect: verify the signed ID token (issuer, audience, expiry, nonce, signature).
    $claims = oauth_verify_id_token($provider, (string) ($token['id_token'] ?? ''), $nonce);
    if (empty($claims['email'])) {
        $claims += oauth_http_get($p['userinfo_url'], $access);   // some accounts omit email from the ID token
    }
    return ['provider' => $provider, 'subject' => (string) $claims['sub'],
            'email' => isset($claims['email']) ? mb_strtolower((string) $claims['email']) : null,
            'email_verified' => filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOL),
            'name' => (string) ($claims['name'] ?? trim(($claims['given_name'] ?? '') . ' ' . ($claims['family_name'] ?? '')))];
}

/** Verify an OpenID Connect ID token (RS256) against the provider's published keys. Returns its claims. */
function oauth_verify_id_token(string $provider, string $jwt, string $nonce): array
{
    $p = (array) config("auth.providers.$provider");
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) {
        throw new RuntimeException('oauth_id_token_missing');
    }
    [$h64, $c64, $s64] = $parts;
    $header = json_decode((string) oauth_b64url_decode($h64), true);
    $claims = json_decode((string) oauth_b64url_decode($c64), true);
    if (!is_array($header) || !is_array($claims) || ($header['alg'] ?? '') !== 'RS256') {
        throw new RuntimeException('oauth_id_token_format');
    }
    $key = oauth_jwk_pem($provider, (string) ($header['kid'] ?? ''));
    if ($key === null || openssl_verify("$h64.$c64", (string) oauth_b64url_decode($s64), $key, OPENSSL_ALGO_SHA256) !== 1) {
        throw new RuntimeException('oauth_id_token_signature');
    }
    $aud = (array) ($claims['aud'] ?? []);
    $now = time();
    if (!in_array($claims['iss'] ?? '', (array) ($p['issuer'] ?? []), true) || !in_array($p['client_id'], $aud, true)
        || (int) ($claims['exp'] ?? 0) < $now - 60 || (int) ($claims['iat'] ?? $now) > $now + 300 || empty($claims['sub'])
        || ($nonce !== '' && isset($claims['nonce']) && !hash_equals($nonce, (string) $claims['nonce']))) {
        throw new RuntimeException('oauth_id_token_claims');
    }
    return $claims;
}

function oauth_b64url_decode(string $s): string|false
{
    return base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
}

/** PEM public key for a key ID from the provider's JWKS (cached for an hour in storage/cache). */
function oauth_jwk_pem(string $provider, string $kid): ?string
{
    $url = (string) config("auth.providers.$provider.jwks_url");
    $cache = IQS_ROOT . '/storage/cache/jwks-' . preg_replace('/[^a-z]/', '', $provider) . '.json';
    $jwks = is_file($cache) && filemtime($cache) > time() - 3600 ? json_decode((string) file_get_contents($cache), true) : null;
    if (!is_array($jwks) || !in_array($kid, array_column($jwks['keys'] ?? [], 'kid'), true)) {
        $jwks = oauth_http($url, ['Accept: application/json'], null);
        @file_put_contents($cache, json_encode($jwks));
    }
    foreach ($jwks['keys'] ?? [] as $k) {
        if (($k['kid'] ?? '') === $kid && ($k['kty'] ?? '') === 'RSA') {
            return oauth_rsa_pem((string) oauth_b64url_decode($k['n']), (string) oauth_b64url_decode($k['e']));
        }
    }
    return null;
}

/** Build a PEM SubjectPublicKeyInfo from an RSA modulus and exponent (raw big-endian bytes). */
function oauth_rsa_pem(string $n, string $e): string
{
    $int = static function (string $bytes): string {
        if (ord($bytes[0]) > 0x7f) {
            $bytes = "\x00" . $bytes;
        }
        return "\x02" . oauth_der_len(strlen($bytes)) . $bytes;
    };
    $rsaKey = $int($n) . $int($e);
    $rsaKey = "\x30" . oauth_der_len(strlen($rsaKey)) . $rsaKey;
    $bitString = "\x03" . oauth_der_len(strlen($rsaKey) + 1) . "\x00" . $rsaKey;
    $algo = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";   // rsaEncryption, NULL
    $spki = "\x30" . oauth_der_len(strlen($algo . $bitString)) . $algo . $bitString;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

function oauth_der_len(int $len): string
{
    if ($len < 0x80) {
        return chr($len);
    }
    $bytes = ltrim(pack('N', $len), "\x00");
    return chr(0x80 | strlen($bytes)) . $bytes;
}

function oauth_http_post(string $url, array $form): array
{
    return oauth_http($url, ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'], http_build_query($form));
}

function oauth_http_get(string $url, string $accessToken): array
{
    return oauth_http($url, ['Authorization: Bearer ' . $accessToken, 'Accept: application/json'], null);
}

function oauth_http(string $url, array $headers, ?string $body): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => $headers, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_SSL_VERIFYPEER => true]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $data = is_string($res) ? json_decode($res, true) : null;
    if ($status < 200 || $status >= 300 || !is_array($data)) {
        app_log('warning', 'oauth_http_failed', ['host' => parse_url($url, PHP_URL_HOST), 'status' => $status]);
        throw new RuntimeException('oauth_http_failed');
    }
    return $data;
}

// --- devmock (local testing only) -------------------------------------------------------------------------------

/** Sign a fake profile into a short-lived code (HMAC with the app secret). */
function oauth_devmock_code(string $email, string $name, bool $verified): string
{
    $payload = oauth_b64url(json_encode(['email' => mb_strtolower($email), 'name' => $name, 'v' => $verified, 'exp' => time() + 120]));
    return $payload . '.' . oauth_b64url(hash_hmac('sha256', $payload, auth_secret_key(), true));
}

function oauth_devmock_profile(string $code): array
{
    if (!isset(oauth_providers()['devmock'])) {
        throw new RuntimeException('oauth_devmock_disabled');
    }
    [$payload, $sig] = array_pad(explode('.', $code, 2), 2, '');
    if (!hash_equals(oauth_b64url(hash_hmac('sha256', $payload, auth_secret_key(), true)), $sig)) {
        throw new RuntimeException('oauth_devmock_bad_code');
    }
    $data = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);
    if (!is_array($data) || (int) $data['exp'] < time()) {
        throw new RuntimeException('oauth_devmock_expired');
    }
    return ['provider' => 'devmock', 'subject' => 'dev:' . $data['email'], 'email' => $data['email'],
            'email_verified' => (bool) $data['v'], 'name' => (string) $data['name']];
}

// --- what to do with a verified profile --------------------------------------------------------------------------

/**
 * Decide the outcome of a social sign-in.
 * @return array{action:string, user?:array, reason?:string}  action: login | complete | error
 */
function oauth_resolve(array $profile): array
{
    if ($profile['subject'] === '') {
        return ['action' => 'error', 'reason' => 'profile'];
    }
    $identity = db_one('SELECT user_id FROM acc_oauth_identities WHERE provider = ? AND provider_subject = ?', [$profile['provider'], $profile['subject']]);
    if ($identity !== null) {
        $user = auth_find_user($identity['user_id']);
        db_exec('UPDATE acc_oauth_identities SET last_login_at = CURRENT_TIMESTAMP(3) WHERE provider = ? AND provider_subject = ?', [$profile['provider'], $profile['subject']]);
        return oauth_login_allowed($user);
    }
    $user = $profile['email'] ? auth_find_user_by_email($profile['email']) : null;
    if ($user !== null) {
        if (!$profile['email_verified']) {
            return ['action' => 'error', 'reason' => 'unverified_match'];   // could be someone else's address: use the password
        }
        if (auth_is_staff($user['id'])) {
            return ['action' => 'error', 'reason' => 'staff'];
        }
        db_exec('INSERT INTO acc_oauth_identities (id, user_id, provider, provider_subject, email, last_login_at) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP(3))',
            [uuid7(), $user['id'], $profile['provider'], $profile['subject'], $profile['email']]);
        if ($user['status'] === 'pending_verification') {
            db_exec("UPDATE acc_users SET email_verified_at = CURRENT_TIMESTAMP(3), status = 'active' WHERE id = ? AND role_primary <> 'learner'", [$user['id']]);
            $user = auth_find_user($user['id']);
        }
        audit('auth.social_linked', 'user', $user['id'], 'user', $user['id'], ['provider' => $profile['provider']]);
        return oauth_login_allowed($user);
    }
    if (!$profile['email']) {
        return ['action' => 'error', 'reason' => 'no_email'];
    }
    return ['action' => 'complete'];
}

function oauth_login_allowed(?array $user): array
{
    if ($user === null || in_array($user['status'], ['locked', 'deleted'], true)) {
        return ['action' => 'error', 'reason' => 'unavailable'];
    }
    if ($user['status'] === 'pending_consent') {
        return ['action' => 'error', 'reason' => 'awaiting_consent'];
    }
    if ($user['status'] === 'pending_verification') {
        return ['action' => 'error', 'reason' => 'unverified'];
    }
    return ['action' => 'login', 'user' => $user];
}

// --- linking social accounts to a signed-in account (/account/security) -------------------------------------------

/** Attach a provider identity to the signed-in user. Returns '' on success or an auth.social.* error key. */
function oauth_link(string $userId, array $profile): string
{
    if ($profile['subject'] === '') {
        return 'profile';
    }
    if (auth_is_staff($userId)) {
        return 'staff';
    }
    $existing = db_one('SELECT user_id FROM acc_oauth_identities WHERE provider = ? AND provider_subject = ?', [$profile['provider'], $profile['subject']]);
    if ($existing !== null) {
        return $existing['user_id'] === $userId ? '' : 'linked_elsewhere';
    }
    db_exec('DELETE FROM acc_oauth_identities WHERE user_id = ? AND provider = ?', [$userId, $profile['provider']]);
    db_exec('INSERT INTO acc_oauth_identities (id, user_id, provider, provider_subject, email, last_login_at) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP(3))',
        [uuid7(), $userId, $profile['provider'], $profile['subject'], $profile['email']]);
    audit('auth.social_linked', 'user', $userId, 'user', $userId, ['provider' => $profile['provider']]);
    return '';
}

/** Social identities linked to a user. */
function oauth_identities(string $userId): array
{
    return db_all('SELECT provider, email, created_at, last_login_at FROM acc_oauth_identities WHERE user_id = ? ORDER BY created_at', [$userId]);
}

/** Remove a linked provider, unless it is the only way left to sign in. */
function oauth_unlink(string $userId, string $provider): bool
{
    $cred = db_one('SELECT password_hash FROM acc_credentials WHERE user_id = ?', [$userId]);
    $others = (int) (db_one('SELECT COUNT(*) AS n FROM acc_oauth_identities WHERE user_id = ? AND provider <> ?', [$userId, $provider])['n'] ?? 0);
    if (empty($cred['password_hash']) && $others === 0) {
        return false;
    }
    $n = db_exec('DELETE FROM acc_oauth_identities WHERE user_id = ? AND provider = ?', [$userId, $provider]);
    if ($n > 0) {
        audit('auth.social_unlinked', 'user', $userId, 'user', $userId, ['provider' => $provider]);
    }
    return $n > 0;
}
