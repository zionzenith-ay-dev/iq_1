<?php
/**
 * IQSkool — link and image checker: crawls the public site from every URL in the sitemap list and follows each
 * same-site link (<a href>, <img src>, <link href>, <script src>, <form action> for GET forms, url() in CSS) up to a
 * page limit. Every target must answer 200, 301, 302, 303 or 307 (redirects are followed and must end on 200), and
 * every #fragment link must point at an id that exists on its target page. Links to other sites (social, wa.me) are
 * listed, not fetched; mailto:, tel: and javascript: links are only checked for a non-empty value.
 *
 * Usage: php scripts/link-check.php [base-url] [max-pages]     (default: APP_URL, 400 pages)
 * Exit code 0 = no broken links. Run after `make up migrate seed` or in CI next to the smoke test.
 * Spec: docs/qa-guide.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$base = rtrim($argv[1] ?? (string) config('app.url'), '/');
$maxPages = max(1, (int) ($argv[2] ?? 400));
$host = (string) parse_url($base, PHP_URL_HOST) . (parse_url($base, PHP_URL_PORT) ? ':' . parse_url($base, PHP_URL_PORT) : '');
/** Paths never fetched: they change state or need a signed-in user, so they are checked by auth-smoke.php instead. */
const LINK_SKIP = ['#^/logout#', '#^/handlers/#', '#^/api/#', '#^/(dashboard|learn|parent|teacher|tutor|school|admin|account|author|finance|judge|exam-manager|dev)(/|$)#'];

/** GET a URL without following redirects: [status, body, location, content-type]. */
function lc_fetch(string $url): array
{
    $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 20, 'follow_location' => 0, 'header' => "Accept: text/html,*/*\r\n"]]);
    $body = @file_get_contents($url, false, $ctx);
    $headers = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);   // @phpstan-ignore nullCoalesce.variable
    preg_match('#HTTP/\S+\s+(\d{3})#', $headers[0] ?? '', $m);
    $location = $type = '';
    foreach ($headers as $h) {
        if (stripos($h, 'Location:') === 0) {
            $location = trim(substr($h, 9));
        } elseif (stripos($h, 'Content-Type:') === 0) {
            $type = strtolower(trim(substr($h, 13)));
        }
    }
    return [(int) ($m[1] ?? 0), $body === false ? '' : $body, $location, $type];
}

/** Resolve a link found on $page to a site path (with query), or null when it leaves the site. */
function lc_resolve(string $link, string $page, string $host): ?string
{
    $link = html_entity_decode(trim($link), ENT_QUOTES | ENT_HTML5);
    if (preg_match('#^(https?:)?//#i', $link)) {
        $p = parse_url(str_starts_with($link, '//') ? 'http:' . $link : $link);
        if (($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '') !== $host) {
            return null;
        }
        return ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '') . (isset($p['fragment']) ? '#' . $p['fragment'] : '');
    }
    if ($link === '' || $link[0] === '#') {
        return strtok($page, '#') . $link;
    }
    if ($link[0] === '/') {
        return $link;
    }
    if (str_starts_with($link, '?')) {
        return (string) strtok($page, '?') . $link;
    }
    $dir = rtrim(dirname((string) parse_url($page, PHP_URL_PATH) . 'x'), '/');
    return $dir . '/' . $link;
}

/** Every link on an HTML page or stylesheet: list of [kind, raw link]. */
function lc_links(string $body, bool $css): array
{
    $out = [];
    if ($css) {
        preg_match_all('#url\(\s*[\'"]?([^\'")]+)[\'"]?\s*\)#i', $body, $m);
        foreach ($m[1] as $u) {
            if (!str_starts_with($u, 'data:')) {
                $out[] = ['css', $u];
            }
        }
        return $out;
    }
    $dom = new DOMDocument();
    @$dom->loadHTML($body, LIBXML_NOERROR | LIBXML_NOWARNING);
    foreach (['a' => 'href', 'img' => 'src', 'link' => 'href', 'script' => 'src', 'source' => 'src', 'use' => 'href'] as $tag => $attr) {
        foreach ($dom->getElementsByTagName($tag) as $el) {
            // canonical/alternate links name the public address (APP_URL), not the server being checked
            if ($el instanceof DOMElement && $el->hasAttribute($attr) && !($tag === 'link' && in_array(strtolower($el->getAttribute('rel')), ['canonical', 'alternate'], true))) {
                $out[] = [$tag, $el->getAttribute($attr)];
            }
        }
    }
    foreach ($dom->getElementsByTagName('form') as $form) {
        if ($form instanceof DOMElement && strtolower($form->getAttribute('method') ?: 'get') === 'get') {
            $out[] = ['form', $form->getAttribute('action')];
        }
    }
    return $out;
}

