<?php
/**
 * IQSkool — helpers shared by db-migrate.php and db-seed.php: split SQL files, detect placeholders, accept the
 * pre-CHAR(36) checksums and convert old UUID columns.
 */
declare(strict_types=1);

/** True when a .sql file has no SQL statements yet (only comments / {{PLACEHOLDER}}). */
function sql_is_placeholder(string $sql): bool
{
    return trim(sql_strip_comments($sql)) === '';
}

function sql_strip_comments(string $sql): string
{
    return implode("\n", array_filter(explode("\n", $sql), fn ($l) => !str_starts_with(ltrim($l), '--')));
}

/** Split a SQL script into statements on ";" outside quotes. */
function sql_split(string $sql): array
{
    $sql = sql_strip_comments($sql);
    $statements = [];
    $buffer = '';
    $quote = null;
    $len = strlen($sql);
    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        if ($quote !== null) {
            $buffer .= $ch;
            if ($ch === '\\' && $i + 1 < $len) {
                $buffer .= $sql[++$i];
            } elseif ($ch === $quote) {
                $quote = null;
            }
            continue;
        }
        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $quote = $ch;
        }
        if ($ch === ';') {
            if (trim($buffer) !== '') {
                $statements[] = trim($buffer);
            }
            $buffer = '';
            continue;
        }
        $buffer .= $ch;
    }
    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }
    return $statements;
}

/**
 * Checksums of migrations as first applied, before UUID columns became CHAR(36) (database/legacy-checksums.tsv).
 * $set is 'main' or 'ai'. Returns version => list of accepted old checksums.
 *
 * @return array<string, list<string>>
 */
function sql_legacy_checksums(string $set): array
{
    $out = [];
    $file = IQS_ROOT . '/database/legacy-checksums.tsv';
    foreach (is_file($file) ? (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) : [] as $line) {
        if ($line[0] === '#') {
            continue;
        }
        $cols = explode("\t", $line);
        if (count($cols) === 3 && $cols[0] === $set) {
            $out[$cols[1]][] = $cols[2];
        }
    }
    return $out;
}

/**
 * Change any MariaDB-native UUID columns to CHAR(36), keeping NULL/NOT NULL, default and comment. Databases migrated
 * before the change keep working without it, but new migrations add CHAR(36) foreign keys that must match. Returns
 * the number of columns changed. MySQL has no UUID type, so there it finds nothing.
 */
