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
    try {
        view($template, $data);
    } catch (Throwable $e) {
        ob_end_clean();
        throw $e;
    }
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

/**
 * Accessible single-series charts as inline SVG (no JavaScript; colours come from classes in components.css so dark
 * mode works). Each mark has a <title> tooltip; callers also render a table view of the same numbers.
 */

/** Vertical bars. $points: list of [label, value]. */
function svg_bar_chart(array $points, string $title, string $unit = ''): string
{
    $w = 640;
    $h = 200;
    $padL = 36;
    $padB = 24;
    $padT = 10;
    $max = max(1, ...array_map(fn ($p) => (float) $p[1], $points ?: [[0, 1]]));
    $n = max(1, count($points));
    $slot = ($w - $padL) / $n;
    $barW = max(4, min(28, $slot - 4));
    $out = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . e($title) . '">';
    foreach ([0, 0.5, 1] as $f) {
        $y = $padT + ($h - $padT - $padB) * (1 - $f);
        $out .= '<line class="chart__grid" x1="' . $padL . '" x2="' . $w . '" y1="' . $y . '" y2="' . $y . '"/>'
              . '<text class="chart__axis" x="' . ($padL - 6) . '" y="' . ($y + 4) . '" text-anchor="end">' . e(round($max * $f)) . '</text>';
    }
    foreach ($points as $i => [$label, $value]) {
        $bh = ($h - $padT - $padB) * ((float) $value / $max);
        $x = $padL + $i * $slot + ($slot - $barW) / 2;
        $y = $h - $padB - $bh;
        $r = min(4, $bh / 2, $barW / 2);
        // Rounded top, square base anchored to the baseline.
        $out .= '<path class="chart__bar" d="M' . round($x, 1) . ',' . ($h - $padB) . 'V' . round($y + $r, 1) . 'Q' . round($x, 1) . ',' . round($y, 1) . ' ' . round($x + $r, 1) . ',' . round($y, 1)
              . 'H' . round($x + $barW - $r, 1) . 'Q' . round($x + $barW, 1) . ',' . round($y, 1) . ' ' . round($x + $barW, 1) . ',' . round($y + $r, 1) . 'V' . ($h - $padB) . 'Z">'
              . '<title>' . e($label . ': ' . $value . $unit) . '</title></path>';
        if ($n <= 12 || $i % (int) ceil($n / 10) === 0) {
            $out .= '<text class="chart__axis" x="' . round($x + $barW / 2, 1) . '" y="' . ($h - 6) . '" text-anchor="middle">' . e($label) . '</text>';
        }
    }
    return $out . '</svg>';
}

/** Horizontal percentage bars (0–100), e.g. accuracy by subject: HTML rows so labels stay readable on phones.
 * Each bar is a tiny SVG (CSP forbids inline style widths). $rows: list of [label, percent]. */
function svg_hbar_chart(array $rows, string $title): string
{
    $out = '<div class="hbars" role="img" aria-label="' . e($title) . '">';
    foreach ($rows as [$label, $pct]) {
        $pct = max(0, min(100, (float) $pct));
        $out .= '<div class="hbars__row"><span class="hbars__label">' . e($label) . '</span>'
              . '<svg class="hbars__bar" viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true"><rect class="chart__track" width="100" height="10" rx="2"/>'
              . '<rect class="chart__bar" width="' . round($pct, 1) . '" height="10" rx="2"><title>' . e("$label: " . round($pct) . '%') . '</title></rect></svg>'
              . '<span class="hbars__value">' . e(round($pct)) . '%</span></div>';
    }
    return $out . '</div>';
}

