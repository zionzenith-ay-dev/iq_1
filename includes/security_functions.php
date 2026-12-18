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
    $csp = (string) config('security.csp');
    if (turnstile_enabled()) {   // the bot check loads its script and frame from Cloudflare (sign-up and sign-in pages only)
        $csp = str_replace(["script-src 'self'", "connect-src 'self'"], ["script-src 'self' https://challenges.cloudflare.com", "connect-src 'self' https://challenges.cloudflare.com"], $csp)
            . '; frame-src https://challenges.cloudflare.com';
    }
    header('Content-Security-Policy: ' . $csp);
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
        ini_set('session.save_path', redis_session_path($redis));
    }
    session_name((string) config('security.session_name'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => str_starts_with((string) config('app.url'), 'https://'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    try {
        $ok = session_start();
    } catch (Throwable $e) {   // e.g. a locked or unreadable session file (seen on Windows dev machines)
        $ok = false;
        app_log('warning', 'session_start_failed', ['message' => $e->getMessage()]);
    }
    if (!$ok || session_status() !== PHP_SESSION_ACTIVE) {
        session_start_fresh();
    }
}

/**
 * Start a clean session under a new id when the old one cannot be read, so a broken session file never locks the
 * browser out of every page (PL-078: before this, one bad session meant 500s until the dev server was restarted).
 */
function session_start_fresh(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || headers_sent()) {
        return;
    }
    try {
        session_id(bin2hex(random_bytes(16)));
        session_start();
    } catch (Throwable $e) {
        app_log('error', 'session_start_fresh_failed', ['message' => $e->getMessage()]);
    }
}

/**
 * New session id for the same session (sign-in, role switch, 2FA). If the old session file cannot be deleted — PHP
 * then closes the session and warns, which used to end in a 500 or a session that was never saved (and 419s after) —
 * the session is reopened and rotated without deleting the old file.
 */
function session_rotate(): void
{
    session_boot();
    $data = $_SESSION ?? [];
    try {
        if (session_regenerate_id(true)) {
            return;
        }
    } catch (Throwable $e) {
        app_log('warning', 'session_rotate_failed', ['message' => $e->getMessage()]);
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start_fresh();
    } else {
        try {
            session_regenerate_id(false);
        } catch (Throwable) {
            // keep the current id: the session still works
        }
    }
    $_SESSION = $data + ($_SESSION ?? []);
}

/** True when a request comes from a page on this site (its Origin, else its Referer, names this host). */
function request_same_origin(): bool
{
    $from = (string) ($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($from === '' || $host === '') {
        return false;
    }
    $p = parse_url($from);
    $fromHost = ($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '');
    return $fromHost !== '' && strcasecmp($fromHost, $host) === 0;
}

/** The page a same-origin form was sent from (path and query only), or $fallback. */
function request_back_path(string $fallback = '/'): string
{
    $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    if ($ref === '' || !request_same_origin()) {
        return $fallback;
    }
    $p = parse_url($ref);
    $path = ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
    return str_starts_with($path, '/handlers/') ? $fallback : $path;
}

function csrf_token(): string
{
    session_boot();
    if (!headers_sent()) {
        header('Cache-Control: no-store, private');   // a page with a form is never shown again from cache with an old token (PL-078)
    }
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
        if (request_same_origin()) {
            // A form from one of our own pages with an old token (another tab signed in or out, the back button, an
            // expired session). Nothing was changed: send the person back to a fresh copy of the page to try again.
            app_log('info', 'csrf_stale_retry', ['path' => current_path()]);
            flash('error', t('common.errors.419.retry'));
            redirect(request_back_path());
        }
        http_response_code(419);
        require IQS_ROOT . '/public/errors/419.php';
        exit;
    }
}

/** Where rate-limit counters live (config security.rate_limit_store; see config/security.php). */
function rate_limit_store(): string
{
    $want = (string) config('security.rate_limit_store', 'auto');
    if ($want !== 'auto') {
        return $want;
    }
    if ((string) config('redis.url') !== '' && class_exists('Redis')) {
        return 'redis';
    }
    return in_array(config('app.env'), ['production', 'staging'], true) ? 'db' : 'session';
}

/**
 * Fixed-window rate limit: true while $key has been used at most $limit times in this window. Counters live in Redis,
 * else the database on staging and production (shared across sessions and servers), else the session on local machines.
 */
function rate_limit(string $key, int $limit, int $windowSeconds): bool
{
    return rate_hit($key, $windowSeconds) <= $limit;
}

/** Count one use of $key in the current window and return the count so far. */
function rate_hit(string $key, int $windowSeconds, int $add = 1): int
{
    $bucket = $key . ':' . intdiv(time(), $windowSeconds);
    $store = rate_limit_store();
    if ($store === 'redis') {
        try {
            $r = redis_connect();
            $count = $add > 0 ? (int) $r->incrBy("rl:$bucket", $add) : (int) $r->get("rl:$bucket");
            if ($add > 0) {
                $r->expire("rl:$bucket", $windowSeconds);
            }
            return $count;
        } catch (Throwable $e) {
            app_log('warning', 'rate_limit_redis_failed', ['message' => $e->getMessage()]);
            $store = 'db';
        }
    }
    if ($store === 'db') {
        try {
            $b = substr(hash('sha256', $bucket), 0, 40) . ':' . intdiv(time(), $windowSeconds);
            if ($add > 0) {
                db_exec('INSERT INTO sys_rate_limits (bucket, hits, expires_at) VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(3), INTERVAL ? SECOND))
                         ON DUPLICATE KEY UPDATE hits = hits + VALUES(hits)', [$b, $add, $windowSeconds]);
            }
            return (int) (db_one('SELECT hits FROM sys_rate_limits WHERE bucket = ?', [$b])['hits'] ?? 0);
        } catch (Throwable $e) {
            app_log('error', 'rate_limit_db_failed', ['message' => $e->getMessage()]);
        }
    }
    session_boot();
    $_SESSION['rl'][$bucket] = ($_SESSION['rl'][$bucket] ?? 0) + $add;
    return (int) $_SESSION['rl'][$bucket];
}

/* ------------------------------------------------------------------------------------------------------------------
 * Bot protection (docs/security-qa-checklist.md SQ-A15) for sign-up, sign-in, password reset, phone sign-in, contact
 * and newsletter forms: a hidden honeypot field people never fill, a minimum time between showing a form and posting
 * it (bots post at once), and an optional Cloudflare Turnstile challenge when keys are set — always on sign-up, and on
 * the other forms once an address has failed a few times. Children's sign-in pages never use it.
 * ---------------------------------------------------------------------------------------------------------------- */

const BOT_HONEYPOT = 'website';

function turnstile_enabled(): bool
{
    return (string) config('security.bot.turnstile_site_key') !== '' && (string) config('security.bot.turnstile_secret') !== '';
}

/** The challenge is shown on sign-up, and on other forms after repeated failures from this address. */
function bot_challenge_needed(string $form): bool
{
    return turnstile_enabled() && ($form === 'register' || rate_hit('botfail:' . bin2hex(client_ip_hash()), 900, 0) >= (int) config('security.bot.challenge_after', 3));
}

/** Note a failed attempt from this address (wrong password, refused sign-up); the challenge appears after a few. */
function bot_note_failure(): void
{
    rate_hit('botfail:' . bin2hex(client_ip_hash()), 900);
}

/** Hidden fields for a protected form; call while rendering it (records when the form was shown). */
function bot_fields(string $form): string
{
    session_boot();
    $_SESSION['bot_t'][$form] = time();
    $html = '<div class="hp" aria-hidden="true"><label for="hp-' . e($form) . '">' . e(t('common.bot.honeypot')) . '</label>'
        . '<input id="hp-' . e($form) . '" name="' . BOT_HONEYPOT . '" type="text" tabindex="-1" autocomplete="off" value=""></div>';
    if (bot_challenge_needed($form)) {
        $html .= '<div class="cf-turnstile" data-sitekey="' . e((string) config('security.bot.turnstile_site_key')) . '"></div>'
            . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
    }
    return $html;
}

/** True when a posted form looks human: honeypot empty, shown long enough ago, challenge passed when required. */
function bot_check(string $form): bool
{
    session_boot();
    $shown = (int) ($_SESSION['bot_t'][$form] ?? 0);
    $min = (int) config('security.bot.min_seconds', 0);
    $ok = trim((string) ($_POST[BOT_HONEYPOT] ?? '')) === '' && ($min === 0 || ($shown > 0 && time() - $shown >= $min));
    if ($ok && bot_challenge_needed($form)) {
        $ok = turnstile_verify((string) ($_POST['cf-turnstile-response'] ?? ''));
    }
    if (!$ok) {
        bot_note_failure();
        app_log('warning', 'bot_check_failed', ['form' => $form]);
    }
    return $ok;
}

/** Server-side check of a Turnstile token (siteverify). Fails closed. */
function turnstile_verify(string $token): bool
{
    if ($token === '' || strlen($token) > 2048) {
        return false;
    }
    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_POSTFIELDS => http_build_query(['secret' => (string) config('security.bot.turnstile_secret'), 'response' => $token, 'remoteip' => client_ip()])]);
    $body = curl_exec($ch);
    curl_close($ch);
    $d = is_string($body) ? json_decode($body, true) : null;
    return is_array($d) && ($d['success'] ?? false) === true;
}