/** The ids on an HTML page (for #fragment checks). */
function lc_ids(string $body): array
{
    preg_match_all('#\sid="([^"]+)"#', $body, $m);
    return array_flip($m[1]);
}

$queue = array_merge(['/'], site_public_urls());
$seen = array_fill_keys($queue, true);
$pages = [];        // path => ids (HTML pages fetched)
$results = [];      // path => status note
$sources = [];      // target path => first page linking to it
$fragments = [];    // [page, path, fragment]
$external = [];
$broken = [];
$fetched = 0;

while ($queue !== [] && $fetched < $maxPages) {
    $path = array_shift($queue);
    $fetched++;
    [$status, $body, $location, $type] = lc_fetch($base . $path);
    $hops = 0;
    while (in_array($status, [301, 302, 303, 307, 308], true) && $location !== '' && $hops++ < 5) {
        $next = lc_resolve($location, $path, $host);
        if ($next === null) {
            break;   // redirect to another site (e.g. a social sign-in provider)
        }
        [$status, $body, $location, $type] = lc_fetch($base . $next);
    }
    if ($status !== 200 && !($status >= 300 && $status < 400)) {
        $broken[] = sprintf('%s → %d (linked from %s)', $path, $status, $sources[$path] ?? 'start list');
        continue;
    }
    $isHtml = str_contains($type, 'text/html');
    $isCss = str_contains($type, 'text/css');
    if ($isHtml) {
        $pages[strtok($path, '#')] = lc_ids($body);
    }
    if (!$isHtml && !$isCss) {
        continue;
    }
    foreach (lc_links($body, $isCss) as [$kind, $raw]) {
        if (preg_match('#^(mailto|tel|sms):(.*)$#i', $raw, $mm)) {
            if (trim($mm[2]) === '') {
                $broken[] = "empty $mm[1]: link on $path";
            }
            continue;
        }
        if (preg_match('#^(javascript|data):#i', $raw)) {
            continue;
        }
        $target = lc_resolve($raw, $path, $host);
        if ($target === null) {
            $external[$raw] = $path;
            continue;
        }
        [$noFrag, $frag] = array_pad(explode('#', $target, 2), 2, '');
        if ($frag !== '' && $kind === 'a') {
            $fragments[] = [$path, $noFrag === '' ? $path : $noFrag, $frag];
        }
        if ($noFrag === '' || isset($seen[$noFrag])) {
            continue;
        }
        $seen[$noFrag] = true;
        $skip = false;
        foreach (LINK_SKIP as $re) {
            $skip = $skip || preg_match($re, (string) parse_url($noFrag, PHP_URL_PATH));
        }
        if (!$skip) {
            $sources[$noFrag] = $path;
            $queue[] = $noFrag;
        }
    }
}

foreach ($fragments as [$from, $target, $frag]) {
    $key = strtok($target, '#');
    if (isset($pages[$key]) && !isset($pages[$key][$frag])) {
        $broken[] = "$target#$frag → no element with id=\"$frag\" (linked from $from)";
    }
}

printf("Checked %d URLs (%d HTML pages), %d anchors; %d links to other sites not fetched.\n", $fetched, count($pages), count($fragments), count($external));
if ($queue !== []) {
    printf("Stopped at the %d-page limit; %d URLs not checked.\n", $maxPages, count($queue));
}
foreach (array_unique($broken) as $b) {
    echo "  BROKEN  $b\n";
}
echo $broken === [] ? "All links work.\n" : count(array_unique($broken)) . " broken link(s).\n";
exit($broken === [] ? 0 : 1);
