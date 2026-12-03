<?php
/**
 * IQSkool — database helpers (PDO; MariaDB 10.4+ or MySQL 8.0.19+). All SQL in the app goes through these functions.
 * Rules: ? placeholders only; tenant tables only via tenant_select()/tenant_update(); UTC connections.
 * Spec: docs/DATABASE.md §2, §6
 */
declare(strict_types=1);

/** Shared PDO connection to the primary (or the replica when $replica is true and configured). */
function db(bool $replica = false): PDO
{
    static $pdo = [];
    $key = $replica && config('database.replica') ? 'replica' : 'primary';
    if (isset($pdo[$key])) {
        return $pdo[$key];
    }
    $host = $key === 'replica' ? config('database.replica') : config('database.host');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, config('database.port'), config('database.name'));
    $pdo[$key] = new PDO($dsn, (string) config('database.user'), (string) config('database.pass'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ] + db_tls_options());
    // One SQL mode on MariaDB and MySQL alike (MySQL's default adds ONLY_FULL_GROUP_BY; hosts set their own defaults).
    $pdo[$key]->exec("SET time_zone = '+00:00', NAMES utf8mb4 COLLATE utf8mb4_unicode_ci,
        sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    return $pdo[$key];
}

/**
 * PDO options for TLS to the database when DB_SSL_CA is set (managed MySQL on Azure or AWS, or a remote server): the
 * connection is encrypted and the server certificate is checked against that CA bundle.
 *
 * @return array<int, mixed>
 */
function db_tls_options(): array
{
    $ca = (string) config('database.ssl_ca');
    if ($ca === '') {
        return [];
    }
    if (!is_readable($ca)) {
        throw new RuntimeException('DB_SSL_CA is set but the file cannot be read: ' . $ca);
    }
    return [PDO::MYSQL_ATTR_SSL_CA => $ca, PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true];
}

/** True when the database answers (used by public pages to degrade gracefully and by /status). */
function db_available(): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    try {
        db()->query('SELECT 1');
        return $ok = true;
    } catch (Throwable $e) {
        app_log('warning', 'db_unavailable', ['message' => $e->getMessage()]);
        return $ok = false;
    }
}

function db_all(string $sql, array $params = [], bool $replica = false): array
{
    $st = db($replica)->prepare($sql);
    $st->execute(array_values($params));
    return $st->fetchAll();
}

function db_one(string $sql, array $params = [], bool $replica = false): ?array
{
    $st = db($replica)->prepare($sql);
    $st->execute(array_values($params));
    $row = $st->fetch();
    return $row === false ? null : $row;
}

function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params));
    return $st->rowCount();
}

/** Run $fn inside a transaction; commits on success, rolls back and rethrows on failure. */
function db_tx(callable $fn): mixed
{
    $pdo = db();
    if ($pdo->inTransaction()) {
        return $fn($pdo);   // already inside a transaction: join it (the outer call commits or rolls back)
    }
    $pdo->beginTransaction();
    try {
        $result = $fn($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** UUIDv7 (time-ordered) as a canonical lowercase string, for the CHAR(36) id columns (sorts in time order). */
function uuid7(): string
{
    $ms = (int) floor(microtime(true) * 1000);
    $bytes = pack('J', $ms << 16) ;
    $bytes = substr($bytes, 0, 6) . random_bytes(10);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x70);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));
}

/** Organisation IDs the signed-in principal may access (set at sign-in; empty for visitors). */
function current_org_ids(): array
{
    return array_values(array_filter((array) ($_SESSION['org_ids'] ?? []), 'is_string'));
}

/** Replace {tenant} with "org_id IN (...)" for the current principal and run the query. */
function tenant_select(string $sql, array $params = []): array
{
    [$clause, $orgParams] = tenant_clause();
    return db_all(str_replace('{tenant}', $clause, $sql), array_merge($orgParams, $params));
}

function tenant_update(string $sql, array $params = []): int
{
    [$clause, $orgParams] = tenant_clause();
    return db_exec(str_replace('{tenant}', $clause, $sql), array_merge($orgParams, $params));
}

/** @return array{0:string,1:array} */
function tenant_clause(): array
{
    $orgs = current_org_ids();
    if ($orgs === []) {
        return ['1 = 0', []];   // no organisation → no rows, never all rows
    }
    return ['org_id IN (' . implode(',', array_fill(0, count($orgs), '?')) . ')', $orgs];
}