/** A CSV cell that spreadsheet apps can't run as a formula (=, +, -, @, tab or CR at the start gets a leading quote). */
function csv_safe(mixed $v): mixed
{
    return is_string($v) && $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'" . $v : $v;
}

/** Write one CSV row with every cell made safe. */
function csv_put($fh, array $row): void
{
    fputcsv($fh, array_map('csv_safe', $row), ',', '"', '');
}

/** Hashed client IP (never store raw IPs). */
function client_ip_hash(): string
{
    return hash_hmac('sha256', client_ip(), (string) env('APP_KEY', 'local-dev-key'), true);
}

/**
 * The visitor's address. REMOTE_ADDR, unless it is a trusted proxy (TRUSTED_PROXIES: a load balancer or App Service
 * front end): then the right-most X-Forwarded-For entry that is not itself a trusted proxy. A visitor can prepend
 * anything to X-Forwarded-For, which is why the list is read from the right and only behind a trusted proxy.
 */
function client_ip(): string
{
    return client_ip_from((string) ($_SERVER['REMOTE_ADDR'] ?? ''), (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''),
        array_values(array_filter(array_map('trim', explode(',', (string) config('security.trusted_proxies'))))));
}

/** client_ip() without globals: the connecting address, the X-Forwarded-For header and the trusted ranges. */
function client_ip_from(string $remote, string $forwardedFor, array $trusted): string
{
    if ($trusted === [] || !ip_in_ranges($remote, $trusted)) {
        return $remote;
    }
    $hops = array_reverse(array_map('trim', explode(',', $forwardedFor)));
    foreach ($hops as $hop) {
        if (filter_var($hop, FILTER_VALIDATE_IP) === false) {
            break;
        }
        if (!ip_in_ranges($hop, $trusted)) {
            return $hop;
        }
    }
    return $remote;
}

