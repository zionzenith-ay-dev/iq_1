<?php
/**
 * IQSkool — partner integrations (steps 2.6 and 3.5): outbound signed webhooks for schools (subscribe an HTTPS URL to
 * event types; deliveries are queued from the event outbox, signed, retried with back-off) and OneRoster 1.1 CSV
 * exports of a school's orgs, classes, users and enrolments. Webhook URLs must be public HTTPS hosts: private, loopback
 * and reserved addresses are refused when subscribing and again at each delivery, and the connection is pinned to the
 * address that was checked (no DNS rebinding). Payloads carry ids, never names or contact details.
 * Spec: docs/API.md (webhooks) · docs/a0_dev.md steps 2.6, 3.5 · docs/privacy-engineering.md
 */
declare(strict_types=1);

/** Event types a school can subscribe to (all are emitted with the school's org id). */
const WEBHOOK_EVENTS = ['class.created', 'learner.added', 'assignment.created', 'invoice.issued', 'payment.succeeded', 'cpd.completed'];
const WEBHOOK_MAX_PER_ORG = 5;
const WEBHOOK_MAX_ATTEMPTS = 6;
/** Minutes to wait after attempt n (1-based) fails. */
const WEBHOOK_BACKOFF_MIN = [1, 5, 30, 120, 720];
const WEBHOOK_DISABLE_AFTER = 20;

/** The signing secret of a subscription (derived, never stored; shown to the school admin on request). */
function webhook_secret(string $subscriptionId): string
{
    return 'whsec_' . substr(hash_hmac('sha256', $subscriptionId, auth_secret_key() . '|webhooks'), 0, 40);
}

/** Signature header value: "t=<unix>,v1=<hex HMAC-SHA256 of t.body>". */
function webhook_signature(string $subscriptionId, string $body, int $ts): string
{
    return 't=' . $ts . ',v1=' . hash_hmac('sha256', $ts . '.' . $body, webhook_secret($subscriptionId));
}

/**
 * Check a webhook URL: https, port 443, a host name that resolves only to public addresses. Returns the address to
 * connect to, or null when the URL is not allowed.
 */
function webhook_url_target(string $url): ?string
{
    $p = parse_url($url);
    if (!is_array($p) || ($p['scheme'] ?? '') !== 'https' || empty($p['host']) || isset($p['user']) || isset($p['pass']) || (isset($p['port']) && (int) $p['port'] !== 443)) {
        return null;
    }
    $host = strtolower((string) $p['host']);
    if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) || !str_contains($host, '.') || preg_match('/\.(local|internal|localhost)$/', $host)) {
        return null;   // a name is required (no raw addresses, no single-label or local names)
    }
    $ips = array_merge(array_column(@dns_get_record($host, DNS_A) ?: [], 'ip'), array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'));
    if ($ips === []) {
        return null;
    }
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }
    }
    return $ips[0];
}

