<?php
/**
 * IQSkool — Paystack webhook (POST /webhooks/paystack). Register this URL in the Paystack dashboard.
 * 1. Verify x-paystack-signature (HMAC-SHA512 of the raw body with the secret key) — reject otherwise.
 * 2. Store the event once (bil_provider_events is unique on provider + event id) and answer 200 quickly.
 * 3. For charge.success, confirm the invoice by verifying the reference with Paystack's API (never the body alone).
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
$new = db_exec("INSERT IGNORE INTO bil_provider_events (id, provider, provider_event_id, payload) VALUES (?, 'paystack', ?, ?)", [uuid7(), $eventId, $raw]) > 0;
http_response_code(200);
echo 'ok';
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
if (!$new) {
    exit;   // already handled
}
try {
    $outcome = ($event['event'] ?? '') === 'charge.success' && $reference !== '' ? billing_confirm($reference) : 'ignored';
    db_exec("UPDATE bil_provider_events SET processed_at = CURRENT_TIMESTAMP(3) WHERE provider = 'paystack' AND provider_event_id = ?", [$eventId]);
    app_log('info', 'paystack_webhook', ['event' => $event['event'] ?? '', 'outcome' => $outcome]);
} catch (Throwable $e) {
    db_exec("UPDATE bil_provider_events SET error = ? WHERE provider = 'paystack' AND provider_event_id = ?", [mb_substr($e->getMessage(), 0, 500), $eventId]);
    app_log('error', 'paystack_webhook_failed', ['message' => $e->getMessage()]);
}
