<?php
/**
 * IQSkool — least-privilege database accounts (docs/security-qa-checklist.md SQ-D01, SQ-D02). Prints the SQL to create
 * and grant three accounts from the migrated schema; a DBA runs it as root on the primary after each release that adds
 * tables (it is safe to re-run). Passwords are never in the output: new accounts start locked until a DBA sets the
 * password from the vault and unlocks them (ALTER USER … IDENTIFIED BY … ACCOUNT UNLOCK).
 *
 *   iqs_app        the web app, workers and cron: read and write rows on every table, except the audit log (insert and
 *                  read only: nobody can edit or delete history from the app) and sys_migrations (read only).
 *                  ALTER on partitioned tables only, for scripts/partition-maintenance.php (adds partitions, never drops).
 *   iqs_migrator   releases only (scripts/db-migrate.php in the deploy play): full rights on this schema, nothing else.
 *   iqs_report_ro  analytics and finance reports on the replica: read only, and not the tables holding secrets.
 *
 * Usage:   php scripts/db-grants.php [--host=10.0.%]  > grants.sql      (host pattern of the app servers, default %)
 * Spec:    docs/runbooks/production-access.md · docs/DATABASE.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$host = '%';
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--host=')) {
        $host = substr($a, 7);
    }
}
if (!preg_match('/^[A-Za-z0-9.%_-]+$/', $host)) {
    fwrite(STDERR, "Bad --host pattern\n");
    exit(1);
}
const APPEND_ONLY = ['aud_audit_log'];
const READ_ONLY_FOR_APP = ['sys_migrations'];
// Credentials, tokens and encrypted identity data: never readable by reports.
const SECRET_TABLES = ['acc_credentials', 'acc_mfa_factors', 'acc_email_tokens', 'acc_api_tokens', 'acc_oauth_identities', 'acc_otp_challenges',
                       'acc_learner_logins', 'en_payout_accounts', 'en_payout_kyc', 'sys_webhook_subscriptions', 'sys_rate_limits'];

$db = (string) config('database.name', env('DB_NAME', 'iqskool'));
$tables = array_column(db_all("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name"), 't');
$partitioned = array_column(db_all('SELECT DISTINCT table_name AS t FROM information_schema.partitions WHERE table_schema = DATABASE() AND partition_name IS NOT NULL'), 't');
$q = fn (string $id): string => '`' . str_replace('`', '``', $id) . '`';
$user = fn (string $u): string => "'$u'@'$host'";

$out = ["-- IQSkool database accounts for schema $db, generated " . gmdate('Y-m-d H:i') . ' UTC by scripts/db-grants.php (' . count($tables) . ' tables).',
        '-- New accounts start locked. Then, with the password from the vault: ALTER USER ... IDENTIFIED BY ... ACCOUNT UNLOCK;', ''];
foreach (['iqs_app', 'iqs_migrator', 'iqs_report_ro'] as $u) {
    $out[] = "CREATE USER IF NOT EXISTS {$user($u)} REQUIRE SSL ACCOUNT LOCK;";
}
$out[] = '';
$out[] = "GRANT ALL PRIVILEGES ON {$q($db)}.* TO {$user('iqs_migrator')};";
foreach ($tables as $t) {
    $privs = in_array($t, APPEND_ONLY, true) ? 'SELECT, INSERT' : (in_array($t, READ_ONLY_FOR_APP, true) ? 'SELECT' : 'SELECT, INSERT, UPDATE, DELETE');
    if (in_array($t, $partitioned, true)) {
        $privs .= ', ALTER';
    }
    $out[] = "GRANT $privs ON {$q($db)}.{$q($t)} TO {$user('iqs_app')};";
    if (!in_array($t, SECRET_TABLES, true)) {
        $out[] = "GRANT SELECT ON {$q($db)}.{$q($t)} TO {$user('iqs_report_ro')};";
    }
}
$out[] = 'FLUSH PRIVILEGES;';
echo implode("\n", $out), "\n";