/** A school's webhook subscriptions with delivery counts (last 7 days). */
function webhook_subscriptions(string $orgId): array
{
    $rows = db_all("SELECT s.*, (SELECT COUNT(*) FROM sys_webhook_deliveries d WHERE d.subscription_id = s.id AND d.status = 'delivered' AND d.created_at > UTC_TIMESTAMP(3) - INTERVAL 7 DAY) AS delivered_7d,
                    (SELECT COUNT(*) FROM sys_webhook_deliveries d WHERE d.subscription_id = s.id AND d.status = 'failed' AND d.created_at > UTC_TIMESTAMP(3) - INTERVAL 7 DAY) AS failed_7d
                    FROM sys_webhook_subscriptions s WHERE s.org_id = ? ORDER BY s.created_at", [$orgId]);
    foreach ($rows as &$r) {
        $r['events'] = json_decode((string) $r['events'], true) ?: [];
    }
    unset($r);
    return $rows;
}

/**
 * Subscribe a URL to events for a school the user administers. $resolve lets tests skip DNS.
 * @return array{ok:bool, error?:string, id?:string, secret?:string}
 */
function webhook_subscribe(array $user, string $orgId, string $url, array $events, ?callable $resolve = null): array
{
    if (school_for_admin($user, $orgId) === null) {
        return ['ok' => false, 'error' => t('school.no_org')];
    }
    $url = trim($url);
    $events = array_values(array_intersect(WEBHOOK_EVENTS, $events));
    if (mb_strlen($url) > 500 || ($resolve ?? 'webhook_url_target')($url) === null) {
        return ['ok' => false, 'error' => t('school.wh_err_url')];
    }
    if ($events === []) {
        return ['ok' => false, 'error' => t('school.wh_err_events')];
    }
    if (count(webhook_subscriptions($orgId)) >= WEBHOOK_MAX_PER_ORG) {
        return ['ok' => false, 'error' => t('school.wh_err_max', ['n' => WEBHOOK_MAX_PER_ORG])];
    }
    $id = uuid7();
    db_exec('INSERT INTO sys_webhook_subscriptions (id, org_id, created_by, url, events) VALUES (?, ?, ?, ?, ?)', [$id, $orgId, $user['id'], $url, json_encode($events)]);
    audit('partner.webhook_subscribed', 'user', $user['id'], 'webhook', $id, ['events' => $events], $orgId);
    return ['ok' => true, 'id' => $id, 'secret' => webhook_secret($id)];
}

/** Pause, resume (also re-enables a disabled one) or delete a subscription. */
function webhook_update(array $user, string $orgId, string $id, string $action): bool
{
    if (school_for_admin($user, $orgId) === null || db_one('SELECT id FROM sys_webhook_subscriptions WHERE id = ? AND org_id = ?', [$id, $orgId]) === null) {
        return false;
    }
    match ($action) {
        'pause' => db_exec("UPDATE sys_webhook_subscriptions SET status = 'paused' WHERE id = ?", [$id]),
        'resume' => db_exec("UPDATE sys_webhook_subscriptions SET status = 'active', failures = 0 WHERE id = ?", [$id]),
        'delete' => db_exec('DELETE FROM sys_webhook_subscriptions WHERE id = ?', [$id]),
        default => 0,
    };
    audit('partner.webhook_' . $action, 'user', $user['id'], 'webhook', $id, [], $orgId);
    return in_array($action, ['pause', 'resume', 'delete'], true);
}

/** Queue deliveries for outbox events (last 3 days, after each subscription started) that match. Returns how many. */
function webhook_fanout(int $limit = 500): int
{
    $n = 0;
    foreach (db_all("SELECT id, org_id, events, created_at FROM sys_webhook_subscriptions WHERE status = 'active'") as $s) {
        $types = json_decode((string) $s['events'], true) ?: [];
        if ($types === []) {
            continue;
        }
        $in = implode(',', array_fill(0, count($types), '?'));
        // sql: fixed fragment ($in is only "?" placeholders)
        $events = db_all("SELECT o.id, o.event_type, o.event_version, o.aggregate_type, o.aggregate_id, o.payload, o.occurred_at FROM sys_outbox o
                          WHERE o.org_id = ? AND o.event_type IN ($in) AND o.occurred_at >= ? AND o.occurred_at > UTC_TIMESTAMP(3) - INTERVAL 3 DAY
                          AND NOT EXISTS (SELECT 1 FROM sys_webhook_deliveries d WHERE d.subscription_id = ? AND d.event_id = o.id) ORDER BY o.occurred_at LIMIT " . max(1, $limit),
            [$s['org_id'], ...$types, $s['created_at'], $s['id']]);
        foreach ($events as $e) {
            $payload = ['id' => $e['id'], 'type' => $e['event_type'], 'version' => (int) $e['event_version'], 'created_at' => gmdate('c', (int) strtotime((string) $e['occurred_at'] . ' UTC')),
                        'org_id' => $s['org_id'], 'object' => ['type' => $e['aggregate_type'], 'id' => $e['aggregate_id']], 'data' => json_decode((string) $e['payload'], true) ?: []];
            $n += db_exec('INSERT IGNORE INTO sys_webhook_deliveries (id, subscription_id, event_id, event_type, payload) VALUES (?, ?, ?, ?, ?)',
                [uuid7(), $s['id'], $e['id'], $e['event_type'], json_encode($payload, JSON_UNESCAPED_UNICODE)]);
        }
    }
    return $n;
}

/**
 * Send due deliveries. $send(url, ip, headers, body) returns the HTTP status (tests pass a fake; the default uses curl
 * pinned to the checked address). @return array{sent:int, delivered:int, failed:int}
 */
function webhook_deliver_due(int $limit = 100, ?callable $send = null, ?callable $resolve = null): array
{
    $send ??= 'webhook_http_post';
    $resolve ??= 'webhook_url_target';
    $out = ['sent' => 0, 'delivered' => 0, 'failed' => 0];
    $due = db_all("SELECT d.*, s.url, s.failures FROM sys_webhook_deliveries d JOIN sys_webhook_subscriptions s ON s.id = d.subscription_id
                   WHERE d.status = 'pending' AND d.next_attempt_at <= UTC_TIMESTAMP(3) AND s.status = 'active' ORDER BY d.next_attempt_at LIMIT " . max(1, min(1000, $limit)));
    foreach ($due as $d) {
        $out['sent']++;
        $ts = time();
        $ip = $resolve((string) $d['url']);
        $code = $ip === null ? 0 : (int) $send((string) $d['url'], $ip, ['Content-Type: application/json', 'User-Agent: IQSkool-Webhooks/1',
            'X-IQS-Event: ' . $d['event_type'], 'X-IQS-Delivery: ' . $d['id'], 'X-IQS-Signature: ' . webhook_signature((string) $d['subscription_id'], (string) $d['payload'], $ts)], (string) $d['payload']);
        $attempts = (int) $d['attempts'] + 1;
        if ($code >= 200 && $code < 300) {
            db_exec("UPDATE sys_webhook_deliveries SET status = 'delivered', attempts = ?, last_status_code = ?, delivered_at = UTC_TIMESTAMP(3) WHERE id = ?", [$attempts, $code, $d['id']]);
            db_exec('UPDATE sys_webhook_subscriptions SET failures = 0 WHERE id = ?', [$d['subscription_id']]);
            $out['delivered']++;
            continue;
        }
        $final = $attempts >= WEBHOOK_MAX_ATTEMPTS;
        db_exec('UPDATE sys_webhook_deliveries SET status = ?, attempts = ?, last_status_code = ?, next_attempt_at = UTC_TIMESTAMP(3) + INTERVAL ? MINUTE WHERE id = ?',
            [$final ? 'failed' : 'pending', $attempts, $code ?: null, WEBHOOK_BACKOFF_MIN[min($attempts, count(WEBHOOK_BACKOFF_MIN)) - 1], $d['id']]);
        db_exec("UPDATE sys_webhook_subscriptions SET failures = failures + 1, status = IF(failures + 1 >= ?, 'disabled', status) WHERE id = ?", [WEBHOOK_DISABLE_AFTER, $d['subscription_id']]);
        $out['failed'] += $final ? 1 : 0;
    }
    return $out;
}

/** POST the body to the URL, connecting only to the checked address; no redirects; 10-second limit. Returns the status. */
function webhook_http_post(string $url, string $ip, array $headers, string $body): int
{
    $host = (string) parse_url($url, PHP_URL_HOST);
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_RESOLVE => ["$host:443:" . (str_contains($ip, ':') ? "[$ip]" : $ip)]]);
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return $code;
}

