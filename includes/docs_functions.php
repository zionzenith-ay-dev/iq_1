<?php
/**
 * IQSkool — build maps: the "## Build map" table at the end of each canonical spec doc (a0_saas_dev.md §3.2 rule 6).
 * Each row is one requirement: ID · requirement · status (✅ built, ◐ partly, ☐ planned) · step · the code that delivers it.
 * Used by tests/Unit/DocsBuildMapTest.php (claims must match the code) and scripts/functionality-summary.php (coverage).
 */
declare(strict_types=1);

const DOCS_BUILD_STATUS = ['✅' => 'built', '◐' => 'partly', '☐' => 'planned'];

/** Every doc under docs/ that has a build map, as relative paths. */
function docs_with_build_map(): array
{
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(IQS_ROOT . '/docs', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->getExtension() === 'md' && str_contains((string) file_get_contents($f->getPathname()), "\n## Build map")) {
            $out[] = substr($f->getPathname(), strlen(IQS_ROOT) + 1);
        }
    }
    sort($out);
    return $out;
}

/**
 * Rows of one doc's build map.
 * @return list<array{id:string, requirement:string, status:string, step:string, paths:list<string>, line:int}>
 */
function docs_build_map(string $relPath): array
{
    $lines = explode("\n", (string) file_get_contents(IQS_ROOT . '/' . $relPath));
    $rows = [];
    $in = false;
    foreach ($lines as $i => $line) {
        if (str_starts_with($line, '## ')) {
            $in = trim($line) === '## Build map';
            continue;
        }
        if (!$in || !str_starts_with($line, '| ') || str_starts_with($line, '| ID ') || str_starts_with($line, '|---')) {
            continue;
        }
        $cells = array_map('trim', explode(' | ', trim(trim($line), '|')));
        if (count($cells) < 5) {
            $rows[] = ['id' => '', 'requirement' => $line, 'status' => '', 'step' => '', 'paths' => [], 'line' => $i + 1];
            continue;
        }
        preg_match_all('/`([^`\s]+)`/', $cells[4], $m);
        $paths = array_values(array_filter($m[1], fn (string $p): bool => docs_looks_like_path($p)));
        $rows[] = ['id' => $cells[0], 'requirement' => $cells[1], 'status' => $cells[2], 'step' => $cells[3], 'paths' => $paths, 'line' => $i + 1];
    }
    return $rows;
}

/** A backticked token is a repository path when it has a folder and a file extension (or ends with a slash). */
function docs_looks_like_path(string $token): bool
{
    return (bool) preg_match('#^(public|includes|templates|config|database|lang|scripts|services|ai-gateway|tests|content|infra|docs|\.github)/[\w./-]*(\.[a-z]{2,8}|/)$#', $token);
}

/**
 * Build status of a repository file: 'missing', 'placeholder' (a scaffold file not written yet), 'shell' (a signed-in
 * page that works but shows its tools as coming) or 'built'. The scaffold writes its marker as a header comment line
 * (" * STATUS:  PLACEHOLDER —", "-- STATUS: …" in SQL, "# STATUS: …" in shell scripts); files that merely search for the
 * marker contain it inside a string, which does not count.
 */
function file_build_status(string $relPath): string
{
    $full = IQS_ROOT . '/' . rtrim($relPath, '/');
    if (is_dir($full)) {
        return 'built';
    }
    if (!is_file($full)) {
        return 'missing';
    }
    if (!preg_match('/^\s*(?:\*|#|--|\/\/)\s*STATUS:\s+(DASHBOARD )?PLACEHOLDER\b/m', (string) file_get_contents($full), $m)) {
        return 'built';
    }
    return ($m[1] ?? '') !== '' ? 'shell' : 'placeholder';
}

/** True when the file exists and is real code (not a placeholder or a dashboard shell). */
function docs_path_is_built(string $relPath): bool
{
    return file_build_status($relPath) === 'built';
}

/** Counts per doc: ['docs/x.md' => ['built' => n, 'partly' => n, 'planned' => n]]. */
function docs_build_coverage(): array
{
    $out = [];
    foreach (docs_with_build_map() as $doc) {
        $c = ['built' => 0, 'partly' => 0, 'planned' => 0];
        foreach (docs_build_map($doc) as $row) {
            if (isset(DOCS_BUILD_STATUS[$row['status']])) {
                $c[DOCS_BUILD_STATUS[$row['status']]]++;
            }
        }
        $out[$doc] = $c;
    }
    return $out;
}

// --- Page features (scripts/docs-pages.php → docs/page-features.md) ------------------------------------------------

