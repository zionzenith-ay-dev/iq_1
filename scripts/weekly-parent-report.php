<?php
/**
 * IQSkool — weekly learning report: emails every parent or guardian who wants it (notification choice
 * weekly_report/email) one summary per child for the past 7 days. Sends at most once per guardian per ISO week.
 *
 * Usage:    php scripts/weekly-parent-report.php [--dry-run]
 * Exit:     0 done · 1 error
 * Schedule: Sundays 18:00 West Africa Time (docs/deployment.md §7). Safe to re-run.
 * Step 1.5 · includes/parent_functions.php parent_weekly_send_due()
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$dry = in_array('--dry-run', $argv ?? [], true);
try {
    $n = parent_weekly_send_due($dry);
    echo ($dry ? '[dry run] would send ' : 'Sent ') . "$n weekly report(s) for " . gm_week() . "\n";
    exit(0);
} catch (Throwable $e) {
    app_log('error', 'weekly_report_failed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'weekly report failed: ' . $e->getMessage() . "\n");
    exit(1);
}