// --- OneRoster 1.1 CSV export (step 3.5) ----------------------------------------------------------------------------

/**
 * OneRoster 1.1 CSV files for a school: manifest, orgs, academicSessions, classes, users (learners and teachers; first
 * name only for learners, no emails for learners), enrollments. @return array<string,string> filename => CSV text
 */
function oneroster_files(string $orgId): array
{
    $org = db_one('SELECT id, name FROM org_organizations WHERE id = ?', [$orgId]);
    if ($org === null) {
        return [];
    }
    $csv = function (array $rows): string {
        $out = fopen('php://temp', 'w+');
        foreach ($rows as $r) {
            csv_put($out, $r);
        }
        rewind($out);
        return (string) stream_get_contents($out);
    };
    $y = (int) gmdate('Y');
    $start = (int) gmdate('n') >= 9 ? $y : $y - 1;
    $session = "session-$start";
    $classes = db_all("SELECT id, name, class_level FROM cls_classes WHERE org_id = ? AND status = 'active' ORDER BY name", [$orgId]);
    $members = db_all("SELECT m.class_id, m.member_id, m.member_type FROM cls_class_members m JOIN cls_classes c ON c.id = m.class_id WHERE c.org_id = ? AND c.status = 'active'", [$orgId]);
    $learners = db_all("SELECT DISTINCT p.id, p.display_name FROM prf_learner_profiles p JOIN cls_class_members m ON m.member_id = p.id AND m.member_type = 'learner'
                        JOIN cls_classes c ON c.id = m.class_id WHERE c.org_id = ? AND c.status = 'active' AND p.status = 'active'", [$orgId]);
    $teachers = db_all("SELECT DISTINCT u.id, u.display_name, u.email FROM acc_users u JOIN cls_class_members m ON m.member_id = u.id AND m.member_type = 'teacher'
                        JOIN cls_classes c ON c.id = m.class_id WHERE c.org_id = ? AND c.status = 'active'", [$orgId]);
    $users = [['sourcedId', 'status', 'dateLastModified', 'enabledUser', 'orgSourcedIds', 'role', 'username', 'userIds', 'givenName', 'familyName', 'middleName', 'identifier', 'email', 'sms', 'phone', 'agentSourcedIds', 'grades', 'password']];
    foreach ($learners as $l) {
        $users[] = [$l['id'], 'active', '', 'true', $orgId, 'student', '', '', $l['display_name'], '', '', '', '', '', '', '', '', ''];
    }
    foreach ($teachers as $t) {
        $parts = explode(' ', (string) $t['display_name'], 2);
        $users[] = [$t['id'], 'active', '', 'true', $orgId, 'teacher', (string) $t['email'], '', $parts[0], $parts[1] ?? '', '', '', (string) $t['email'], '', '', '', '', ''];
    }
    $enrol = [['sourcedId', 'status', 'dateLastModified', 'classSourcedId', 'schoolSourcedId', 'userSourcedId', 'role', 'primary', 'beginDate', 'endDate']];
    foreach ($members as $m) {
        $enrol[] = [substr(hash('sha256', $m['class_id'] . $m['member_id']), 0, 32), 'active', '', $m['class_id'], $orgId, $m['member_id'], $m['member_type'] === 'teacher' ? 'teacher' : 'student', 'false', '', ''];
    }
    return [
        'manifest.csv' => $csv([['propertyName', 'value'], ['manifest.version', '1.0'], ['oneroster.version', '1.1'], ['file.academicSessions', 'bulk'], ['file.categories', 'absent'],
            ['file.classes', 'bulk'], ['file.classResources', 'absent'], ['file.courses', 'absent'], ['file.courseResources', 'absent'], ['file.demographics', 'absent'],
            ['file.enrollments', 'bulk'], ['file.lineItems', 'absent'], ['file.orgs', 'bulk'], ['file.resources', 'absent'], ['file.results', 'absent'], ['file.users', 'bulk'],
            ['source.systemName', 'IQSkool'], ['source.systemCode', 'iqskool']]),
        'orgs.csv' => $csv([['sourcedId', 'status', 'dateLastModified', 'name', 'type', 'identifier', 'parentSourcedId'], [$orgId, 'active', '', $org['name'], 'school', '', '']]),
        'academicSessions.csv' => $csv([['sourcedId', 'status', 'dateLastModified', 'title', 'type', 'startDate', 'endDate', 'parentSourcedId', 'schoolYear'],
            [$session, 'active', '', sprintf('%d/%d', $start, $start + 1), 'schoolYear', "$start-09-01", ($start + 1) . '-08-31', '', (string) ($start + 1)]]),
        'classes.csv' => $csv(array_merge([['sourcedId', 'status', 'dateLastModified', 'title', 'grades', 'courseSourcedId', 'classCode', 'classType', 'location', 'schoolSourcedId', 'termSourcedIds', 'subjects', 'subjectCodes', 'periods']],
            array_map(fn ($c) => [$c['id'], 'active', '', $c['name'], (string) $c['class_level'], '', '', 'homeroom', '', $orgId, $session, '', '', ''], $classes))),
        'users.csv' => $csv($users),
        'enrollments.csv' => $csv($enrol),
    ];
}

/**
 * Files (name => content) as the bytes of a .zip. Uses PHP's zip extension when it is loaded; otherwise writes a plain
 * (stored, uncompressed) zip itself, so the download also works on a PHP build without zip (some XAMPP and shared hosts).
 */
function zip_bytes(array $files): string
{
    if (class_exists('ZipArchive')) {
        $tmp = (string) tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString((string) $name, (string) $content);
        }
        $zip->close();
        $bytes = (string) file_get_contents($tmp);
        @unlink($tmp);
        return $bytes;
    }
    return zip_bytes_stored($files);
}

/** A stored (method 0) zip archive written in PHP: local headers, then the central directory. */
function zip_bytes_stored(array $files): string
{
    $out = '';
    $central = '';
    $n = 0;
    foreach ($files as $name => $content) {
        $name = (string) $name;
        $content = (string) $content;
        $crc = crc32($content);
        $size = strlen($content);
        $offset = strlen($out);
        // version 20, flag 0x0800 (UTF-8 names), method 0, time 00:00, date 1 Jan 1980
        $common = pack('vvvvvVVVvv', 20, 0x0800, 0, 0, 0x21, $crc, $size, $size, strlen($name), 0);
        $out .= "PK\x03\x04" . $common . $name . $content;
        $central .= "PK\x01\x02" . pack('v', 20) . $common . pack('vvvVV', 0, 0, 0, 0, $offset) . $name;
        $n++;
    }
    return $out . $central . "PK\x05\x06" . pack('vvvvVVv', 0, 0, $n, $n, strlen($central), strlen($out), 0);
}

/** The OneRoster files zipped (for download), recorded in the audit log. Returns the zip bytes or null. */
function oneroster_zip(array $user, string $orgId): ?string
{
    if (school_for_admin($user, $orgId) === null) {
        return null;
    }
    $bytes = zip_bytes(oneroster_files($orgId));
    audit('school.data_exported', 'user', $user['id'], 'org', $orgId, ['kind' => 'oneroster'], $orgId);
    return $bytes;
}
