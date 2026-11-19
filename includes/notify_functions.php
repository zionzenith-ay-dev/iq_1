<?php
/**
 * IQSkool — outbound messages other than email. SMS now (one-time codes); WhatsApp and push arrive with step 1.4.
 * Drivers: "log" (storage/sms/*.txt, read with php scripts/dev/sms-last.php) and "termii" (Nigeria).
 * Never send anything directly to a learner under 13 (SG-06): callers only pass adults' verified numbers.
 * Spec: config/messaging.php · docs/integrations.md
 */
declare(strict_types=1);

/** Send one SMS to an E.164 number (+234…). Returns true when the driver accepted it. */
function sms_send(string $e164, string $text): bool
{
    $driver = (string) config('messaging.sms.driver', 'log');
    if ($driver === 'termii') {
        $c = (array) config('messaging.sms.termii');
        if (($c['api_key'] ?? '') === '') {
            app_log('error', 'sms_not_configured');
            return false;
        }
        $ch = curl_init((string) $c['url']);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['to' => ltrim($e164, '+'), 'from' => $c['sender_id'], 'sms' => $text, 'type' => 'plain',
                                               'channel' => $c['channel'], 'api_key' => $c['api_key']])]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $ok = $code >= 200 && $code < 300;
        app_log($ok ? 'info' : 'error', $ok ? 'sms_sent' : 'sms_failed', ['provider' => 'termii', 'status' => $code, 'to' => substr($e164, 0, 6) . '…']);
        return $ok && is_string($body);
    }
    $dir = IQS_ROOT . '/storage/sms';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $file = $dir . '/' . sprintf('%.6f', microtime(true)) . '-' . substr(hash('sha256', $e164), 0, 8) . '.txt';
    return @file_put_contents($file, "To: $e164\nDate: " . gmdate('c') . "\n\n$text\n") !== false;
}
