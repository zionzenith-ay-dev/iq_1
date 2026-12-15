<?php
/**
 * IQSkool — are the display exchange rates fresh? Prints each rate (config/currency.php) and how old it is, and warns
 * when they were set more than 30 days ago. Payment is always in naira; these rates only drive the "≈" amounts in the
 * currency menu, so stale rates mislead visitors but never change a charge. Run before launch and monthly.
 * Usage: php scripts/currency-check.php [--max-days=30] [--strict]   (--strict exits 1 when stale, for deploy checks)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$maxDays = 30;
foreach ($argv as $a) {
    if (preg_match('/^--max-days=(\d+)$/', $a, $m)) {
        $maxDays = (int) $m[1];
    }
}
$date = (string) config('currency.rates_date');
$age = (int) floor((time() - (int) strtotime($date . ' 00:00:00 UTC')) / 86400);
echo "Display rates set on $date ($age days ago), naira per unit:\n";
foreach (display_currencies() as $code => [$label, $rate]) {
    printf("  %-4s %-28s %10s\n", $code, $label, number_format((float) $rate, 2));
}
if ($age > $maxDays) {
    fwrite(STDERR, "WARNING: the rates are older than $maxDays days. Update config/currency.php or the CURRENCY_RATE_* settings in .env, and CURRENCY_RATES_DATE.\n");
    exit(in_array('--strict', $argv, true) ? 1 : 0);
}
echo "OK: the rates are less than $maxDays days old.\n";
