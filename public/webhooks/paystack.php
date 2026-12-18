<?php
/**
 * IQSkool — Paystack webhook (POST /webhooks/paystack). Register this URL in the Paystack dashboard.
 * 1. Verify x-paystack-signature (HMAC-SHA512 of the raw body with the secret key) — reject otherwise.
 * 2. Store the event once (bil_provider_events is unique on provider + event id) and answer 200 quickly.
 * 3. For charge.success, confirm the invoice by verifying the reference with Paystack's API (never the body alone).
 * 4. transfer.success / transfer.failed / transfer.reversed settle educator payouts sent from the balance (our reference).
 * Step 0.9 · docs/billing.md §6
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit;
}
$raw = (string) file_get_contents('php://input');
if (!paystack_signature_valid($raw, (string) ($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? ''))) {
    app_log('warning', 'paystack_webhook_bad_signature');
    http_response_code(401);
    exit;
}
$event = json_decode($raw, true);
$reference = (string) ($event['data']['reference'] ?? '');
$eventId = (string) (($event['event'] ?? 'unknown') . ':' . ($event['data']['id'] ?? $reference));
$new = billing_webhook_store('paystack', $eventId, $raw);
http_response_code(200);
echo 'ok';
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
if (!$new) {
    exit;   // already handled
}
try {
    $type = (string) ($event['event'] ?? '');
    if ($type === 'charge.success' && $reference !== '') {
        $outcome = billing_confirm($reference);
    } elseif (in_array($type, ['transfer.success', 'transfer.failed', 'transfer.reversed'], true) && $reference !== '') {
        $outcome = 'payouts:' . payout_transfer_result($reference, substr($type, 9), is_string($event['data']['reason'] ?? null) ? $event['data']['reason'] : '');
    } else {
        $outcome = 'ignored';
    }
    billing_webhook_done('paystack', $eventId);
    app_log('info', 'paystack_webhook', ['event' => $event['event'] ?? '', 'outcome' => $outcome]);
} catch (Throwable $e) {
    billing_webhook_done('paystack', $eventId, $e->getMessage());
    app_log('error', 'paystack_webhook_failed', ['message' => $e->getMessage()]);
}
