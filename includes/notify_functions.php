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
    $dir = storage_path('sms');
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

// --- in-app notification centre (/notifications) --------------------------------------------------------------------

const NOTIFY_PAGE_SIZE = 30;

/**
 * Put a notification in someone's notification centre. $recipientType 'user' (adult) or 'learner' (a child's profile;
 * never contains anything a child shouldn't see — callers pass child-safe text). $dedupeKey stops repeats (e.g. one
 * renewal reminder per plan period). Adults who switched the topic off for in-app don't get it.
 */
function notify_in_app(string $recipientType, string $recipientId, string $topic, string $title, string $body = '', ?string $link = null, ?string $dedupeKey = null): bool
{
    if (!in_array($recipientType, ['user', 'learner'], true) || $recipientId === '') {
        return false;
    }
    if ($recipientType === 'user' && isset(ACCOUNT_NOTIFY_TOPICS[$topic]) && ACCOUNT_NOTIFY_TOPICS[$topic][2]
        && (db_one("SELECT enabled FROM ntf_preferences WHERE user_id = ? AND topic = ? AND channel = 'in_app'", [$recipientId, $topic])['enabled'] ?? 1) == 0) {
        return false;
    }
    if ($dedupeKey !== null && db_one('SELECT 1 AS x FROM ntf_deliveries WHERE dedupe_key = ? AND recipient_id = ? LIMIT 1', [$dedupeKey, $recipientId]) !== null) {
        return false;
    }
    $link = $link !== null && preg_match('#^/[A-Za-z0-9/_\-?=&.%]*$#', $link) ? $link : null;
    db_exec("INSERT INTO ntf_deliveries (id, recipient_type, recipient_id, topic, channel, title, body, link, status, dedupe_key) VALUES (?, ?, ?, ?, 'in_app', ?, ?, ?, 'sent', ?)",
        [uuid7(), $recipientType, $recipientId, mb_substr($topic, 0, 30), mb_substr($title, 0, 160), mb_substr($body, 0, 500), $link, $dedupeKey]);
    return true;
}

/** Who the signed-in person is for notifications: [type, id]. Children read their learner profile's notifications. */
function notify_recipient(array $user): array
{
    return !empty($user['is_child']) && !empty($user['learner_id']) ? ['learner', (string) $user['learner_id']] : ['user', (string) $user['id']];
}

/** Notifications for the signed-in person, newest first (last 90 days). Filter: unread only. */
function notify_list(array $user, bool $unreadOnly = false, int $limit = NOTIFY_PAGE_SIZE): array
{
    [$type, $id] = notify_recipient($user);
    return db_all("SELECT id, created_at, topic, title, body, link, status, read_at FROM ntf_deliveries
                   WHERE recipient_type = ? AND recipient_id = ? AND channel = 'in_app' AND created_at > UTC_TIMESTAMP() - INTERVAL 90 DAY"
                   . ($unreadOnly ? ' AND read_at IS NULL' : '') . ' ORDER BY created_at DESC LIMIT ' . max(1, min(200, $limit)), [$type, $id]);   // sql: fixed fragment
}

