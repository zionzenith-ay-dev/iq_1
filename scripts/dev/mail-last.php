<?php
/**
 * IQSkool — LOCAL ONLY: print the newest email written by the "log" mail driver (storage/mail/*.eml), decoded,
 * plus every link in it — handy for clicking verification, reset and consent links without a mail server.
 * Usage: php scripts/dev/mail-last.php [--links]
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$files = glob(IQS_ROOT . '/storage/mail/*.eml') ?: [];
if ($files === []) {
    fwrite(STDERR, "No emails in storage/mail yet (MAIL_DRIVER=log). With Docker, open Mailpit at http://localhost:8025.\n");
    exit(1);
}
rsort($files);   // file names start with the send time (microseconds), newest last
$raw = (string) file_get_contents($files[0]);
[$headers, $body] = array_pad(explode("\r\n\r\n", $raw, 2), 2, '');
preg_match('/^To: (.*)$/mi', $headers, $to);
preg_match('/^Subject: (.*)$/mi', $headers, $subject);
$subjectText = isset($subject[1]) ? iconv_mime_decode(trim($subject[1]), 0, 'UTF-8') : '';
$text = '';
if (preg_match('/Content-Type: text\/plain.*?\r\n\r\n(.*?)\r\n--/s', $body, $m)) {
    $text = quoted_printable_decode($m[1]);
}
echo 'File:    ' . basename($files[0]) . "\nTo:      " . trim($to[1] ?? '') . "\nSubject: $subjectText\n\n";
if (!in_array('--links', $argv, true)) {
    echo $text . "\n";
}
preg_match_all('#https?://[^\s<>"\']+#', $text, $links);
foreach (array_unique($links[0]) as $l) {
    echo "Link: $l\n";
}
