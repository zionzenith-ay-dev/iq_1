<?php
/**
 * IQSkool — operations check, every 5 minutes from cron: late or failing jobs, failed payouts and webhooks, stuck
 * payments, failed queue jobs, low disk and error spikes. Problems are logged and emailed to OPS_ALERT_EMAIL (the same
 * problem at most once an hour).
 *
 * Usage:   php scripts/ops-check.php [--quiet] [--no-alert]
 * Exit:    0 all well · 1 problems found · 2 the check itself failed (database down: that is an alert too)
 * Spec:    config/ops.php · docs/observability.md · docs/security-qa-checklist.md SQ-O02
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$quiet = in_array('--quiet', $argv, true);
$alert = !in_array('--no-alert', $argv, true);
try {
    $problems = ops_problems();
} catch (Throwable $e) {
    $problems = [['check-failed', 'The operations check could not run: ' . $e->getMessage()]];
    if ($alert) {
        ops_alert($problems);
    }
    fwrite(STDERR, $problems[0][1] . "\n");
    exit(2);
}
if ($alert) {
    ops_alert($problems);
}
if (!$quiet || $problems !== []) {
    echo $problems === [] ? "All checks passed.\n" : implode("\n", array_map(fn ($p) => '✗ ' . $p[1], $problems)) . "\n";
}
exit($problems === [] ? 0 : 1);
