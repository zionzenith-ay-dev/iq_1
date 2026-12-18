<?php
/**
 * IQSkool — LOCAL ONLY: print the newest SMS written by the log driver (SMS_DRIVER=log), e.g. a phone sign-in code.
 * Usage: php scripts/dev/sms-last.php [phone]      composer sms:last
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$files = glob(IQS_ROOT . '/storage/sms/*.txt') ?: [];
rsort($files);
$want = isset($argv[1]) ? phone_normalise($argv[1]) : null;
foreach ($files as $f) {
    $text = (string) file_get_contents($f);
    if ($want === null || str_starts_with($text, "To: $want\n")) {
        echo $text;
        exit(0);
    }
}
fwrite(STDERR, "No SMS in storage/sms yet (SMS_DRIVER=log).\n");
exit(1);
