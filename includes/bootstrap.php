<?php
/**
 * IQSkool — bootstrap: loads .env and config, sets error handling, security headers and helpers.
 * Every page, handler, endpoint and script starts with: require <path>/includes/bootstrap.php
 * Spec: docs/build-guide.md §1 · docs/ARCHITECTURE.md §7.2
 */
declare(strict_types=1);

if (defined('IQS_ROOT')) {
    return;
}
define('IQS_ROOT', dirname(__DIR__));
define('IQS_START', microtime(true));

/** Read an environment variable (from the process or .env). */
function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? getenv($key);
    return ($value === false || $value === null || $value === '') ? $default : (string) $value;
}

/** Load KEY=VALUE pairs from .env without overriding real environment variables. */
function load_env(string $file): void
{
    if (!is_readable($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim($v, "\"'");
        if (getenv($k) === false) {
            $_ENV[$k] = $v;
            putenv("$k=$v");
        }
    }
}

/** Read config with dot notation: config('app.name'). */
/** Absolute path of a local storage area from config/storage.php (logs, mail, sms, cache, packs). */
function storage_path(string $area): string
{
    return IQS_ROOT . '/' . trim((string) config('storage.local.' . $area, 'storage/' . $area), '/');
}

function config(string $key, mixed $default = null): mixed
{
    static $cache = [];
    [$file, $path] = array_pad(explode('.', $key, 2), 2, null);
    if (!array_key_exists($file, $cache)) {
        $f = IQS_ROOT . "/config/$file.php";
        $cache[$file] = is_file($f) ? (require $f) : [];
    }
    $value = $cache[$file];
    foreach ($path === null ? [] : explode('.', $path) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Unique ID for this request, written to every log line and shown on error pages. */
function request_id(): string
{
    static $id = null;
    return $id ??= ($_SERVER['HTTP_X_REQUEST_ID'] ?? bin2hex(random_bytes(8)));
}

/** Structured JSON log line (no secrets or personal data). */
function app_log(string $level, string $message, array $context = []): void
{
    $line = json_encode(['ts' => gmdate('c'), 'level' => $level, 'msg' => $message, 'request_id' => request_id()] + $context,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $dir = storage_path('logs');
    if (is_dir($dir) && is_writable($dir)) {
        @file_put_contents("$dir/app-" . gmdate('Y-m-d') . '.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
    if (PHP_SAPI === 'cli' || $level === 'error') {
        error_log($line);
    }
}

load_env(IQS_ROOT . '/.env');
date_default_timezone_set('UTC');
ini_set('display_errors', config('app.debug') ? '1' : '0');
error_reporting(E_ALL);

foreach (['db', 'security', 'i18n', 'view', 'features', 'validate', 'audit', 'events', 'catalog', 'site',
          'curriculum', 'studymate', 'techkids', 'examprep', 'resourcehub', 'mail', 'auth', 'oauth', 'dashboard', 'profile', 'mindgames', 'olympiad', 'progress', 'ednet_appraisal', 'ednet_cpd', 'ednet_credentials', 'billing', 'payments/paystack', 'payments/flutterwave', 'payments/stripe', 'payments/kuda', 'marketplace', 'tutoring', 'authz', 'notify', 'classroom', 'org', 'gamification', 'games/chess', 'games/qmaths', 'games/qcode', 'games/wordtile', 'games/wordgrid', 'games/sqrabble', 'games/wordduel', 'games/qlang', 'ednet_resources', 'account', 'admin', 'safeguarding', 'support', 'consent', 'api', 'content', 'ai', 'parent', 'sync', 'school', 'ednet_workspace', 'ednet_connect', 'affiliate', 'partner', 'etutor', 'etutor_pay', 'escrow', 'kyc', 'mentoring', 'ops', 'qfit', 'tutor_booking', 'cart', 'group_plan', 'layout', 'studybox', 'announcement', 'testimonial', 'console', 'invite'] as $lib) {
    require_once IQS_ROOT . "/includes/{$lib}_functions.php";
}

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    app_log('error', 'uncaught_exception', ['type' => $e::class, 'message' => $e->getMessage(),
        'file' => str_replace(IQS_ROOT, '', $e->getFile()), 'line' => $e->getLine()]);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e . PHP_EOL);
        exit(1);
    }
    // Drop the half-built page so the error page is never drawn inside it (PL-078: that looked like broken styling)
    if (PHP_SAPI !== 'cli') {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
    if (!headers_sent()) {
        http_response_code(500);
        header_remove('Location');
    }
    $GLOBALS['iqs_error_detail'] = config('app.debug') && config('app.env') !== 'production'
        ? $e::class . ': ' . $e->getMessage() . ' — ' . str_replace(IQS_ROOT, '', $e->getFile()) . ':' . $e->getLine() : null;
    $error = IQS_ROOT . '/public/errors/500.php';
    if (is_file($error)) {
        require $error;
    } else {
        echo 'Something went wrong. Reference: ' . htmlspecialchars(request_id());
    }
});

if (PHP_SAPI !== 'cli') {
    ob_start();   // whole page buffered: an error half-way replaces it with a clean error page (see the exception handler)
    send_security_headers();
    if (isset($_COOKIE[(string) config('security.session_name')])) {
        session_boot();   // resume an existing session before any output (flash messages, CSRF, sign-in)
    }
}
