<?php
/**
 * IQSkool — display currencies. Prices are set and charged in naira (NGN, the price book and Paystack); the currency
 * menus (top of pricing, cart, the $ button in the social bar and every page footer) only shows approximate amounts in another currency, on every page that
 * shows prices. Rates are naira per 1 unit, set by hand (override with CURRENCY_RATE_USD, CURRENCY_RATE_EUR, …).
 *
 * Reviewed 15 Dec 2026 against market data (CBN official NFEM close 14 Dec: $1 = ₦1,397.5; CBN euro ₦1,510;
 * cedi ₦115–125 across converters; CBK $1 = KSh 130.1; cedi→rand ≈ 1.46). Review again in the week before launch
 * and every month after: `php scripts/currency-check.php` warns when the rates are more than 30 days old.
 * Spec: docs/billing.md §1b
 */
declare(strict_types=1);

$rate = static fn (string $code, float $default): float => (float) (env('CURRENCY_RATE_' . $code, '') ?: $default);

return [
    'base' => 'NGN',
    'rates_date' => (string) (env('CURRENCY_RATES_DATE', '') ?: '2026-12-15'),
    // code => [label, naira per unit, locale for Intl.NumberFormat, short symbol for the social-bar currency chips]
    'currencies' => [
        'NGN' => ['Nigerian naira (₦)', 1.0, 'en-NG', '₦'],
        'USD' => ['US dollar ($)', $rate('USD', 1397.0), 'en-US', '$'],
        'EUR' => ['Euro (€)', $rate('EUR', 1510.0), 'en-IE', '€'],
        'GHS' => ['Ghanaian cedi (GH₵)', $rate('GHS', 120.0), 'en-GH', 'GH₵'],
        'ZAR' => ['South African rand (R)', $rate('ZAR', 82.0), 'en-ZA', 'R'],
        'KES' => ['Kenyan shilling (KSh)', $rate('KES', 10.75), 'en-KE', 'KSh'],
    ],
];
