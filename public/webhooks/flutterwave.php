<?php
/**
 * IQSkool — Flutterwave webhook (POST /webhooks/flutterwave). Register this URL and a secret hash in the Flutterwave
 * dashboard. 1. Check the verif-hash header — reject otherwise. 2. Store the event once (bil_provider_events) and answer
 * 200 quickly. 3. For charge.completed, confirm the invoice by verifying the reference with Flutterwave's API (never the
 * body alone). Step 2.5 · docs/billing.md §6
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit;
}
$raw = (string) file_get_contents('php://input', false, null, 0, 100000);
if (!flutterwave_signature_valid((string) ($_SERVER['HTTP_VERIF_HASH'] ?? ''))) {
    app_log('warning', 'flutterwave_webhook_bad_signature');
    http_response_code(401);
    exit;
}
$event = json_decode($raw, true);
$reference = (string) ($event['data']['tx_ref'] ?? '');
$eventId = (string) (($event['event'] ?? 'unknown') . ':' . ($event['data']['id'] ?? $reference));
$new = billing_webhook_store('flutterwave', $eventId, $raw);
http_response_code(200);
echo 'ok';
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
if (!$new) {
    exit;
}
try {
    $outcome = ($event['event'] ?? '') === 'charge.completed' && $reference !== '' ? billing_confirm($reference) : 'ignored';
    billing_webhook_done('flutterwave', $eventId);
    app_log('info', 'flutterwave_webhook', ['event' => $event['event'] ?? '', 'outcome' => $outcome]);
} catch (Throwable $e) {
    billing_webhook_done('flutterwave', $eventId, $e->getMessage());
    app_log('error', 'flutterwave_webhook_failed', ['message' => $e->getMessage()]);
}
