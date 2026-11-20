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

/** Termii signs delivery reports with HMAC-SHA512 of the raw body using the account's secret key (X-Termii-Signature). */
function termii_signature_valid(string $rawBody, string $signature): bool
{
    $secret = (string) config('messaging.sms.termii.webhook_secret');
    return $secret !== '' && $signature !== '' && hash_equals(hash_hmac('sha512', $rawBody, $secret), strtolower(trim($signature)));
}

/**
 * Handle one SMS delivery report. Each (message, status) pair is processed once (sys_inbox_dedup). Failed deliveries
 * are logged as warnings (masked number) so on-call can see when one-time codes stop reaching people.
 * @return string delivered | failed | pending | duplicate | ignored
 */
function sms_delivery_report(array $event): string
{
    $messageId = (string) ($event['message_id'] ?? $event['id'] ?? '');
    $status = strtolower(trim((string) ($event['status'] ?? '')));
    if ($messageId === '' || $status === '') {
        return 'ignored';
    }
    $h = sha1('termii|' . $messageId . '|' . $status);
    $eventId = substr($h, 0, 8) . '-' . substr($h, 8, 4) . '-5' . substr($h, 13, 3) . '-8' . substr($h, 17, 3) . '-' . substr($h, 20, 12);
    if (db_exec("INSERT IGNORE INTO sys_inbox_dedup (consumer, event_id) VALUES ('termii_dlr', ?)", [$eventId]) === 0) {
        return 'duplicate';
    }
    $to = (string) ($event['receiver'] ?? '');
    $masked = $to !== '' ? substr($to, 0, 6) . '…' : '';
    $outcome = match (true) {
        str_contains($status, 'deliver') => 'delivered',
        str_contains($status, 'fail') || str_contains($status, 'reject') || str_contains($status, 'dnd') || str_contains($status, 'expire') => 'failed',
        default => 'pending',
    };
    app_log($outcome === 'failed' ? 'warning' : 'info', 'sms_delivery_' . $outcome, ['provider' => 'termii', 'status' => mb_substr($status, 0, 40), 'to' => $masked]);
    return $outcome;
}
