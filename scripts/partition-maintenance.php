<?php
/**
 * IQSkool — keep the partitioned tables ready for the months ahead: for each table, split the catch-all partition
 * (pmax) so a named partition exists for every period up to the horizon. Nothing is dropped: retention deletes rows
 * (scripts/retention-cleanup.php), the audit log is kept 7 years. Prints each table's partitions and row estimates.
 *
 * Usage:    php scripts/partition-maintenance.php [--dry-run]
 * Exit:     0 done · 1 error
 * Schedule: monthly, the 1st at 01:00 West Africa Time (docs/deployment.md §7). Safe to re-run.
 * Step 1.2 · docs/runbooks/open-partitions.md · docs/DATABASE.md (partitioned tables)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

/** table => [column, granularity (month|half|year), periods to keep open ahead]. */
const PARTITIONED = [
    'ntf_deliveries' => ['created_at', 'month', 4],
    'an_learning_events' => ['event_time', 'half', 2],
    'aud_audit_log' => ['at', 'year', 2],
    'ai_usage' => ['created_at', 'month', 3],
];

/** Start of the period containing $d. */
function period_start(DateTimeImmutable $d, string $g): DateTimeImmutable
{
    $y = (int) $d->format('Y');
    $m = (int) $d->format('n');
    return match ($g) {
        'month' => $d->setDate($y, $m, 1)->setTime(0, 0),
        'half' => $d->setDate($y, $m <= 6 ? 1 : 7, 1)->setTime(0, 0),
        default => $d->setDate($y, 1, 1)->setTime(0, 0),
    };
}

function period_next(DateTimeImmutable $d, string $g): DateTimeImmutable
{
    return $d->modify(match ($g) {
        'month' => '+1 month', 'half' => '+6 months', default => '+1 year'
    });
}

function period_name(DateTimeImmutable $start, string $g): string
{
    return match ($g) {
        'month' => 'p' . $start->format('Y_m'),
        'half' => 'p' . $start->format('Y') . '_h' . ((int) $start->format('n') <= 6 ? 1 : 2),
        default => 'p' . $start->format('Y'),
    };
}

$dry = in_array('--dry-run', $argv ?? [], true);
$utc = new DateTimeZone('UTC');
try {
    foreach (PARTITIONED as $table => [$column, $g, $ahead]) {
        $parts = db_all('SELECT PARTITION_NAME AS name, PARTITION_DESCRIPTION AS bound, TABLE_ROWS AS est FROM information_schema.PARTITIONS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND PARTITION_NAME IS NOT NULL ORDER BY PARTITION_ORDINAL_POSITION', [$table]);
        if ($parts === [] || end($parts)['name'] !== 'pmax') {
            echo "$table: not partitioned with a pmax partition — skipped\n";
            continue;
        }
        $bounds = array_filter(array_map(static fn ($p) => trim((string) $p['bound'], "'"), $parts), static fn ($b) => $b !== 'MAXVALUE');
        $last = $bounds === [] ? period_start(new DateTimeImmutable('now', $utc), $g) : new DateTimeImmutable(max($bounds), $utc);
        $horizon = period_start(new DateTimeImmutable('now', $utc), $g);
        for ($i = 0; $i <= $ahead; $i++) {
            $horizon = period_next($horizon, $g);
        }
        $new = [];
        for ($start = $last; $start < $horizon; $start = period_next($start, $g)) {
            $new[] = sprintf("PARTITION %s VALUES LESS THAN ('%s')", period_name($start, $g), period_next($start, $g)->format('Y-m-d'));
        }
        printf("%s: %d partitions (%s), about %d rows%s\n", $table, count($parts), implode(', ', array_column($parts, 'name')),
            array_sum(array_column($parts, 'est')), $new === [] ? '; open to ' . $last->format('Y-m-d') : '');
        if ($new === []) {
            continue;
        }
        // sql: fixed fragment (table and partition names come from the PARTITIONED constant and dates, never from input)
        $sql = "ALTER TABLE `$table` REORGANIZE PARTITION pmax INTO (" . implode(', ', $new) . ', PARTITION pmax VALUES LESS THAN (MAXVALUE))';
        echo ($dry ? '  [dry run] ' : '  ') . 'adding ' . count($new) . ' partition(s) up to ' . $horizon->format('Y-m-d') . "\n";
        if (!$dry) {
            db_exec($sql);
        }
    }
    exit(0);
} catch (Throwable $e) {
    app_log('error', 'partition_maintenance_failed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'partition maintenance failed: ' . $e->getMessage() . "\n");
    exit(1);
}
