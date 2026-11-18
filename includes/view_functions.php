<?php
/**
 * IQSkool — rendering helpers. Templates live in templates/ and receive variables via view().
 * Spec: docs/build-guide.md §4
 */
declare(strict_types=1);

/** Render templates/<name>.php with the given variables. */
function view(string $name, array $data = []): void
{
    $file = IQS_ROOT . '/templates/' . $name . '.php';
    if (!is_file($file)) {
        throw new RuntimeException("Template not found: $name");
    }
    extract($data, EXTR_SKIP);
    require $file;
}

/** Return a rendered template as a string. */
function render(string $name, array $data = []): string
{
    ob_start();
    view($name, $data);
    return (string) ob_get_clean();
}

/** Absolute URL for a path (canonical links, sitemap). */
function url(string $path = '/'): string
{
    return config('app.url') . '/' . ltrim($path, '/');
}

/** Asset URL with a cache-busting version from the file's modification time. */
function asset(string $path): string
{
    $file = IQS_ROOT . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? (string) filemtime($file) : '1';
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

/** The current request path without query string, e.g. "/pricing". */
function current_path(): string
{
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    return rtrim($path, '/') ?: '/';
}

/** Render a full public page: header, the body callback, footer. */
function public_page(array $page, callable $body): void
{
    view('header', ['page' => $page]);
    $body();
    view('footer', ['page' => $page]);
}
