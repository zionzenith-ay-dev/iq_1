<?php
/**
 * IQSkool — calculate tutor-subject royalties for a month (run on the 1st for the previous month; safe to re-run).
 * Usage: php scripts/royalties-run.php [YYYY-MM]
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$period = $argv[1] ?? gmdate('Y-m', strtotime('first day of last month'));
if (!preg_match('/^\d{4}-\d{2}$/', $period)) {
    fwrite(STDERR, "Usage: php scripts/royalties-run.php YYYY-MM\n");
    exit(2);
}
$r = market_run_royalties($period);
echo "Royalties $period: {$r['lines']} subjects, " . format_money($r['total_minor']) . "\n";
