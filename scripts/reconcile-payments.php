<?php
/**
 * IQSkool — daily payment reconciliation. Re-checks pending Paystack payments (missed webhooks, closed browser tabs),
 * then reports problems: paid invoices without a succeeded payment, unbalanced ledger transactions, paid lines that
 * were not fulfilled, failed webhook events.
 *
 * Usage:   php scripts/reconcile-payments.php [--days=7]
 * Exit:    0 all good · 2 problems found (listed, and logged for finance) · 1 error
 * Schedule: daily at 02:00 West Africa Time (docs/deployment.md §7). Safe to re-run.
 * Step 0.9 · docs/billing.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$opt = getopt('', ['days::']);
$days = max(1, min(60, (int) ($opt['days'] ?? 7)));
try {
    $r = billing_reconcile($days);
} catch (Throwable $e) {
    app_log('error', 'reconcile_failed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'reconciliation failed: ' . $e->getMessage() . "\n");
    exit(1);
}
echo "Pending payments checked: {$r['checked']} · confirmed: {$r['confirmed']} · failed: {$r['failed']}\n";
if ($r['problems'] === []) {
    echo "No problems found.\n";
    exit(0);
}
app_log('error', 'reconcile_problems', ['count' => count($r['problems']), 'problems' => array_slice($r['problems'], 0, 20)]);
foreach ($r['problems'] as $p) {
    echo "PROBLEM: $p\n";
}
exit(2);
