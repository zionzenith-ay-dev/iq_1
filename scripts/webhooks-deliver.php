<?php
/**
 * IQSkool — outbound webhooks: queue deliveries for new outbox events that schools subscribed to, then send the ones
 * due (signed, pinned to the checked address, retried with back-off; subscriptions that keep failing are disabled).
 *
 * Usage:    php scripts/webhooks-deliver.php [--limit=100]
 * Exit:     0 done · 1 error
 * Schedule: every minute (docs/deployment.md §7). Safe to re-run; deliveries are unique per event and subscription.
 * Step 2.6 · includes/partner_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$limit = 100;
foreach ($argv ?? [] as $a) {
    if (preg_match('/^--limit=(\d+)$/', $a, $m)) {
        $limit = max(1, min(1000, (int) $m[1]));
    }
}
try {
    $queued = webhook_fanout();
    $r = webhook_deliver_due($limit);
    echo "Queued $queued; sent {$r['sent']}, delivered {$r['delivered']}, failed for good {$r['failed']}\n";
    exit(0);
} catch (Throwable $e) {
    app_log('error', 'webhooks_deliver_failed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'webhook delivery failed: ' . $e->getMessage() . "\n");
    exit(1);
}
