<?php
/**
 * IQSkool — app API basics: app tokens for adults (create, list, revoke, resolve), bearer authentication with
 * scopes, JSON responses and RFC 9457 problem+json errors. Tokens are opaque ("iqs_" + 40 characters), shown once,
 * stored as a SHA-256 hash, scoped and expiring (90 days by default); never issued to children.
 * Spec: docs/API.md §3 (tokens), §5 (conventions), §6 (errors) · DATABASE.md §5.1
 */
declare(strict_types=1);

/** Scopes an adult can give an app token (docs/API.md §3). */
const API_TOKEN_SCOPES = ['profile:read', 'children:read', 'progress:read', 'notifications:read', 'billing:read'];
const API_TOKEN_DAYS = [30, 90, 365];
const API_TOKEN_MAX = 10;

/** Active (unexpired, not revoked) and recent tokens for a user, newest first. Never returns the hash. */
function api_tokens_for(string $userId): array
{
    return db_all("SELECT id, name, prefix, scopes, expires_at, last_used_at, revoked_at, created_at FROM acc_api_tokens
                   WHERE owner_type = 'user' AND owner_id = ? AND (revoked_at IS NULL OR revoked_at > UTC_TIMESTAMP() - INTERVAL 30 DAY)
                   ORDER BY created_at DESC LIMIT 50", [$userId]);
}

/**
 * Create a token for an adult. Returns the raw token once (it can't be shown again).
 * @return array{ok:bool, error?:string, token?:string, id?:string}
 */
function api_token_create(array $user, string $name, array $scopes, int $days): array
{
    if (!empty($user['is_child'])) {
        return ['ok' => false, 'error' => t('account.tokens_adults')];
    }
    $name = trim($name);
    $scopes = array_values(array_intersect(API_TOKEN_SCOPES, $scopes));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
        return ['ok' => false, 'error' => t('account.token_name')];
    }
    if ($scopes === []) {
        return ['ok' => false, 'error' => t('account.token_scopes')];
    }
    if (!in_array($days, API_TOKEN_DAYS, true)) {
        return ['ok' => false, 'error' => t('account.token_days')];
    }
    $active = (int) (db_one("SELECT COUNT(*) AS n FROM acc_api_tokens WHERE owner_type = 'user' AND owner_id = ? AND revoked_at IS NULL AND expires_at > UTC_TIMESTAMP()", [$user['id']])['n'] ?? 0);
    if ($active >= API_TOKEN_MAX) {
        return ['ok' => false, 'error' => t('account.token_max', ['n' => API_TOKEN_MAX])];
    }
    $raw = 'iqs_' . rtrim(strtr(base64_encode(random_bytes(30)), '+/', 'AZ'), '=');
    $id = uuid7();
    db_exec("INSERT INTO acc_api_tokens (id, owner_type, owner_id, name, prefix, token_hash, scopes, expires_at) VALUES (?, 'user', ?, ?, ?, ?, ?, UTC_TIMESTAMP(3) + INTERVAL ? DAY)",
        [$id, $user['id'], $name, substr($raw, 0, 8), hash('sha256', $raw, true), json_encode($scopes), $days]);
    audit('account.token_created', 'user', $user['id'], 'api_token', $id, ['scopes' => $scopes, 'days' => $days]);
    return ['ok' => true, 'token' => $raw, 'id' => $id];
}

function api_token_revoke(array $user, string $tokenId): bool
{
    $n = db_exec("UPDATE acc_api_tokens SET revoked_at = UTC_TIMESTAMP(3) WHERE id = ? AND owner_type = 'user' AND owner_id = ? AND revoked_at IS NULL", [$tokenId, $user['id']]);
    if ($n > 0) {
        audit('account.token_revoked', 'user', $user['id'], 'api_token', $tokenId);
    }
    return $n > 0;
}

/**
 * The account behind a raw bearer token, or null (unknown, expired, revoked, or the account isn't active).
 * @return array{user:array, scopes:list<string>, token_id:string}|null
 */
function api_token_resolve(string $raw): ?array
{
    if (!str_starts_with($raw, 'iqs_') || strlen($raw) < 20 || strlen($raw) > 80) {
        return null;
    }
    $t = db_one("SELECT id, owner_id, scopes, last_used_at FROM acc_api_tokens WHERE token_hash = ? AND owner_type = 'user' AND revoked_at IS NULL AND expires_at > UTC_TIMESTAMP(3)",
        [hash('sha256', $raw, true)]);
    if ($t === null) {
        return null;
    }
    $u = auth_find_user($t['owner_id']);
    if ($u === null || $u['status'] !== 'active') {
        return null;
    }
    if ($t['last_used_at'] === null || strtotime($t['last_used_at'] . ' UTC') < time() - 300) {
        db_exec('UPDATE acc_api_tokens SET last_used_at = UTC_TIMESTAMP(3) WHERE id = ?', [$t['id']]);
    }
    return ['user' => ['id' => $u['id'], 'name' => $u['display_name'], 'email' => $u['email'], 'roles' => auth_user_roles($u['id']), 'is_child' => false, 'learner_id' => null],
            'scopes' => json_decode((string) $t['scopes'], true) ?: [], 'token_id' => $t['id']];
}

/** Send JSON and stop. */
function api_json(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/** Send an RFC 9457 problem and stop. $code is the machine-readable error code (docs/API.md §6). */
function api_error(int $status, string $code, string $detail = ''): never
{
    http_response_code($status);
    header('Content-Type: application/problem+json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['type' => 'https://iqskool.com/problems/' . $code, 'title' => $code, 'status' => $status, 'detail' => $detail], JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Authenticate an API request by bearer token and require a scope. Rate limited per token (120 requests a minute).
 * @return array{user:array, scopes:list<string>, token_id:string}
 */
function api_auth(string $scope): array
{
    $h = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($h === '' && function_exists('getallheaders')) {   // some servers only expose it here
        $h = (string) (array_change_key_case((array) getallheaders(), CASE_LOWER)['authorization'] ?? '');
    }
    $p = preg_match('/^Bearer\s+(\S+)$/i', $h, $m) ? api_token_resolve($m[1]) : null;
    if ($p === null) {
        header('WWW-Authenticate: Bearer');
        api_error(401, 'auth.invalid_token', 'Missing, expired or revoked token.');
    }
    if (!in_array($scope, $p['scopes'], true)) {
        api_error(403, 'auth.scope_missing', "This token doesn't have the $scope scope.");
    }
    if (!rate_limit('api:' . $p['token_id'], 120, 60)) {
        header('Retry-After: 60');
        api_error(429, 'rate_limited', 'Too many requests.');
    }
    return $p;
}
