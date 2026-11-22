<?php
/**
 * IQSkool — affiliate postback (POST /webhooks/affiliate-postback?partner=<id>). Partners report a conversion as JSON:
 * {"partner_ref", "sale_minor", "currency", "status", "subid" (our click token), "commission_minor"?}, signed with
 * HMAC-SHA256 of the raw body using the shared secret, hex, in X-IQS-Signature. Stored once (bil_provider_events,
 * provider "affiliate"), then recorded idempotently on partner + partner_ref. Step 2.7 · docs/resource-hub.md §4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit;
}
$raw = (string) file_get_contents('php://input', false, null, 0, 20000);
if (!aff_postback_signature_valid($raw, (string) ($_SERVER['HTTP_X_IQS_SIGNATURE'] ?? ''))) {
    app_log('warning', 'affiliate_postback_bad_signature');
    http_response_code(401);
    exit;
}
$partnerId = (string) ($_GET['partner'] ?? '');
$body = json_decode($raw, true);
$partner = preg_match('/^[0-9a-f-]{36}$/', $partnerId) ? aff_partner($partnerId) : null;
if ($partner === null || !is_array($body)) {
    http_response_code(422);
    echo 'unknown partner or bad body';
    exit;
}
$eventId = $partnerId . ':' . substr(hash('sha256', (string) ($body['partner_ref'] ?? '') . '|' . (string) ($body['status'] ?? 'pending')), 0, 40);
$new = billing_webhook_store('affiliate', $eventId, $raw);
if ($new) {
    try {
        $result = aff_conversion_record($partnerId, ['partner_ref' => (string) ($body['partner_ref'] ?? ''), 'sale_minor' => (int) ($body['sale_minor'] ?? -1),
            'currency' => (string) ($body['currency'] ?? 'NGN'), 'status' => (string) ($body['status'] ?? 'pending'), 'click_token' => (string) ($body['subid'] ?? ''),
            'commission_minor' => $body['commission_minor'] ?? '']);
        billing_webhook_done('affiliate', $eventId, $result === 'skipped' ? 'skipped' : null);
    } catch (Throwable $e) {
        billing_webhook_done('affiliate', $eventId, $e->getMessage());
    }
}
http_response_code(200);
echo 'ok';