/** Line over time, e.g. a rating. $points: list of [label, value]. */
function svg_line_chart(array $points, string $title): string
{
    $w = 640;
    $h = 180;
    $padL = 44;
    $padB = 22;
    $padT = 12;
    if (count($points) < 2) {
        return '';
    }
    $vals = array_map(fn ($p) => (float) $p[1], $points);
    $min = floor(min($vals) / 10) * 10 - 10;
    $max = ceil(max($vals) / 10) * 10 + 10;
    $n = count($points);
    $xy = [];
    foreach ($points as $i => [$label, $v]) {
        $xy[] = [$padL + ($w - $padL - 8) * $i / ($n - 1), $padT + ($h - $padT - $padB) * (1 - ((float) $v - $min) / max(1, $max - $min))];
    }
    $out = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . e($title) . '">';
    foreach ([$min, ($min + $max) / 2, $max] as $gv) {
        $y = $padT + ($h - $padT - $padB) * (1 - ($gv - $min) / max(1, $max - $min));
        $out .= '<line class="chart__grid" x1="' . $padL . '" x2="' . $w . '" y1="' . round($y, 1) . '" y2="' . round($y, 1) . '"/>'
              . '<text class="chart__axis" x="' . ($padL - 6) . '" y="' . round($y + 4, 1) . '" text-anchor="end">' . e(round($gv)) . '</text>';
    }
    $out .= '<polyline class="chart__line" points="' . implode(' ', array_map(fn ($p) => round($p[0], 1) . ',' . round($p[1], 1), $xy)) . '"/>';
    foreach ($xy as $i => [$x, $y]) {
        $out .= '<circle class="chart__dot" cx="' . round($x, 1) . '" cy="' . round($y, 1) . '" r="4"><title>' . e($points[$i][0] . ': ' . round((float) $points[$i][1])) . '</title></circle>';
    }
    $out .= '<text class="chart__axis" x="' . $padL . '" y="' . ($h - 4) . '">' . e($points[0][0]) . '</text>'
          . '<text class="chart__axis" x="' . $w . '" y="' . ($h - 4) . '" text-anchor="end">' . e($points[$n - 1][0]) . '</text>';
    return $out . '</svg>';
}

/** A slim progress bar (SVG, so it works under the strict CSP with no inline styles). */
function svg_progress(float $pct, string $label): string
{
    $pct = max(0, min(100, $pct));
    return '<svg class="progress" viewBox="0 0 100 6" preserveAspectRatio="none" role="img" aria-label="' . e($label) . '">'
         . '<rect class="chart__track" width="100" height="6" rx="3"/><rect class="chart__bar" width="' . round($pct, 1) . '" height="6" rx="3"/></svg>';
}

/** The visitor's chosen colour theme ('light' | 'dark') from the iq_theme cookie, or null when none is saved (light is the default). */
function theme_pref(): ?string
{
    $t = $_COOKIE['iq_theme'] ?? null;
    return in_array($t, ['light', 'dark'], true) ? $t : null;
}

/** data-theme attribute for <html>: light by default, dark only when chosen, applied before any CSS paints (no flash, no inline script). */
function theme_attr(): string
{
    return ' data-theme="' . (theme_pref() ?? 'light') . '"';
}

/** Age-band theme class for a page body: learners get band-<band> from their profile (docs/brand-and-design-system.md §5). */
function band_class(string $role): string
{
    if ($role !== 'learner') {
        return '';
    }
    $band = (string) (current_learner_profile()['band'] ?? '');
    return in_array($band, ['little', 'junior', 'teen', 'senior'], true) ? 'band-' . $band : '';
}

/**
 * A page photo (config/page_photos.php) for partials/photo.php: the self-hosted copy once fetched, else Unsplash;
 * the illustration (public/assets/img/pages/<key>.svg) if it cannot load.
 * @return array{src: string, fallback: string, alt: string, width: int, height: int, lazy: bool, class?: string}
 */
function page_photo(string $key, string $alt, bool $lazy = true, string $class = ''): array
{
    $local = "/assets/img/pages/$key.jpg";
    $size = is_file(IQS_ROOT . '/public' . $local) ? getimagesize(IQS_ROOT . '/public' . $local) : false;
    $src = $size !== false ? $local : (string) config("page_photos.$key", '');
    $fallback = "/assets/img/pages/$key.svg";
    $photo = ['src' => $src !== '' ? $src : $fallback, 'fallback' => $fallback, 'alt' => $alt, 'width' => $size[0] ?? 900, 'height' => $size[1] ?? 650, 'lazy' => $lazy];
    return $class !== '' ? $photo + ['class' => $class] : $photo;
}

