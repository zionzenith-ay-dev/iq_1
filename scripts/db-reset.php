<?php
/**
 * IQSkool — LOCAL ONLY: delete the main database and create it again, empty.
 *
 * Usage:
 *   php scripts/db-reset.php --yes      drop DB_NAME and create it again (then run: composer migrate, composer seed-demo)
 *
 * Use it when a local database is damaged, for example MariaDB error 1030 "Tablespace is missing for a table" after
 * XAMPP's mysql/data folder was copied, restored or lost a file. Every row in the database is deleted. Refused unless
 * APP_ENV is local or testing.
 * Spec: docs/local-setup.md §6 (Troubleshooting)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$env = (string) config('app.env');
if (!in_array($env, ['local', 'testing'], true)) {
    fwrite(STDERR, "Refusing to reset the database: APP_ENV is '$env' (only local or testing).\n");
    exit(1);
}
$name = (string) config('database.name');
if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $name)) {
    fwrite(STDERR, "Bad DB_NAME\n");
    exit(1);
}
if (!in_array('--yes', $argv, true)) {
    echo "This deletes every table and row in the database '$name' and creates it again, empty.\n"
        . "Run again with --yes to go ahead:  composer db:reset -- --yes\n";
    exit(1);
}

// Connect without choosing a database, so a damaged database can still be dropped.
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', config('database.host'), config('database.port')),
    (string) config('database.user'), (string) config('database.pass'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION] + db_tls_options());
try {
    // sql: fixed fragment (the name is checked above)
    $pdo->exec("DROP DATABASE IF EXISTS `$name`");
} catch (PDOException $e) {
    fwrite(STDERR, "Could not drop '$name': {$e->getMessage()}\n\n"
        . "Fix it by hand:\n"
        . "  1. Stop MySQL in the XAMPP Control Panel.\n"
        . "  2. Delete the folder xampp\\mysql\\data\\$name (only that folder; leave ibdata1 and the others).\n"
        . "  3. Start MySQL again, then run: composer db:reset -- --yes\n");
    exit(1);
}
// sql: fixed fragment (the name is checked above)
$pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "Database '$name' is now empty. Next:\n  composer migrate\n  composer seed-demo\n";
