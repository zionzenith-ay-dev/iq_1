<?php
/**
 * IQSkool — architecture check (CI, step 0.3). Fails (exit 1) when a module rule is broken:
 *   1. SQL lives only in includes/ and scripts/: no db_*() calls or SQL strings in public/, templates/, lang/, config/.
 *   2. Every table created by a migration uses a registered module prefix (docs/DATABASE.md §3).
 *   3. SQL in includes/ uses ? placeholders: no PHP variables interpolated into SQL strings, except $in (a generated
 *      "?, ?, ?" list) and fixed fragments on a line marked "// sql: fixed fragment" (e.g. a WHERE chosen in code).
 *   4. Every UPDATE and DELETE in includes/ has a WHERE clause (never touches every row of a tenant table).
 *   5. With --base=<git ref>: migrations already on that ref are unchanged (a placeholder being written is allowed, and
 *      so is a file whose old checksum is in database/legacy-checksums.tsv).
 *   6. No dangerous functions in code that serves requests (public/, includes/, templates/, lang/, config/): eval,
 *      shell commands, dynamic code, extract() of request data, and unserialize() without allowed_classes => false.
 *      Scripts in scripts/ may run shell commands. (docs/security-qa-checklist.md SQ-C09)
 *
 * Usage: php scripts/check-architecture.php [--base=origin/main]     Exit code 0 = all rules pass.
 * Spec: docs/a0_dev.md step 0.3 · docs/ARCHITECTURE.md §17 · docs/DATABASE.md §3
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$base = null;
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--base=')) {
        $base = substr($a, 7);
    }
}
$fail = [];

const PREFIXES = ['acc', 'org', 'prf', 'cns', 'cat', 'bil', 'cur', 'cnt', 'sm', 'tk', 'ep', 'ol', 'mg', 'en', 'gm', 'cls', 'ntf', 'mkt',
                  'sg', 'rs', 'sup', 'ai', 'an', 'aud', 'sys', 'rag', 'rpt', 'qf', 'ui'];
const SQL_START = '/(["\'])\s*(SELECT\s.+\sFROM|INSERT\s+(IGNORE\s+)?INTO|UPDATE\s+[a-z_]+\s+SET|DELETE\s+FROM)\b/i';

/** @return list<string> */
function php_files(string $dir): array
{
    if (!is_dir($dir)) {
        return [];
    }
    $out = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getExtension() === 'php') {
            $out[] = $f->getPathname();
        }
    }
    sort($out);
    return $out;
}

function rel(string $path): string
{
    return ltrim(str_replace(dirname(__DIR__), '', $path), '/');
}

// 1. No SQL outside includes/ and scripts/
foreach (['public', 'templates', 'lang', 'config'] as $dir) {
    foreach (php_files("$root/$dir") as $file) {
        foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $n => $line) {
            if (preg_match('#^\s*(\*|//|\#|/\*)#', $line)) {
                continue;   // comments
            }
            if (preg_match('/\b(db_one|db_all|db_exec|db_tx|db)\s*\(/', $line) || preg_match(SQL_START, $line)) {
                $fail[] = 'sql-outside-includes  ' . rel($file) . ':' . ($n + 1) . '  ' . trim(mb_substr($line, 0, 110));
            }
        }
    }
}

// 2. Table prefixes in migrations
foreach (glob("$root/database/migrations/*.sql") ?: [] as $file) {
    preg_match_all('/CREATE TABLE (?:IF NOT EXISTS )?`?([a-z0-9_]+)`?/i', (string) file_get_contents($file), $m);
    foreach ($m[1] as $table) {
        if (!in_array(explode('_', $table, 2)[0], PREFIXES, true)) {
            $fail[] = 'table-prefix          ' . rel($file) . "  $table (register the prefix in docs/DATABASE.md §3)";
        }
    }
}

// 3 and 4. Placeholders and WHERE clauses in includes/
foreach (php_files("$root/includes") as $file) {
    $lines = file($file, FILE_IGNORE_NEW_LINES) ?: [];
    $src = implode("\n", $lines);
    // Collect each SQL string literal (single or double quoted) that starts a statement.
    if (!preg_match_all('/(["\'])((?:SELECT|INSERT|UPDATE|DELETE|REPLACE)\b(?:\\\\.|(?!\1).)*)\1/s', $src, $mm, PREG_OFFSET_CAPTURE)) {
        continue;
    }
    foreach ($mm[2] as $i => [$sql, $offset]) {
        $quote = $mm[1][$i][0];
        $lineNo = substr_count(substr($src, 0, $offset), "\n") + 1;
        $line = $lines[$lineNo - 1] ?? '';
        $endLine = $lines[$lineNo - 1 + substr_count($sql, "\n")] ?? '';
        $fixed = str_contains($line, '// sql: fixed fragment') || str_contains($endLine, '// sql: fixed fragment');
        // $in is the generated "?, ?, ?" list for IN (...): placeholders, so it may be interpolated.
        $vars = preg_replace('/\{?\$in\b\}?/', '', $sql);
        if ($quote === '"' && preg_match('/(?<!\\\\)\$[a-zA-Z_{]/', (string) $vars) && !$fixed) {
            $fail[] = 'sql-interpolation     ' . rel($file) . ":$lineNo  " . trim(mb_substr(preg_replace('/\s+/', ' ', $sql), 0, 100));
        }
        $statement = substr($src, $offset, (strpos($src, ';', $offset) ?: strlen($src)) - $offset);   // the literal plus any concatenated parts
        if (preg_match('/^\s*(UPDATE\s+[a-z_]+\s+SET|DELETE\s+FROM)\b/i', $sql) && !preg_match('/\bWHERE\b/i', $statement)) {
            $fail[] = 'update-without-where  ' . rel($file) . ":$lineNo  " . trim(mb_substr(preg_replace('/\s+/', ' ', $sql), 0, 100));
        }
    }
}