/**
 * Developer dashboard page (/dev, /dev/login, /dev/guides, /dev/environment): the dev-layout sidebar shell.
 * $page: title, current (path for the active sidebar link). The body is a callable. Always noindex and no-store.
 */
function dev_page(array $page, callable $body): void
{
    header('X-Robots-Tag: noindex, nofollow');
    view('dev-layout', ['page' => $page, 'body' => $body]);
}

/** Developer user guides shown in the dev dashboard: slug => [file under docs/, title, group]. */
function dev_guides(): array
{
    $out = [];
    foreach (t_list('dev.guides') as $g) {
        $out[basename($g[0], '.md')] = ['file' => $g[0], 'title' => $g[1], 'group' => $g[2]];
    }
    return $out;
}

/**
 * Small, safe Markdown → HTML for the repository's own guides: headings (with ids), paragraphs, lists, fenced code,
 * tables, block quotes, rules, and inline code, bold, italics and links. All text is escaped first; links to other
 * guides open inside the dev dashboard, other .md links become plain text, and only http(s), / and # links are kept.
 */
function md_html(string $md): string
{
    $guides = dev_guides();
    $inline = static function (string $s) use ($guides): string {
        $codes = [];
        $s = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
            $codes[] = '<code>' . e($m[1]) . '</code>';
            return "\x01" . (count($codes) - 1) . "\x01";
        }, $s) ?? $s;
        $s = e($s);
        $s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) use ($guides) {
            $href = html_entity_decode($m[2], ENT_QUOTES);
            if (preg_match('#^(?:\./|docs/)?([a-z0-9-]+)\.md(\#[\w-]+)?$#', $href, $g)) {
                return isset($guides[$g[1]]) ? '<a href="/dev/guides?doc=' . e($g[1]) . e($g[2] ?? '') . '">' . $m[1] . '</a>' : $m[1];
            }
            return preg_match('#^(https?://|/|\#)#', $href) ? '<a href="' . e($href) . '"' . (str_starts_with($href, 'http') ? ' rel="noopener noreferrer"' : '') . '>' . $m[1] . '</a>' : $m[1];
        }, $s) ?? $s;
        $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s) ?? $s;
        $s = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/', '<em>$1</em>', $s) ?? $s;
        return preg_replace_callback("/\x01(\\d+)\x01/", fn ($m) => $codes[(int) $m[1]], $s) ?? $s;
    };
    $lines = preg_split('/\R/', $md) ?: [];
    $html = '';
    $para = [];
    $list = null;
    $flush = static function () use (&$para, &$list, &$html, $inline): void {
        if ($para !== []) {
            $html .= '<p>' . $inline(implode(' ', $para)) . "</p>\n";
            $para = [];
        }
        if ($list !== null) {
            $html .= '<' . $list[0] . '>' . implode('', array_map(fn ($li) => '<li>' . $inline($li) . '</li>', $list[1])) . '</' . $list[0] . ">\n";
            $list = null;
        }
    };
    $used = [];
    for ($i = 0, $n = count($lines); $i < $n; $i++) {
        $line = rtrim($lines[$i]);
        if (preg_match('/^```/', $line)) {
            $flush();
            $code = [];
            while (++$i < $n && !preg_match('/^```/', rtrim($lines[$i]))) {
                $code[] = $lines[$i];
            }
            $html .= '<pre><code>' . e(implode("\n", $code)) . "</code></pre>\n";
            continue;
        }
        if (preg_match('/^(#{1,6})\s+(.+)$/', $line, $m)) {
            $flush();
            $level = min(6, strlen($m[1]) + 1);
            $id = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(strip_tags($m[2]))), '-') ?: 'section';
            $id = isset($used[$id]) ? $id . '-' . (++$used[$id]) : $id;
            $used[$id] ??= 1;
            $html .= "<h$level id=\"" . e($id) . '">' . $inline($m[2]) . "</h$level>\n";
            continue;
        }
        if (str_starts_with(ltrim($line), '|') && isset($lines[$i + 1]) && preg_match('/^\s*\|?[\s:|-]+\|[\s:|-]*$/', $lines[$i + 1])) {
            $flush();
            $cells = fn (string $r): array => array_map('trim', explode('|', trim(trim($r), '|')));
            $html .= '<div class="table-wrap"><table class="table"><thead><tr>' . implode('', array_map(fn ($c) => '<th scope="col">' . $inline($c) . '</th>', $cells($line))) . '</tr></thead><tbody>';
            $i++;
            while ($i + 1 < $n && str_starts_with(ltrim($lines[$i + 1]), '|')) {
                $html .= '<tr>' . implode('', array_map(fn ($c) => '<td>' . $inline($c) . '</td>', $cells($lines[++$i]))) . '</tr>';
            }
            $html .= "</tbody></table></div>\n";
            continue;
        }
        if (preg_match('/^\s*([-*+]|\d+[.)])\s+(.*)$/', $line, $m)) {
            $tag = ctype_digit($m[1][0]) ? 'ol' : 'ul';
            if ($para !== [] || ($list !== null && $list[0] !== $tag && !preg_match('/^\s{2,}/', $line))) {
                $flush();
            }
            $list ??= [$tag, []];
            $list[1][] = $m[2];
            continue;
        }
        if ($line === '') {
            $flush();
            continue;
        }
        if (preg_match('/^(-{3,}|\*{3,})$/', trim($line))) {
            $flush();
            $html .= "<hr>\n";
            continue;
        }
        if (str_starts_with($line, '>')) {
            $flush();
            $html .= '<blockquote><p>' . $inline(ltrim(substr($line, 1))) . "</p></blockquote>\n";
            continue;
        }
        if ($list !== null && preg_match('/^\s{2,}\S/', $line)) {
            $list[1][count($list[1]) - 1] .= ' ' . trim($line);
            continue;
        }
        if ($list !== null) {
            $flush();
        }
        $para[] = trim($line);
    }
    $flush();
    return $html;
}

