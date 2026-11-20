<?php
/**
 * IQSkool — Termii delivery reports (POST /webhooks/termii). Register this URL in the Termii dashboard.
 * 1. Verify X-Termii-Signature (HMAC-SHA512 of the raw body with TERMII_SECRET_KEY) — reject otherwise.
 * 2. Answer 200 quickly; each (message, status) is processed once. Failed deliveries are logged for on-call.
 * Nothing in a report is trusted to change an account. Step 0.7 · docs/integrations.md · config/messaging.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit;
}
$raw = (string) file_get_contents('php://input');
if (strlen($raw) > 65536 || !termii_signature_valid($raw, (string) ($_SERVER['HTTP_X_TERMII_SIGNATURE'] ?? ''))) {
    app_log('warning', 'termii_webhook_rejected');
    http_response_code(401);
    exit;
}
$event = json_decode($raw, true);
http_response_code(200);
echo 'ok';
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
try {
    sms_delivery_report(is_array($event) ? $event : []);
} catch (Throwable $e) {
    app_log('error', 'termii_webhook_failed', ['message' => $e->getMessage()]);
}
