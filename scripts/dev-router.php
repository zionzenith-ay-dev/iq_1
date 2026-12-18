<?php
/**
 * IQSkool — router for PHP's built-in server (local development without Docker). Mirrors the Nginx rules:
 * static files as-is; /path → public/path.php or public/path/index.php; /sitemap.xml → sitemap.xml.php;
 * files and folders starting with "_" or "." are never served.
 *
 * Usage: php -S localhost:8080 -t public scripts/dev-router.php
 */
declare(strict_types=1);

$public = dirname(__DIR__) . '/public';
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if (preg_match('#/[._]#', $path)) {
    http_response_code(404);
    require $public . '/errors/404.php';
    return true;
}
if ($path !== '/' && is_file($public . $path) && !str_ends_with($path, '.php')) {
    return false;   // static asset: let the built-in server send it
}
$path = rtrim($path, '/');
$candidates = $path === '' ? ['/index.php'] : [$path . '/index.php', $path . '.php'];   // a folder's index.php wins over a stale path.php
if ($path === '/sitemap.xml') {
    $candidates = ['/sitemap.xml.php'];
}
foreach ($candidates as $candidate) {
    if (is_file($public . $candidate)) {
        $_SERVER['SCRIPT_NAME'] = $candidate;
        require $public . $candidate;
        return true;
    }
}
http_response_code(404);
require $public . '/errors/404.php';
return true;
