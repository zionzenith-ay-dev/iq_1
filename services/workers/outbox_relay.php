<?php
/**
 * IQSkool — outbox relay worker: delivers domain events from sys_outbox to their listeners (EVENT_LISTENERS in
 * includes/events_functions.php) and marks them published. At least once; listeners are idempotent.
 *
 * Usage:    php services/workers/outbox_relay.php [--once]
 * Runs:     continuously under Supervisor (services/supervisor/iqskool.conf); restarts hourly.
 * Step 0.3 · docs/events/README.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (in_array('--once', $argv ?? [], true)) {
    echo 'Relayed ' . events_relay(500) . " events\n";
    exit(0);
}
exit(worker_run('outbox_relay', fn (): int => events_relay(100)));