// 5. Applied migrations are never edited
if ($base !== null) {
    $cmd = 'git -C ' . escapeshellarg($root) . ' diff --name-only --diff-filter=MD ' . escapeshellarg($base) . ' -- database/migrations';
    exec($cmd . ' 2>&1', $changed, $code);
    if ($code !== 0) {
        $fail[] = 'migration-check       could not compare with ' . $base . ': ' . implode(' ', $changed);
    } else {
        $legacySums = [];
        foreach (is_file("$root/database/legacy-checksums.tsv") ? (file("$root/database/legacy-checksums.tsv", FILE_IGNORE_NEW_LINES) ?: []) : [] as $line) {
            $legacySums[] = explode("\t", $line)[2] ?? '';
        }
        foreach ($changed as $path) {
            exec('git -C ' . escapeshellarg($root) . ' show ' . escapeshellarg("$base:$path") . ' 2>/dev/null', $old);
            $wasPlaceholder = str_contains(implode("\n", $old), 'STATUS:  PLACEHOLDER');
            // The MySQL-compatibility rewrite: the old checksum is listed, and db-migrate.php accepts it.
            $legacy = in_array(hash('sha256', implode("\n", $old) . "\n"), $legacySums, true)
                || in_array(hash('sha256', implode("\n", $old)), $legacySums, true);
            $old = [];
            if (!$wasPlaceholder && !$legacy) {
                $fail[] = "migration-edited      $path (add a new migration instead)";
            }
        }
    }
}

// 6. Forbidden functions in request-serving code (tokenised, so names inside strings and comments don't count)
const FORBIDDEN = ['exec', 'shell_exec', 'system', 'passthru', 'popen', 'proc_open', 'pcntl_exec', 'create_function', 'assert',
                   'call_user_func_array', 'phpinfo', 'dl', 'highlight_file', 'show_source'];
foreach (['public', 'includes', 'templates', 'lang', 'config'] as $dir) {
    foreach (php_files("$root/$dir") as $file) {
        $src = (string) file_get_contents($file);
        $lines = explode("\n", $src);
        $tokens = token_get_all($src);
        foreach ($tokens as $i => $tok) {
            if ($tok === '`') {
                $fail[] = 'forbidden-function    ' . rel($file) . '  backtick shell command';
                continue;
            }
            if (!is_array($tok)) {
                continue;
            }
            [$id, $text, $line] = $tok;
            if ($id === T_EVAL) {
                $fail[] = 'forbidden-function    ' . rel($file) . ':' . $line . '  eval';
                continue;
            }
            if ($id !== T_STRING && $id !== T_NAME_FULLY_QUALIFIED) {
                continue;
            }
            $name = strtolower(ltrim($text, '\\'));
            $j = $i - 1;
            while (is_array($tokens[$j] ?? null) && $tokens[$j][0] === T_WHITESPACE) {
                $j--;
            }
            $before = $tokens[$j] ?? null;
            if (is_array($before) && in_array($before[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST], true)) {
                continue;   // a method, a declaration of our own, or a class name
            }
            $k = $i + 1;
            while (is_array($tokens[$k] ?? null) && $tokens[$k][0] === T_WHITESPACE) {
                $k++;
            }
            if (($tokens[$k] ?? null) !== '(') {
                continue;
            }
            $code = $lines[$line - 1] ?? '';
            if (in_array($name, FORBIDDEN, true)
                || ($name === 'unserialize' && !str_contains($code, "'allowed_classes' => false"))
                || ($name === 'extract' && preg_match('/extract\s*\(\s*\$_(GET|POST|REQUEST|COOKIE|SERVER|FILES)/', $code))) {
                $fail[] = 'forbidden-function    ' . rel($file) . ':' . $line . '  ' . $name . '()';
            }
        }
    }
}

$fail = array_values(array_unique($fail));
if ($fail !== []) {
    echo implode("\n", $fail), "\n\n", count($fail), " architecture problem(s).\n";
    exit(1);
}
echo 'Architecture check passed' . ($base ? " (migrations compared with $base)" : '') . ".\n";