function sql_uuid_columns_to_char(PDO $pdo): int
{
    $cols = $pdo->query("SELECT table_name AS t, column_name AS c, is_nullable AS n, column_default AS d, column_comment AS m
        FROM information_schema.columns WHERE table_schema = DATABASE() AND data_type = 'uuid'
        ORDER BY table_name, ordinal_position")->fetchAll(PDO::FETCH_ASSOC);
    if ($cols === []) {
        return 0;
    }
    $byTable = [];
    foreach ($cols as $col) {
        $def = 'MODIFY `' . str_replace('`', '', (string) $col['c']) . '` CHAR(36) ' . ($col['n'] === 'YES' ? 'NULL' : 'NOT NULL');
        if ($col['d'] !== null && strtoupper((string) $col['d']) !== 'NULL') {
            $def .= ' DEFAULT ' . $col['d'];
        }
        if ((string) $col['m'] !== '') {
            $def .= ' COMMENT ' . $pdo->quote((string) $col['m']);
        }
        $byTable[(string) $col['t']][] = $def;
    }
    // MariaDB refuses to change a column used in a foreign key, so drop the keys on these columns, change the columns
    // and add the keys back exactly as they were (name, columns, ON DELETE / ON UPDATE).
    $q = static fn (string $name): string => '`' . str_replace('`', '', $name) . '`';
    $fks = [];
    $rows = $pdo->query('SELECT k.constraint_name AS n, k.table_name AS t, k.column_name AS c, k.referenced_table_name AS rt,
            k.referenced_column_name AS rc, r.delete_rule AS del, r.update_rule AS upd
        FROM information_schema.key_column_usage k
        JOIN information_schema.referential_constraints r
          ON r.constraint_schema = k.constraint_schema AND r.constraint_name = k.constraint_name AND r.table_name = k.table_name
        WHERE k.table_schema = DATABASE() AND k.referenced_table_name IS NOT NULL
        ORDER BY k.table_name, k.constraint_name, k.ordinal_position')->fetchAll(PDO::FETCH_ASSOC);
    $uuid = [];
    foreach ($cols as $col) {
        $uuid[$col['t'] . '.' . $col['c']] = true;
    }
    foreach ($rows as $r) {
        $key = $r['t'] . '.' . $r['n'];
        $fks[$key] ??= ['t' => $r['t'], 'n' => $r['n'], 'rt' => $r['rt'], 'c' => [], 'rc' => [], 'del' => $r['del'], 'upd' => $r['upd'], 'uuid' => false];
        $fks[$key]['c'][] = $r['c'];
        $fks[$key]['rc'][] = $r['rc'];
        $fks[$key]['uuid'] = $fks[$key]['uuid'] || isset($uuid[$r['t'] . '.' . $r['c']]) || isset($uuid[$r['rt'] . '.' . $r['rc']]);
    }
    $fks = array_filter($fks, static fn (array $fk): bool => $fk['uuid']);
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        // sql: fixed fragments; every name comes from information_schema and is quoted
        foreach ($fks as $fk) {
            $pdo->exec('ALTER TABLE ' . $q($fk['t']) . ' DROP FOREIGN KEY ' . $q($fk['n']));
        }
        foreach ($byTable as $table => $defs) {
            $pdo->exec('ALTER TABLE ' . $q($table) . ' ' . implode(', ', $defs));
        }
        foreach ($fks as $fk) {
            $pdo->exec('ALTER TABLE ' . $q($fk['t']) . ' ADD CONSTRAINT ' . $q($fk['n']) . ' FOREIGN KEY ('
                . implode(', ', array_map($q, $fk['c'])) . ') REFERENCES ' . $q($fk['rt']) . ' ('
                . implode(', ', array_map($q, $fk['rc'])) . ')' . sql_fk_rule('DELETE', (string) $fk['del'])
                . sql_fk_rule('UPDATE', (string) $fk['upd']));
        }
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
    return count($cols);
}

/** " ON DELETE CASCADE" etc.; nothing for RESTRICT / NO ACTION, which are the default (and the same in InnoDB). */
function sql_fk_rule(string $event, string $rule): string
{
    return in_array($rule, ['RESTRICT', 'NO ACTION'], true) ? '' : " ON $event $rule";
}

/**
 * CHECK constraints that later migrations widen by name (drop and add again). Fresh installs create them named;
 * databases migrated before the MySQL-compatibility rewrite have them as MariaDB column-level checks named after the
 * column.
 */
const SQL_NAMED_CHECKS = [
    ['acc_users', 'status', 'chk_acc_users_status'],
    ['acc_oauth_identities', 'provider', 'chk_acc_oauth_identities_provider'],
    ['cns_consents', 'method', 'chk_cns_consents_method'],
    ['ol_results', 'award', 'chk_ol_results_award'],
    ['ol_contest_problems', 'kind', 'chk_ol_contest_problems_kind'],
    ['bil_invoice_lines', 'item_type', 'chk_bil_invoice_lines_item_type'],
    ['en_payouts', 'source_type', 'chk_en_payouts_source_type'],
    ['en_payouts', 'status', 'chk_en_payouts_status'],
];

/** Rename those column-level checks to their names, so every database matches a fresh install. Returns how many. */
function sql_name_column_checks(PDO $pdo): int
{
    // Only MariaDB names column-level checks after the column (and has check_constraints.table_name).
    if (stripos((string) $pdo->query('SELECT VERSION()')->fetchColumn(), 'mariadb') === false) {
        return 0;
    }
    $n = 0;
    $find = $pdo->prepare('SELECT constraint_name AS n, check_clause AS c FROM information_schema.check_constraints
        WHERE constraint_schema = DATABASE() AND table_name = ? AND constraint_name IN (?, ?)');
    foreach (SQL_NAMED_CHECKS as [$table, $column, $name]) {
        $find->execute([$table, $column, $name]);
        $found = array_column($find->fetchAll(PDO::FETCH_ASSOC), 'c', 'n');
        if (isset($found[$name]) || !isset($found[$column])) {
            continue;
        }
        // A MariaDB column-level check can't be dropped by name: restate the column without it, then add the named one.
        $create = (string) ($pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1] ?? '');
        if (!preg_match('/^\s*(`' . preg_quote($column, '/') . '` .*?) CHECK \(.*$/m', $create, $m)) {
            continue;
        }
        // sql: fixed names from SQL_NAMED_CHECKS; the column definition and clause come from the server itself
        $pdo->exec("ALTER TABLE `$table` MODIFY {$m[1]}");
        $pdo->exec("ALTER TABLE `$table` ADD CONSTRAINT `$name` CHECK ({$found[$column]})");
        $n++;
    }
    return $n;
}

/**
 * True when MariaDB/MySQL says a table's InnoDB data file (.ibd) is missing or unreadable: error 1030 with engine
 * error 194 "Tablespace is missing", 1812 "Tablespace is missing", 1813 "Tablespace exists" or 1932 "doesn't exist in
 * engine". It happens when a server's data folder is copied, restored or loses a file (common with XAMPP).
 */
function sql_is_missing_tablespace(PDOException $e): bool
{
    $code = (int) ($e->errorInfo[1] ?? 0);
    $msg = $e->getMessage();
    return in_array($code, [1812, 1813, 1932], true)
        || ($code === 1030 && (str_contains($msg, 'error 194') || stripos($msg, 'tablespace') !== false))
        || stripos($msg, 'Tablespace is missing') !== false;
}

/** The message db-migrate prints for a missing tablespace: what it means and the two ways to fix it. */
function sql_missing_tablespace_help(string $dbName, string $error): string
{
    return "\nThe database '$dbName' is damaged: $error\n\n"
        . "MariaDB still lists a table but its data file is gone. This usually happens after the XAMPP mysql\\data\n"
        . "folder was copied, restored from a backup, or MySQL was stopped mid-write. The migrations are fine.\n\n"
        . "Fix (LOCAL databases only: this deletes all rows in '$dbName'):\n"
        . "  composer db:reset -- --yes\n"
        . "  composer migrate\n"
        . "  composer seed-demo\n\n"
        . "If db:reset can't drop the database: stop MySQL in the XAMPP Control Panel, delete the folder\n"
        . "xampp\\mysql\\data\\$dbName (only that one), start MySQL, then run the three commands again.\n"
        . "Guide: docs/local-setup.md §6 (Troubleshooting).\n";
}
