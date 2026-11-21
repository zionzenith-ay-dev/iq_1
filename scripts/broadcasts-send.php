<?php
/**
 * IQSkool — send scheduled broadcasts that are due (each recipient gets one in-app notification).
 *
 * Usage:   php scripts/broadcasts-send.php
 * Exit:    0 done · 1 error
 * Schedule: every 5 minutes (docs/deployment.md §7). Safe to re-run: each recipient is notified once per broadcast.
 * Step L.1
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

try {
    echo 'Broadcasts sent: ' . admin_broadcasts_send_due() . "\n";
    exit(0);
} catch (Throwable $e) {
    app_log('error', 'broadcasts_send_failed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'broadcasts failed: ' . $e->getMessage() . "\n");
    exit(1);
}
