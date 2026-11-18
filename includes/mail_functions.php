<?php
/**
 * IQSkool — outgoing email without third-party libraries. Drivers: log (storage/mail/*.eml) and smtp
 * (plain, STARTTLS or SSL, AUTH LOGIN). Templates: templates/emails/<name>.php return subject/text/html.
 * Spec: config/mail.php · docs/integrations.md
 */
declare(strict_types=1);

/** Render templates/emails/<name>.php and send it. Returns true on success (failures are logged, never shown). */
function mail_send_template(string $to, string $template, array $vars): bool
{
    $msg = require_email_template($template, $vars);
    return mail_send($to, $msg['subject'], $msg['text'], $msg['html'] ?? null);
}

/** @return array{subject:string,text:string,html?:string} */
function require_email_template(string $template, array $vars): array
{
    $file = IQS_ROOT . '/templates/emails/' . basename($template) . '.php';
    $build = require $file;   // each template returns a closure: fn (array $vars): array
    return $build($vars);
}

function mail_send(string $to, string $subject, string $text, ?string $html = null): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $subject . $to)) {
        app_log('error', 'mail_rejected_input');
        return false;
    }
    $raw = mail_build_message($to, $subject, $text, $html);
    try {
        $ok = config('mail.driver') === 'smtp' ? mail_smtp_send($to, $raw) : mail_log_send($raw);
        app_log('info', 'mail_sent', ['driver' => config('mail.driver'), 'subject' => $subject]);
        return $ok;
    } catch (Throwable $e) {
        app_log('error', 'mail_failed', ['driver' => config('mail.driver'), 'message' => $e->getMessage()]);
        return false;
    }
}

function mail_build_message(string $to, string $subject, string $text, ?string $html): string
{
    $from = (string) config('mail.from');
    $fromName = (string) config('mail.from_name');
    $boundary = 'iqs' . bin2hex(random_bytes(12));
    $headers = [
        'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
        'From: ' . mb_encode_mimeheader($fromName) . " <$from>",
        "To: <$to>",
        'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8'),
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'iqskool.local') . '>',
        'MIME-Version: 1.0',
        'Auto-Submitted: auto-generated',
    ];
    if ($html === null) {
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: quoted-printable';
        return implode("\r\n", $headers) . "\r\n\r\n" . quoted_printable_encode($text);
    }
    $headers[] = "Content-Type: multipart/alternative; boundary=\"$boundary\"";
    return implode("\r\n", $headers) . "\r\n\r\n"
        . "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n" . quoted_printable_encode($text) . "\r\n"
        . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n" . quoted_printable_encode($html) . "\r\n"
        . "--$boundary--\r\n";
}

function mail_log_send(string $raw): bool
{
    $dir = IQS_ROOT . '/storage/mail';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    // Names sort in sending order (microseconds), so "newest" is simply the last file name.
    $name = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Ymd-His-u') . '-' . bin2hex(random_bytes(3)) . '.eml';
    return file_put_contents("$dir/$name", $raw) !== false;
}

function mail_smtp_send(string $to, string $raw): bool
{
    $host = (string) config('mail.host');
    $port = (int) config('mail.port');
    $enc = (string) config('mail.encryption');
    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = stream_socket_client($remote, $errno, $errstr, 10);
    if ($fp === false) {
        throw new RuntimeException("SMTP connect failed: $errstr");
    }
    stream_set_timeout($fp, 15);
    $expect = function (array $codes) use ($fp): string {
        $response = '';
        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        if (!in_array((int) substr($response, 0, 3), $codes, true)) {
            throw new RuntimeException('SMTP unexpected response: ' . trim($response));
        }
        return $response;
    };
    $send = function (string $cmd, array $codes) use ($fp, $expect): string {
        fwrite($fp, $cmd . "\r\n");
        return $expect($codes);
    };
    $expect([220]);
    $ehloHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
    $send("EHLO $ehloHost", [250]);
    if ($enc === 'tls') {
        $send('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            throw new RuntimeException('STARTTLS failed');
        }
        $send("EHLO $ehloHost", [250]);
    }
    if ((string) config('mail.username') !== '') {
        $send('AUTH LOGIN', [334]);
        $send(base64_encode((string) config('mail.username')), [334]);
        $send(base64_encode((string) config('mail.password')), [235]);
    }
    $send('MAIL FROM:<' . config('mail.from') . '>', [250]);
    $send("RCPT TO:<$to>", [250, 251]);
    $send('DATA', [354]);
    $body = preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], ["\n", "\r\n"], $raw));   // dot-stuffing
    $send($body . "\r\n.", [250]);
    $send('QUIT', [221]);
    fclose($fp);
    return true;
}

/**
 * Simple, accessible HTML email body (inline styles are fine in email; the site CSP doesn't apply).
 * @param list<string> $paragraphs plain text, escaped here
 */
function mail_html_layout(string $heading, array $paragraphs, ?string $buttonUrl = null, ?string $buttonLabel = null, string $footer = ''): string
{
    $p = '';
    foreach ($paragraphs as $para) {
        $p .= '<p style="margin:0 0 16px;font-size:16px;line-height:1.5;color:#111827">' . e($para) . '</p>';
    }
    $btn = $buttonUrl ? '<p style="margin:24px 0"><a href="' . e($buttonUrl) . '" style="background:#b51f7d;color:#ffffff;padding:12px 24px;border-radius:999px;text-decoration:none;font-weight:700;display:inline-block">'
        . e((string) $buttonLabel) . '</a></p><p style="font-size:13px;color:#4b5563;word-break:break-all">' . e($buttonUrl) . '</p>' : '';
    return '<!doctype html><html lang="en"><body style="margin:0;background:#f8fafc;font-family:Arial,Helvetica,sans-serif">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px">'
        . '<table role="presentation" width="100%" style="max-width:560px;background:#ffffff;border-radius:16px;border:1px solid #e2e8f0"><tr><td style="padding:32px">'
        . '<p style="margin:0 0 24px;font-weight:800;font-size:20px;color:#b51f7d">IQSkool</p>'
        . '<h1 style="margin:0 0 16px;font-size:22px;color:#111827">' . e($heading) . '</h1>' . $p . $btn
        . '<p style="margin:24px 0 0;font-size:13px;color:#4b5563">' . e($footer !== '' ? $footer : 'You received this email because of activity on your IQSkool account. If it wasn’t you, you can ignore it.') . '</p>'
        . '</td></tr></table></td></tr></table></body></html>';
}
