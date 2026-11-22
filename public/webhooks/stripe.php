<?php
/**
 * IQSkool — Stripe webhook (POST /webhooks/stripe). Register this URL in the Stripe dashboard with the events
 * checkout.session.completed and payment_intent.payment_failed. 1. Check Stripe-Signature (HMAC-SHA256 of
 * "timestamp.body", 5-minute tolerance) — reject otherwise. 2. Store the event once and answer 200. 3. Confirm the
 * invoice by verifying the PaymentIntent with Stripe's API. Step 3.5 · docs/billing.md §6
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit;
}
$raw = (string) file_get_contents('php://input', false, null, 0, 200000);
if (!stripe_signature_valid($raw, (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? ''))) {
    app_log('warning', 'stripe_webhook_bad_signature');
    http_response_code(401);
    exit;
}
$event = json_decode($raw, true);
$type = (string) ($event['type'] ?? '');
$obj = $event['data']['object'] ?? [];
$reference = (string) ($obj['metadata']['reference'] ?? $obj['client_reference_id'] ?? '');
$eventId = (string) ($event['id'] ?? ($type . ':' . $reference));
$new = billing_webhook_store('stripe', $eventId, $raw);
http_response_code(200);
echo 'ok';
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
if (!$new) {
    exit;
}
try {
    $outcome = in_array($type, ['checkout.session.completed', 'payment_intent.succeeded', 'payment_intent.payment_failed'], true) && $reference !== '' ? billing_confirm($reference) : 'ignored';
    billing_webhook_done('stripe', $eventId);
    app_log('info', 'stripe_webhook', ['event' => $type, 'outcome' => $outcome]);
} catch (Throwable $e) {
    billing_webhook_done('stripe', $eventId, $e->getMessage());
    app_log('error', 'stripe_webhook_failed', ['message' => $e->getMessage()]);
}
