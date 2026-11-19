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

/** True when the file exists and is not a scaffold placeholder. */
function docs_path_is_built(string $relPath): bool
{
    $full = IQS_ROOT . '/' . rtrim($relPath, '/');
    if (is_dir($full)) {
        return true;
    }
    if (!is_file($full)) {
        return false;
    }
    // The scaffold writes the marker as a header comment line (" * STATUS:  PLACEHOLDER —", "# STATUS: ..." in shell
    // scripts); scripts that merely search for the marker contain it inside a string, which does not count.
    return !preg_match('/^\s*(\*|#)\s*STATUS:\s+(DASHBOARD )?PLACEHOLDER\b/m', (string) file_get_contents($full));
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