/** True when $ip is one of $ranges (addresses or CIDR ranges, IPv4 or IPv6). */
function ip_in_ranges(string $ip, array $ranges): bool
{
    $bin = @inet_pton($ip);
    if ($bin === false) {
        return false;
    }
    foreach ($ranges as $range) {
        [$net, $bits] = array_pad(explode('/', (string) $range, 2), 2, null);
        $netBin = @inet_pton((string) $net);
        if ($netBin === false || strlen($netBin) !== strlen($bin)) {
            continue;
        }
        $bits = $bits === null ? strlen($bin) * 8 : max(0, min((int) $bits, strlen($bin) * 8));
        $bytes = intdiv($bits, 8);
        $rest = $bits % 8;
        if (substr($bin, 0, $bytes) !== substr($netBin, 0, $bytes)) {
            continue;
        }
        if ($rest === 0 || ((ord($bin[$bytes]) ^ ord($netBin[$bytes])) & (0xFF << (8 - $rest)) & 0xFF) === 0) {
            return true;
        }
    }
    return false;
}

/**
 * Connect to Redis from REDIS_URL: tcp://host:6379, or rediss:// / tls:// for TLS (Azure Managed Redis, AWS
 * ElastiCache with in-transit encryption), with an optional password (rediss://:password@host:6380 or
 * rediss://user:password@host:6380).
 */
function redis_connect(float $timeout = 1.0): Redis
{
    $p = parse_url((string) config('redis.url')) ?: [];
    $tls = in_array(strtolower((string) ($p['scheme'] ?? 'tcp')), ['rediss', 'tls'], true);
    $r = new Redis();
    $r->connect(($tls ? 'tls://' : '') . ($p['host'] ?? '127.0.0.1'), (int) ($p['port'] ?? 6379), $timeout);
    if (isset($p['pass']) && $p['pass'] !== '') {
        $r->auth(isset($p['user']) && $p['user'] !== '' ? [rawurldecode($p['user']), rawurldecode($p['pass'])] : rawurldecode($p['pass']));
    }
    return $r;
}

/** REDIS_URL as a phpredis session.save_path (tls:// for TLS, ?auth= for the password). */
function redis_session_path(string $url): string
{
    $p = parse_url($url) ?: [];
    $tls = in_array(strtolower((string) ($p['scheme'] ?? 'tcp')), ['rediss', 'tls'], true);
    $path = ($tls ? 'tls://' : 'tcp://') . ($p['host'] ?? '127.0.0.1') . ':' . ($p['port'] ?? 6379);
    if (isset($p['pass']) && $p['pass'] !== '') {
        $auth = isset($p['user']) && $p['user'] !== ''
            ? 'auth[]=' . rawurlencode(rawurldecode($p['user'])) . '&auth[]=' . rawurlencode(rawurldecode($p['pass']))
            : 'auth=' . rawurlencode(rawurldecode($p['pass']));
        $path .= '?' . $auth;
    }
    return $path;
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