/** Sections of docs/page-features.md, by the first part of the URL. */
const DOCS_PAGE_SECTIONS = [
    'Public, sign-in and checkout' => ['', 'auth', 'checkout', 'children', 'dev', 'legal', 'help', 'blog', 'studymate', 'techkids', 'examprep',
                                       'olympiad', 'resource-hub', 'courses'],
    'Account' => ['account', 'notifications'], 'Learner' => ['learn', 'library'], 'MindGames' => ['play'], 'Parent' => ['parent'],
    'Teacher and EdNet' => ['teach'], 'School' => ['school'], 'Tutor' => ['tutor'], 'Specialist' => ['specialist'], 'Author' => ['author'], 'Judge' => ['judge'],
    'Sponsor' => ['sponsor'], 'Staff' => ['admin', 'finance', 'support', 'safeguarding', 'exam-manager', 'game-manager'], 'Errors' => ['errors'],
];

/** Every page file under public/ (not handlers, API, webhooks, assets or shared includes such as _legal.php). @return list<string> repo-relative */
function docs_page_files(): array
{
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(IQS_ROOT . '/public', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = substr($f->getPathname(), strlen(IQS_ROOT) + 1);
        if (!str_ends_with($rel, '.php') || str_starts_with(basename($rel), '_')
            || preg_match('#^public/(handlers|api|webhooks|assets)/#', $rel) || $rel === 'public/sitemap.xml.php') {
            continue;
        }
        $out[] = $rel;
    }
    sort($out);
    return $out;
}

/** /a/b for public/a/b.php or public/a/b/index.php. */
function docs_page_url(string $rel): string
{
    $url = preg_replace('#^public|\.php$#', '', $rel);
    $url = (string) preg_replace('#/index$#', '', (string) $url);
    return $url === '' ? '/' : $url;
}

/**
 * What a page file says about itself and what it is built from.
 * @return array{url:string, file:string, status:string, summary:string, roles:string, step:string, layout:string, blocks:list<string>, posts:list<string>}
 */
function docs_page_info(string $rel): array
{
    $src = (string) file_get_contents(IQS_ROOT . '/' . $rel);
    $url = docs_page_url($rel);
    $doc = preg_match('#/\*\*(.*?)\*/#s', $src, $m) ? $m[1] : '';
    $lines = array_map(static fn (string $l): string => trim(ltrim(trim($l), '*')), explode("\n", $doc));
    $doc = trim((string) preg_replace('/\s+/', ' ', implode(' ', $lines)));
    $step = preg_match('/\bStep\s+([0-9]\.[0-9x]+|L\.\d)/', $doc, $s) ? $s[1] : '';
    $roles = preg_match('/Roles?:\s*(.+?)\s*(?:·|\.\s|\bPhase:|\bStep\b|\bFile:|$)/u', $doc, $r) ? trim($r[1]) : '';
    $summary = (string) preg_replace(['/^IQSkool\s+—\s+/u', '/\s*(Roles?:|Step\s+[0-9L]|Spec:|Data:|Copy:|Posts to|STATUS:|File:|Phase:).*$/su'], '', $doc);
    $summary = rtrim(trim($summary), ' .·');
    $summary = mb_strtoupper(mb_substr($summary, 0, 1)) . mb_substr($summary, 1);
    $dash = null;
    if (str_contains($src, 'dashboard_page(')) {
        $layout = 'dashboard';
        $dash = function_exists('dashboard_find') ? dashboard_find($url) : null;
        if ($dash !== null) {
            $roles = implode(', ', $dash['roles'] ?? []);
            $step = $step !== '' ? $step : (string) ($dash['step'] ?? '');
            $summary = $summary !== '' ? $summary : (string) ($dash['summary'] ?? '');
        }
    } elseif (str_contains($src, 'auth_page(')) {
        $layout = 'sign-in';
    } elseif (str_contains($src, 'public_page(') || str_contains($src, '_legal.php') || str_contains($src, '_level.php')) {
        $layout = 'public';
    } elseif (str_starts_with($rel, 'public/errors/')) {
        $layout = 'error';
    } else {
        $layout = 'own';
    }
    preg_match_all("#view\\('(?:partials|sections)/([a-z0-9-]+)'#", $src, $v);
    preg_match_all('#action="(/handlers/[a-z0-9-]+)#', $src, $p);
    $blocks = array_values(array_unique($v[1]));
    sort($blocks);
    $posts = array_values(array_unique($p[1]));
    sort($posts);
    return ['url' => $url, 'file' => $rel, 'status' => file_build_status($rel), 'summary' => $summary, 'roles' => $roles !== '' ? $roles : ($layout === 'dashboard' ? 'signed in' : 'public'),
            'step' => $step, 'layout' => $layout, 'blocks' => $blocks, 'posts' => $posts];
}

/** Section of page-features.md a URL belongs to. */
function docs_page_section(string $url): string
{
    $first = explode('/', trim($url, '/'))[0];
    foreach (DOCS_PAGE_SECTIONS as $section => $prefixes) {
        if (in_array($first, $prefixes, true)) {
            return $section;
        }
    }
    return 'Public, sign-in and checkout';
}
