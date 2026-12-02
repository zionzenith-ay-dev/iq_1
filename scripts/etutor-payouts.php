<?php
/**
 * IQSkool — monthly eTutor payouts: pay educators for the direct eTutoring lessons they delivered in a month, and list
 * what is owed back to families for lessons not delivered (run on the 1st for the previous month; safe to re-run).
 * Usage: php scripts/etutor-payouts.php [YYYY-MM] · docs/billing.md §9d · docs/deployment.md DP-17
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$period = $argv[1] ?? (new DateTimeImmutable('first day of last month', etutor_tz()))->format('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
    fwrite(STDERR, "Usage: php scripts/etutor-payouts.php YYYY-MM\n");
    exit(2);
}
$r = etutor_run_payouts($period);
echo "eTutor payouts $period: {$r['places']} places, " . format_money($r['paid_minor']) . ' to educators, ' . format_money($r['owed_back_minor']) . " owed back to families\n";
