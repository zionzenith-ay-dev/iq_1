<?php
/**
 * IQSkool — security helpers: escaping, sessions, CSRF, POST-only, rate limits, flash messages, headers.
 * Spec: docs/security.md · docs/build-guide.md §1
 */
declare(strict_types=1);

/** Escape for HTML output. Use for every dynamic value. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('Content-Security-Policy: ' . config('security.csp'));
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('X-Frame-Options: DENY');
    header('X-Request-Id: ' . request_id());
    if (config('security.hsts')) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/** Start the session (Redis when REDIS_URL is set, files otherwise) only when needed. */
function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
        return;
    }
    if (headers_sent($file, $line)) {
        // Sessions must start before output; bootstrap resumes existing sessions early, pages with forms call csrf_token() first.
        app_log('error', 'session_after_output', ['file' => str_replace(IQS_ROOT, '', $file), 'line' => $line]);
        return;
    }
    $redis = (string) config('redis.url');
    if ($redis !== '' && extension_loaded('redis')) {
        ini_set('session.save_handler', 'redis');
        ini_set('session.save_path', $redis);
    }
    session_name((string) config('security.session_name'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => str_starts_with((string) config('app.url'), 'https://'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    session_boot();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    session_boot();
    $sent = (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return $sent !== '' && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

/** Handlers: allow POST only and verify CSRF, otherwise stop with 405/419. */
function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed');
    }
    if (!csrf_verify()) {
        http_response_code(419);
        require IQS_ROOT . '/public/errors/419.php';
        exit;
    }
}

/** Fixed-window rate limit. Uses Redis when available, otherwise the session (local fallback). */
function rate_limit(string $key, int $limit, int $windowSeconds): bool
{
    $bucket = $key . ':' . intdiv(time(), $windowSeconds);
    $redisUrl = (string) config('redis.url');
    if ($redisUrl !== '' && class_exists('Redis')) {
        try {
            $parts = parse_url($redisUrl);
            $r = new Redis();
            $r->connect($parts['host'] ?? '127.0.0.1', (int) ($parts['port'] ?? 6379), 1.0);
            $count = $r->incr("rl:$bucket");
            $r->expire("rl:$bucket", $windowSeconds);
            return $count <= $limit;
        } catch (Throwable $e) {
            app_log('warning', 'rate_limit_redis_failed', ['message' => $e->getMessage()]);
        }
    }
    session_boot();
    $_SESSION['rl'][$bucket] = ($_SESSION['rl'][$bucket] ?? 0) + 1;
    return $_SESSION['rl'][$bucket] <= $limit;
}

/** Hashed client IP (never store raw IPs). */
function client_ip_hash(): string
{
    return hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), (string) env('APP_KEY', 'local-dev-key'), true);
}

function flash(string $type, string $message): void
{
    session_boot();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type:string,message:string}> */
function flash_take(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE && !isset($_COOKIE[(string) config('security.session_name')])) {
        return [];
    }
    session_boot();
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Redirect to a local path only (prevents open redirects). */
function redirect(string $path): never
{
    if (!str_starts_with($path, '/') || str_starts_with($path, '//') || str_starts_with($path, '/\\') || preg_match('/[\r\n]/', $path)) {
        $path = '/';
    }
    header('Location: ' . $path, true, 303);
    if (PHP_SAPI === 'cli' && getenv('IQS_PAGE_CLIENT') === '1') {
        fwrite(STDERR, "\nIQS_LOCATION:$path\n");   // feature tests (tests/Support/PageClient.php): CLI has no response headers
    }
    exit;
}
