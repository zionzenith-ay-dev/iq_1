<?php
/**
 * IQSkool — notifications sender worker: sends queued email and SMS deliveries (ntf_deliveries status "queued").
 * Failed sends are marked failed and listed in sys_jobs_failed for support.
 *
 * Usage:    php services/workers/notifications_sender.php [--once]
 * Runs:     continuously under Supervisor (services/supervisor/iqskool.conf); restarts hourly.
 * Step 0.9 · includes/notify_functions.php notify_send_queued()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (in_array('--once', $argv ?? [], true)) {
    $r = notify_send_queued(500);
    echo "Sent {$r['sent']}, failed {$r['failed']}\n";
    exit(0);
}
exit(worker_run('notifications_sender', function (): int {
    $r = notify_send_queued(50);
    return $r['sent'] + $r['failed'];
}));
