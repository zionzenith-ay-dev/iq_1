<?php
/**
 * IQSkool — rendering helpers. Templates live in templates/ and receive variables via view().
 * Spec: docs/build-guide.md §4
 */
declare(strict_types=1);

/** Render templates/<name>.php with the given variables. */
function view(string $__template, array $__data = []): void
{
    $__file = IQS_ROOT . '/templates/' . $__template . '.php';
    if (!is_file($__file)) {
        throw new RuntimeException("Template not found: $__template");
    }
    unset($__data['__file'], $__data['__template'], $__data['__data']);
    extract($__data);   // template variables; the function's own locals use a __ prefix so nothing is skipped
    unset($__data);
    require $__file;
}

/** Return a rendered template as a string. */
function render(string $template, array $data = []): string
{
    ob_start();
    view($template, $data);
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

/** Errors and old input saved by a handler for a form (read once). @return array{0:array,1:array} */
function form_state(string $form): array
{
    if (session_status() !== PHP_SESSION_ACTIVE && !isset($_COOKIE[(string) config('security.session_name')])) {
        return [[], []];
    }
    session_boot();
    $state = $_SESSION['forms'][$form] ?? ['errors' => [], 'old' => []];
    unset($_SESSION['forms'][$form]);
    return [$state['errors'], $state['old']];
}

/** Save errors and old input for a form, then redirect back to it. */
function form_fail(string $form, array $errors, array $old, string $redirect): never
{
    session_boot();
    unset($old['_csrf'], $old['website']);
    foreach (array_keys($old) as $k) {
        if (preg_match('/password|code|token|secret/i', (string) $k)) {
            unset($old[$k]);   // never keep secrets in the session for re-display
        }
    }
    $_SESSION['forms'][$form] = ['errors' => $errors, 'old' => $old];
    flash('error', t('common.validation.form_errors'));
    redirect($redirect);
}

/** Inline reference to a line icon in public/assets/img/icons.svg (decorative: hidden from screen readers). */
function icon(string $name, string $class = ''): string
{
    $name = preg_replace('/[^a-z0-9-]/', '', $name) ?? '';
    return '<svg class="icon' . ($class !== '' ? ' ' . e($class) : '') . '" aria-hidden="true" focusable="false"><use href="'
        . e(asset('img/icons.svg')) . '#i-' . $name . '"></use></svg>';
}

/** Sign-in style page: public header/footer around a centred card with a side panel. */
function auth_page(array $page, callable $body): void
{
    public_page($page + ['noindex' => true], function () use ($page, $body): void {
        view('auth-layout', ['body' => $body, 'aside' => $page['aside'] ?? 'default']);
    });
}
