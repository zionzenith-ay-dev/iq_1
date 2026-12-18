<?php
/**
 * IQSkool — WhatsApp Business webhook (/webhooks/whatsapp), Meta Cloud API.
 * GET: Meta's one-time check — answers hub.challenge when hub.verify_token matches WHATSAPP_VERIFY_TOKEN.
 * POST: verify X-Hub-Signature-256 (HMAC-SHA256 with WHATSAPP_APP_SECRET), answer 200 quickly, then log delivery
 * statuses once each and honour STOP replies (WhatsApp off for that account). Step 1.5 · docs/integrations.md ·
 * config/messaging.php · includes/notify_functions.php whatsapp_webhook()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET') {
    $token = (string) config('messaging.whatsapp.verify_token');
    if ($token !== '' && ($_GET['hub_mode'] ?? '') === 'subscribe' && hash_equals($token, (string) ($_GET['hub_verify_token'] ?? ''))) {
        header('Content-Type: text/plain');
        echo preg_replace('/[^0-9A-Za-z_-]/', '', (string) ($_GET['hub_challenge'] ?? ''));
        exit;
    }
    http_response_code(403);
    exit;
}
if ($method !== 'POST') {
    http_response_code(405);
    exit;
}
$raw = (string) file_get_contents('php://input');
if (strlen($raw) > 262144 || !whatsapp_signature_valid($raw, (string) ($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? ''))) {
    app_log('warning', 'whatsapp_webhook_rejected');
    http_response_code(401);
    exit;
}
$payload = json_decode($raw, true);
http_response_code(200);
echo 'ok';
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
try {
    whatsapp_webhook(is_array($payload) ? $payload : []);
} catch (Throwable $e) {
    app_log('error', 'whatsapp_webhook_failed', ['message' => $e->getMessage()]);
}
