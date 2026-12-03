<?php
/**
 * IQSkool — escrow job (cron nightly, e.g. 02:15 Lagos): release delivered classes whose dispute window has passed into
 * tutor payouts, close escrow holds whose term is over and refund the classes that were never delivered, end finished
 * mentoring subscriptions, and check transfers still in flight with Kuda. Safe to re-run.
 * Usage: php scripts/escrow-run.php · docs/billing.md §9e · docs/deployment.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$r = escrow_run();
$ended = mentoring_end_due();
$checked = 0;
if (payout_provider() === 'kuda') {
    foreach (payouts_in_flight() as $f) {
        $status = kuda_transfer_status((string) $f['transfer_ref']);
        if ($status !== 'pending') {
            $checked += payout_transfer_result((string) $f['transfer_ref'], $status);
        }
    }
}
echo "Escrow: {$r['released']} classes released, {$r['closed']} holds closed, " . format_money($r['refunded_minor']) . " refunded; $ended mentoring subscriptions ended; $checked transfers updated\n";
