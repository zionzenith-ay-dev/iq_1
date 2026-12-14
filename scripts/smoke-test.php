<?php
/**
 * IQSkool — smoke test: requests every public URL and checks status, <title>, security headers and asset links.
 *
 * Usage: php scripts/smoke-test.php [base-url]     (default: APP_URL, e.g. http://localhost:8080)
 * Exit code 0 = all passed. Run after `make up migrate seed` or in CI against the preview stack.
 * Spec: docs/local-setup.md §5 · docs/qa-guide.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$base = rtrim($argv[1] ?? (string) config('app.url'), '/');
$urls = site_public_urls();
$urls[] = '/sitemap.xml';
$urls[] = '/robots.txt';
array_push($urls, '/login', '/register', '/forgot-password', '/verify-email');   // sign-in pages (noindex, not in the sitemap)
$fail = 0;

function fetch(string $url): array
{
    $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 15, 'follow_location' => 0]]);
    $body = @file_get_contents($url, false, $ctx);
    $headers = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);   // @phpstan-ignore nullCoalesce.variable
    preg_match('#HTTP/\S+\s+(\d{3})#', $headers[0] ?? '', $m);
    return [(int) ($m[1] ?? 0), $body === false ? '' : $body, $headers];
}

foreach ($urls as $path) {
    [$status, $body, $headers] = fetch($base . $path);
    $problems = [];
    if ($status !== 200) {
        $problems[] = "status $status";
    }
    if (str_contains($body, '<?php')) {
        $problems[] = 'PHP SOURCE EXPOSED (web server config)';
    }
    $isHtml = !str_ends_with($path, '.xml') && !str_ends_with($path, '.txt');
    if ($isHtml) {
        if (!preg_match('#<title>[^<]{5,}</title>#', $body)) {
            $problems[] = 'missing <title>';
        }
        if (!preg_grep('/^Content-Security-Policy:/i', $headers)) {
            $problems[] = 'missing CSP header';
        }
        if (str_contains($body, 'uncaught') || str_contains($body, 'Fatal error') || str_contains($body, 'Warning:')) {
            $problems[] = 'PHP error in page';
        }
        if (preg_match('/\b(marketing|common|legal|help|auth|dashboard)\.[a-z_]+\.[a-z_]/', strip_tags($body), $tm)) {
            $problems[] = 'untranslated key ' . $tm[0];
        }
    }
    printf("%-60s %s\n", $path, $problems === [] ? 'OK' : 'FAIL: ' . implode(', ', $problems));
    $fail += $problems === [] ? 0 : 1;
}

// A missing page must return the branded 404.
[$status] = fetch($base . '/this-page-does-not-exist');
printf("%-60s %s\n", '/this-page-does-not-exist (expect 404)', $status === 404 ? 'OK' : "FAIL: status $status");
$fail += $status === 404 ? 0 : 1;

// The web server must never serve partials or hidden files (Nginx, .htaccess, dev router). Apache answers .ht* with 403.
foreach (['/.env', '/.htaccess', '/studymate/_level.php', '/legal/_legal', '/errors/_error.php'] as $path) {
    [$status, $body] = fetch($base . $path);
    $ok = in_array($status, [403, 404], true) && !str_contains($body, '<?php') && !str_contains($body, 'APP_KEY');
    printf("%-60s %s\n", "$path (expect 403/404)", $ok ? 'OK' : "FAIL: status $status");
    $fail += $ok ? 0 : 1;
}

// Every dashboard page must send visitors to /login (never 200, 500 or source code).
$dashboards = json_decode((string) file_get_contents(IQS_ROOT . '/config/dashboards.json'), true);
$dashFail = 0;
$dashCount = 0;
foreach (array_merge(array_values($dashboards['roles']), [$dashboards['account']]) as $def) {
    foreach ($def['groups'] as $g) {
        foreach ($g['items'] as $item) {
            $dashCount++;
            [$status, , $headers] = fetch($base . $item['path']);
            if ($status !== 303 || !preg_grep('#^Location: /login#i', $headers)) {
                printf("%-60s %s\n", $item['path'] . ' (signed out)', "FAIL: status $status");
                $dashFail++;
            }
        }
    }
}
printf("%-60s %s\n", "$dashCount dashboard pages redirect visitors to /login", $dashFail === 0 ? 'OK' : "FAIL ($dashFail)");
$fail += $dashFail;

// Returning visitors: pages must also work when a session cookie is present (sessions start before output).
[, , $contactHeaders] = fetch($base . '/contact');
$cookie = '';
foreach ($contactHeaders as $h) {
    if (preg_match('/^Set-Cookie:\s*([^;]+)/i', $h, $cm)) {
        $cookie = $cm[1];
    }
}
foreach (['/', '/pricing', '/cart', '/ednet', '/contact', '/resource-hub'] as $path) {
    $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 15, 'header' => "Cookie: $cookie\r\n"]]);
    $body = (string) @file_get_contents($base . $path, false, $ctx);
    preg_match('#HTTP/\S+\s+(\d{3})#', $http_response_header[0] ?? '', $sm);
    $ok = $cookie !== '' && (int) ($sm[1] ?? 0) === 200 && !str_contains($body, 'Something went wrong');
    printf("%-60s %s\n", "$path (with session cookie)", $ok ? 'OK' : 'FAIL');
    $fail += $ok ? 0 : 1;
}

// Assets referenced by the home page must load.
[, $home] = fetch($base . '/');
preg_match_all('#(?:href|src)="(/assets/[^"?]+)#', $home, $assets);
foreach (array_unique($assets[1]) as $asset) {
    [$status] = fetch($base . $asset);
    printf("%-60s %s\n", $asset, $status === 200 ? 'OK' : "FAIL: status $status");
    $fail += $status === 200 ? 0 : 1;
}

echo $fail === 0 ? "\nAll checks passed (" . count($urls) . " URLs).\n" : "\n$fail check(s) failed.\n";
exit($fail === 0 ? 0 : 1);
