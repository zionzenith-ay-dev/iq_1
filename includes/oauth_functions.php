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

function oauth_redirect_uri(string $provider): string
{
    return config('auth.redirect_base') . '/auth/oauth/callback?provider=' . rawurlencode($provider);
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
    $state = oauth_b64url(random_bytes(24));
    $verifier = oauth_b64url(random_bytes(48));
    $nonce = oauth_b64url(random_bytes(16));
    $_SESSION['oauth'] = ['provider' => $provider, 'state' => $state, 'verifier' => $verifier, 'nonce' => $nonce,
                          'intent' => $intent === 'register' ? 'register' : 'login', 'at' => time()];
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
 * @return array{provider:string, subject:string, email:?string, email_verified:bool, name:string, intent:string}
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
    $profile = $provider === 'devmock' ? oauth_devmock_profile($code) : oauth_fetch_profile($provider, $code, (string) $saved['verifier']);
    return $profile + ['intent' => $saved['intent']];
}

function oauth_fetch_profile(string $provider, string $code, string $verifier): array
{
    $p = oauth_providers()[$provider];
    $token = oauth_http_post($p['token_url'], ['grant_type' => 'authorization_code', 'code' => $code,
        'redirect_uri' => oauth_redirect_uri($provider), 'client_id' => $p['client_id'], 'client_secret' => $p['client_secret'],
        'code_verifier' => $verifier]);
    $access = (string) ($token['access_token'] ?? '');
    if ($access === '') {
        throw new RuntimeException('oauth_token_failed');
    }
    $info = oauth_http_get($p['userinfo_url'], $access);
    return match ($provider) {
        'google', 'linkedin' => [
            'provider' => $provider, 'subject' => (string) ($info['sub'] ?? ''), 'email' => isset($info['email']) ? mb_strtolower((string) $info['email']) : null,
            'email_verified' => filter_var($info['email_verified'] ?? false, FILTER_VALIDATE_BOOL), 'name' => (string) ($info['name'] ?? ''),
        ],
        // Facebook only returns an email the person has confirmed with Facebook.
        'facebook' => [
            'provider' => $provider, 'subject' => (string) ($info['id'] ?? ''), 'email' => isset($info['email']) ? mb_strtolower((string) $info['email']) : null,
            'email_verified' => isset($info['email']), 'name' => (string) ($info['name'] ?? ''),
        ],
        default => throw new RuntimeException('oauth_unknown_provider'),
    } ?: throw new RuntimeException('oauth_profile_failed');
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
