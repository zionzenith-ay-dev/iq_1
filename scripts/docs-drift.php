<?php
/**
 * IQSkool — check that every generated doc matches the code, in one command. Runs each generator in --check mode
 * and lists the ones that are out of date with the command that fixes them. The database checks need a freshly
 * migrated and seeded database (CI's tests job has one); without --with-db only the file-based checks run.
 *
 * Usage:   php scripts/docs-drift.php [--with-db]      (composer docs:check)
 * Exit:    0 all up to date · 1 one or more docs are stale
 * Checks:  file plan (scaffold.py) · ideal-file-set.md · page-features.md · workflows.md sitemap · data-dictionary.md · functionality-summary.md
 *          · content-tracker.md. Step 0.3 · docs/progress-tracking.md §3
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$withDb = in_array('--with-db', $argv ?? [], true);
$php = escapeshellarg(PHP_BINARY);
$checks = [
    ['File plan and generated plan docs', 'python3 scaffold.py --check', 'python3 scaffold.py', false],
    ['docs/ideal-file-set.md', "$php scripts/ideal-file-set.php --check", 'composer files', false],
    ['docs/page-features.md', "$php scripts/docs-pages.php --check", 'composer pages', false],
    ['docs/workflows.md (sitemap)', "$php scripts/docs-workflow.php --check", 'php scripts/docs-workflow.php', false],
    ['docs/data-dictionary.md', "$php scripts/db-docs.php --check", 'composer docs:generated', true],
    ['docs/functionality-summary.md', "$php scripts/functionality-summary.php --check", 'composer summary', true],
    ['docs/content-tracker.md', "$php scripts/content-tracker.php --check", 'composer content', true],
];
$stale = [];
$ran = 0;
foreach ($checks as [$name, $cmd, $fix, $needsDb]) {
    if ($needsDb && !$withDb) {
        echo "  skip  $name (needs --with-db)\n";
        continue;
    }
    $ran++;
    exec('cd ' . escapeshellarg($root) . " && $cmd 2>&1", $out, $code);
    echo ($code === 0 ? '  ok    ' : '  STALE ') . $name . "\n";
    if ($code !== 0) {
        $stale[] = [$name, $fix, trim(implode("\n", array_slice($out, -3)))];
    }
    $out = [];
}
if ($stale !== []) {
    echo "\n" . count($stale) . " of $ran generated docs are out of date:\n";
    foreach ($stale as [$name, $fix, $tail]) {
        echo "  - $name → run: $fix\n    $tail\n";
    }
    exit(1);
}
echo "\nAll $ran generated-doc checks pass.\n";
exit(0);
