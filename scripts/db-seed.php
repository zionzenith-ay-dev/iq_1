<?php
/**
 * IQSkool — load seed data.
 *
 * Usage:
 *   php scripts/db-seed.php          reference seeds (safe to re-run: every seed is idempotent)
 *   php scripts/db-seed.php --demo   reference + demo seeds (local and staging only; refused in production)
 *
 * Seeds run in the order below; placeholder seed files and seeds whose tables don't exist yet are skipped.
 * Spec: docs/DATABASE.md §12 · docs/local-setup.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/sql_functions.php';

$demo = in_array('--demo', $argv, true);
if ($demo && config('app.env') === 'production') {
    fwrite(STDERR, "Refusing to load demo data in production.\n");
    exit(1);
}

$order = ['regions', 'policy_versions', 'feature_switches', 'price_book', 'frameworks', 'studymate_levels',
          'tk_courses', 'exams', 'resource_categories'];
$files = [];
foreach ($order as $name) {
    $files[] = IQS_ROOT . "/database/seeds/reference/$name.sql";
}
foreach (glob(IQS_ROOT . '/database/seeds/reference/*.sql') ?: [] as $f) {
    if (!in_array($f, $files, true)) {
        $files[] = $f;
    }
}
if ($demo) {
    // Accounts and learner profiles first; the other demo seeds refer to them.
    $files[] = IQS_ROOT . '/database/seeds/demo/users_per_role.sql';
    foreach (glob(IQS_ROOT . '/database/seeds/demo/*.sql') ?: [] as $f) {
        if (!in_array($f, $files, true)) {
            $files[] = $f;
        }
    }
}

$tables = array_column(db_all('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE()'), 't');
foreach ($files as $file) {
    $label = str_replace(IQS_ROOT . '/', '', $file);
    $sql = is_file($file) ? (string) file_get_contents($file) : '';
    if ($sql === '' || sql_is_placeholder($sql)) {
        echo "skip (placeholder)  $label\n";
        continue;
    }
    preg_match_all('/INSERT\s+(?:IGNORE\s+)?INTO\s+`?(\w+)`?/i', $sql, $m);
    $missing = array_diff(array_unique($m[1]), $tables);
    if ($missing !== []) {
        echo 'skip (no table ' . implode(', ', $missing) . ")  $label\n";
        continue;
    }
    db_tx(function () use ($sql): void {
        foreach (sql_split($sql) as $statement) {
            db()->exec($statement);
        }
    });
    echo "seeded             $label\n";
}
// ExamPrep difficulty bank (PL-081): 'adv' from the StudyMate quizzes, 'genius' and 'super-kid' from content/examprep/bank.
if (in_array('ep_items', $tables, true)) {
    $n = ep_bank_import();
    echo 'seeded             ExamPrep bank (' . implode(', ', array_map(fn ($k, $v) => "$k $v", array_keys($n), $n)) . ")\n";
}
echo "Seeding complete.\n";