/** A thin progress meter (PL-080 subject pills and learner card): SVG, so the width needs no inline style. $tone: basic|adv|mastery. */
function svg_meter(int $pct, string $tone, string $label = ''): string
{
    $pct = max(0, min(100, $pct));
    return '<svg class="meter meter--' . e($tone) . '" viewBox="0 0 100 6" preserveAspectRatio="none"' . ($label !== '' ? ' role="img" aria-label="' . e($label) . '"' : ' aria-hidden="true"') . '>'
         . '<rect class="meter__track" width="100" height="6" rx="3"/><rect class="meter__bar" width="' . $pct . '" height="6" rx="3"/></svg>';
}

// --- lesson media (PL-086) -------------------------------------------------------------------------------------------

/** Kinds of file a lesson can list under "media" in its content JSON. */
const LESSON_MEDIA_TYPES = ['image', 'video', 'audio', 'pdf', 'link'];

/**
 * The media a lesson lists ("media" in a StudyMate topic's lesson or a TechKids module), keeping only entries that will
 * work: a known type, a title, and a file under /assets/lessons/ that exists — or, for a PDF or a link, an https
 * address. An empty result means the lesson shows no media block at all.
 * @return list<array{type:string, src:string, title:string, caption:string, external:bool}>
 */
function lesson_media(mixed $list): array
{
    $out = [];
    foreach (is_array($list) ? $list : [] as $m) {
        if (!is_array($m)) {
            continue;
        }
        $type = (string) ($m['type'] ?? '');
        $src = (string) ($m['src'] ?? '');
        $title = trim((string) ($m['title'] ?? ''));
        if (!in_array($type, LESSON_MEDIA_TYPES, true) || $title === '') {
            continue;
        }
        $local = preg_match('#^/assets/lessons/[a-z0-9/_.-]+$#', $src) === 1 && !str_contains($src, '..') && is_file(IQS_ROOT . '/public' . $src);
        $external = !$local && in_array($type, ['pdf', 'link'], true) && preg_match('#^https://[^\s"<>]+$#', $src) === 1;
        if ($local || $external) {
            $out[] = ['type' => $type, 'src' => $src, 'title' => $title, 'caption' => trim((string) ($m['caption'] ?? '')), 'external' => $external];
        }
    }
    return $out;
}
