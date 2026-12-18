<?php
/**
 * IQSkool — renewal reminders for prepaid plans. Plans never renew automatically (ADR-020): this emails the buyer
 * 14 and 3 days before a plan period ends, once each, unless they switched reminders off or already extended.
 *
 * Usage:   php scripts/renewals.php [--now="2026-12-01 08:00:00"]   (--now: UTC, for testing)
 * Exit:    0 done (prints how many emails were sent) · 1 error
 * Schedule: hourly (docs/deployment.md §7). Each reminder is sent once, so re-runs are safe.
 * Step 0.9 · docs/billing.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$opt = getopt('', ['now::']);
$now = isset($opt['now']) && preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', (string) $opt['now']) ? (string) $opt['now'] : null;
try {
    $sent = billing_send_renewal_reminders($now);
    echo "Renewal reminders sent: $sent\n";
    exit(0);
} catch (Throwable $e) {
    app_log('error', 'renewals_failed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'renewals failed: ' . $e->getMessage() . "\n");
    exit(1);
}