function notify_unread_count(array $user): int
{
    [$type, $id] = notify_recipient($user);
    return (int) (db_one("SELECT COUNT(*) AS n FROM ntf_deliveries WHERE recipient_type = ? AND recipient_id = ? AND channel = 'in_app' AND read_at IS NULL
                          AND created_at > UTC_TIMESTAMP() - INTERVAL 90 DAY", [$type, $id])['n'] ?? 0);
}

/** Mark one notification (or all, when $id is null) as read. Only the recipient's own. Returns how many changed. */
function notify_mark_read(array $user, ?string $id = null): int
{
    [$type, $rid] = notify_recipient($user);
    return $id === null
        ? db_exec("UPDATE ntf_deliveries SET read_at = UTC_TIMESTAMP(3), status = 'read' WHERE recipient_type = ? AND recipient_id = ? AND channel = 'in_app' AND read_at IS NULL", [$type, $rid])
        : db_exec("UPDATE ntf_deliveries SET read_at = UTC_TIMESTAMP(3), status = 'read' WHERE id = ? AND recipient_type = ? AND recipient_id = ? AND channel = 'in_app' AND read_at IS NULL", [$id, $type, $rid]);
}

/** Remove in-app notifications older than $days (retention job). Returns how many were removed. */
function retention_purge_notifications(int $days = 180): int
{
    return db_exec('DELETE FROM ntf_deliveries WHERE created_at < UTC_TIMESTAMP() - INTERVAL ? DAY', [max(30, $days)]);
}

/**
 * A message template for a topic and channel (ntf_templates, seeded by database/seeds/reference/notification_templates.sql)
 * with {placeholders} filled from $vars. Null when there is no active template.
 * @return array{title:string, body:string, provider_template:?string}|null
 */
function notify_template(string $topic, string $channel, array $vars = [], string $locale = 'en'): ?array
{
    $row = db_one('SELECT title, body, provider_template FROM ntf_templates WHERE topic = ? AND channel = ? AND locale = ? AND active = 1', [$topic, $channel, $locale]);
    if ($row === null) {
        return null;
    }
    $fill = static fn (string $s): string => (string) preg_replace_callback('/\{([a-z_]+)\}/', static fn ($m) => array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0], $s);
    return ['title' => $fill((string) $row['title']), 'body' => $fill((string) $row['body']), 'provider_template' => $row['provider_template']];
}

// --- WhatsApp (Meta Cloud API) webhook ------------------------------------------------------------------------------

/** Is a webhook body really from Meta? X-Hub-Signature-256 = "sha256=" + HMAC-SHA256(raw body, app secret). */
function whatsapp_signature_valid(string $rawBody, string $header): bool
{
    $secret = (string) config('messaging.whatsapp.app_secret');
    return $secret !== '' && str_starts_with($header, 'sha256=')
        && hash_equals(hash_hmac('sha256', $rawBody, $secret), substr($header, 7));
}

/**
 * Process one webhook payload: delivery statuses are logged once each (sys_inbox_dedup); a reply of STOP, UNSUBSCRIBE
 * or "STOP ALL" from a number on an account turns WhatsApp off for every topic of that account. Nothing else in a
 * message changes an account. Returns counts. @return array{statuses:int, stops:int, duplicates:int}
 */
function whatsapp_webhook(array $payload): array
{
    $out = ['statuses' => 0, 'stops' => 0, 'duplicates' => 0];
    foreach ((array) ($payload['entry'] ?? []) as $entry) {
        foreach ((array) ($entry['changes'] ?? []) as $change) {
            $value = (array) ($change['value'] ?? []);
            foreach ((array) ($value['statuses'] ?? []) as $st) {
                $key = substr(hash('sha256', 'wa|' . ($st['id'] ?? '') . '|' . ($st['status'] ?? '')), 0, 32);
                $eventId = substr($key, 0, 8) . '-' . substr($key, 8, 4) . '-5' . substr($key, 13, 3) . '-8' . substr($key, 17, 3) . '-' . substr($key, 20, 12);
                if (db_exec("INSERT IGNORE INTO sys_inbox_dedup (consumer, event_id) VALUES ('whatsapp_status', ?)", [$eventId]) === 0) {
                    $out['duplicates']++;
                    continue;
                }
                $status = strtolower((string) ($st['status'] ?? ''));
                app_log($status === 'failed' ? 'warning' : 'info', 'whatsapp_' . preg_replace('/[^a-z]/', '', $status), ['code' => (string) ($st['errors'][0]['code'] ?? '')]);
                $out['statuses']++;
            }
            foreach ((array) ($value['messages'] ?? []) as $msg) {
                $text = strtoupper(trim((string) ($msg['text']['body'] ?? '')));
                if (!in_array($text, ['STOP', 'UNSUBSCRIBE', 'STOP ALL'], true)) {
                    continue;
                }
                $e164 = phone_normalise('+' . preg_replace('/\D/', '', (string) ($msg['from'] ?? '')));
                $user = $e164 ? db_one('SELECT id FROM acc_users WHERE phone_hash = ?', [phone_hash($e164)]) : null;
                if ($user !== null) {
                    foreach (array_keys(ACCOUNT_NOTIFY_TOPICS) as $topic) {
                        db_exec("INSERT INTO ntf_preferences (user_id, topic, channel, enabled) VALUES (?, ?, 'whatsapp', 0) ON DUPLICATE KEY UPDATE enabled = 0", [$user['id'], $topic]);
                    }
                    audit('notify.whatsapp_stopped', 'user', (string) $user['id'], 'user', (string) $user['id']);
                    $out['stops']++;
                }
            }
        }
    }
    return $out;
}

/**
 * Send queued email and SMS deliveries (ntf_deliveries with status "queued"), oldest first: email to the user's
 * address, SMS to their verified phone. A delivery that cannot be sent is marked failed and recorded in
 * sys_jobs_failed; in-app copies are untouched. @return array{sent:int, failed:int}
 */
function notify_send_queued(int $limit = 100): array
{
    $out = ['sent' => 0, 'failed' => 0];
    foreach (db_all("SELECT id, created_at, recipient_type, recipient_id, channel, title, body, link FROM ntf_deliveries
                     WHERE status = 'queued' AND channel IN ('email', 'sms') AND created_at > UTC_TIMESTAMP(3) - INTERVAL 2 DAY
                     ORDER BY created_at LIMIT " . max(1, min(500, $limit))) as $d) {
        $user = $d['recipient_type'] === 'user' ? auth_find_user((string) $d['recipient_id']) : null;
        $link = $d['link'] ? url((string) $d['link']) : null;
        $ok = false;
        if ($user !== null && $d['channel'] === 'email') {
            $ok = mail_send((string) $user['email'], (string) $d['title'], trim($d['body'] . ($link ? "\n\n$link" : '')) . "\n\n— IQSkool",
                mail_html_layout((string) $d['title'], array_filter([(string) $d['body']]), $link, $link ? t('common.open') : null));
        } elseif ($user !== null && $d['channel'] === 'sms' && ($phone = auth_phone_of((string) $user['id'])) !== null) {
            $ok = sms_send($phone, mb_substr($d['title'] . ($link ? " $link" : ''), 0, 300));
        }
        db_exec('UPDATE ntf_deliveries SET status = ? WHERE id = ? AND created_at = ?', [$ok ? 'sent' : 'failed', $d['id'], $d['created_at']]);
        if (!$ok) {
            db_exec("INSERT INTO sys_jobs_failed (id, queue, payload, error) VALUES (?, 'notifications', ?, ?)",
                [uuid7(), json_encode(['delivery' => $d['id'], 'channel' => $d['channel']]), $user === null ? 'no recipient' : 'send failed']);
        }
        $out[$ok ? 'sent' : 'failed']++;
    }
    return $out;
}
