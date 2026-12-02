<?php
/**
 * IQSkool — apply database migrations.
 *
 * Usage:
 *   php scripts/db-migrate.php            apply pending migrations, then regenerate database/*.sql
 *   php scripts/db-migrate.php --status   list applied, pending and placeholder migrations
 *   php scripts/db-migrate.php --check    exit 1 if an applied migration was edited (CI)
 *   php scripts/db-migrate.php --ai       apply database/migrations_ai/ to the AI database (DB_AI_NAME, created if missing)
 *
 * Rules: files in database/migrations/ run in number order; placeholder files (no SQL yet) are skipped
 * and NOT recorded, so they can be written later; applied files are recorded with a SHA-256 checksum in
 * sys_migrations and must never be edited (add a new migration instead).
 * Spec: docs/DATABASE.md §12 · docs/build-guide.md §4
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/sql_functions.php';

$mode = $argv[1] ?? '--apply';
if ($mode === '--ai') {
    // The AI database lives beside the main one; it keeps its own sys_migrations. No schema files are regenerated.
    $aiName = (string) config('database.ai_name');
    if (!preg_match('/^[a-z0-9_]{1,64}$/', $aiName)) {
        fwrite(STDERR, "Bad DB_AI_NAME\n");
        exit(1);
    }
    // sql: fixed fragment (the name is checked above)
    db()->exec("CREATE DATABASE IF NOT EXISTS `$aiName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $ai = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', config('database.host'), config('database.port'), $aiName),
        (string) config('database.user'), (string) config('database.pass'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $ai->exec('CREATE TABLE IF NOT EXISTS sys_migrations (version VARCHAR(10) PRIMARY KEY, name VARCHAR(160) NOT NULL, checksum CHAR(64) NOT NULL,
               applied_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $done = array_column($ai->query('SELECT version, checksum FROM sys_migrations')->fetchAll(), 'checksum', 'version');
    $ran = 0;
    foreach (glob(IQS_ROOT . '/database/migrations_ai/*.sql') ?: [] as $file) {
        $name = basename($file, '.sql');
        $sql = (string) file_get_contents($file);
        $v = substr($name, 0, 3);
        if (isset($done[$v])) {
            if ($done[$v] !== hash('sha256', $sql)) {
                fwrite(STDERR, "EDITED after apply: $name (never edit an applied migration)\n");
                exit(1);
            }
            continue;
        }
        if (sql_is_placeholder($sql)) {
            continue;
        }
        foreach (sql_split($sql) as $statement) {
            $ai->exec($statement);
        }
        $ai->prepare('INSERT INTO sys_migrations (version, name, checksum) VALUES (?, ?, ?)')->execute([$v, $name, hash('sha256', $sql)]);
        echo "applied      ai/$name\n";
        $ran++;
    }
    echo "AI database $aiName: ran $ran, already applied " . count($done) . "\n";
    exit(0);
}
$dir = IQS_ROOT . '/database/migrations';
$files = glob("$dir/*.sql") ?: [];
sort($files);

db()->exec('CREATE TABLE IF NOT EXISTS sys_migrations (
  version VARCHAR(10) PRIMARY KEY, name VARCHAR(160) NOT NULL, checksum CHAR(64) NOT NULL,
  applied_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
$applied = [];
foreach (db_all('SELECT version, name, checksum FROM sys_migrations') as $row) {
    $applied[$row['version']] = $row;
}

$counts = ['applied' => 0, 'pending' => 0, 'placeholder' => 0, 'changed' => 0, 'ran' => 0];
foreach ($files as $file) {
    $name = basename($file, '.sql');
    $version = substr($name, 0, 3);
    $sql = (string) file_get_contents($file);
    $checksum = hash('sha256', $sql);

    if (isset($applied[$version])) {
        $counts['applied']++;
        if ($applied[$version]['checksum'] !== $checksum) {
            $counts['changed']++;
            fwrite(STDERR, "EDITED after apply: $name (never edit an applied migration)\n");
        }
        continue;
    }
    if (sql_is_placeholder($sql)) {
        $counts['placeholder']++;
        if ($mode === '--status') {
            echo "placeholder  $name\n";
        }
        continue;
    }
    $counts['pending']++;
    if ($mode === '--status' || $mode === '--check') {
        echo "pending      $name\n";
        continue;
    }
    foreach (sql_split($sql) as $statement) {
        db()->exec($statement);   // DDL auto-commits in MariaDB; each file is one table
    }
    db_exec('INSERT INTO sys_migrations (version, name, checksum) VALUES (?, ?, ?)', [$version, $name, $checksum]);
    $counts['ran']++;
    echo "applied      $name\n";
}

if ($mode === '--check') {
    echo "Applied {$counts['applied']}, pending {$counts['pending']}, placeholders {$counts['placeholder']}, edited {$counts['changed']}\n";
    exit($counts['changed'] > 0 ? 1 : 0);
}
if ($mode === '--status') {
    echo "Applied {$counts['applied']}, pending {$counts['pending']}, placeholders {$counts['placeholder']}\n";
    exit(0);
}

// Regenerate database/schema.sql (live schema), install.sql (all written migrations) and upgrade.sql (checksums).
$schema = '-- IQSkool — GENERATED by scripts/db-migrate.php on ' . gmdate('Y-m-d H:i') . " UTC. Do not edit by hand.\n-- Live schema (SHOW CREATE TABLE).\n\n";
foreach (db_all('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() ORDER BY table_name') as $t) {
    $create = db_one('SHOW CREATE TABLE `' . str_replace('`', '', $t['t']) . '`');
    $schema .= ($create['Create Table'] ?? '') . ";\n\n";
}
$install = "-- IQSkool — GENERATED by scripts/db-migrate.php. Do not edit by hand.\n-- Full install for hosts without CLI access (e.g. cPanel phpMyAdmin): run this, then database/seeds/reference/*.sql.\n\n";
$upgrade = "-- IQSkool — GENERATED by scripts/db-migrate.php. Do not edit by hand.\n-- Prefer `php scripts/db-migrate.php`. Without CLI: run each file below that is not yet in sys_migrations, in order,\n-- then INSERT its version, name and checksum into sys_migrations.\n\n";
foreach ($files as $file) {
    $sql = (string) file_get_contents($file);
    if (sql_is_placeholder($sql)) {
        continue;
    }
    $name = basename($file, '.sql');
    $install .= "-- $name\n" . trim(sql_strip_comments($sql)) . "\n\n";
    $upgrade .= sprintf("-- %s  sha256=%s\n", $name, hash('sha256', $sql));
}
file_put_contents(IQS_ROOT . '/database/schema.sql', $schema);
file_put_contents(IQS_ROOT . '/database/install.sql', $install);
file_put_contents(IQS_ROOT . '/database/upgrade.sql', $upgrade);
echo "Done: ran {$counts['ran']}, already applied {$counts['applied']}, placeholders skipped {$counts['placeholder']}. Regenerated database/schema.sql, install.sql, upgrade.sql.\n";
