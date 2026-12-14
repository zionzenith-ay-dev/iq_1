<?php
/**
 * IQSkool — display currencies on /pricing and /cart. Prices are set and charged in naira (NGN, the price book and
 * Paystack); the dropdown only shows an approximate amount in another currency. Rates are naira per 1 unit, set by
 * hand (override with CURRENCY_RATE_USD, CURRENCY_RATE_EUR, …) — update them when the market moves.
 * Spec: docs/billing.md §1b
 */
declare(strict_types=1);

$rate = static fn (string $code, float $default): float => (float) (env('CURRENCY_RATE_' . $code, '') ?: $default);

return [
    'base' => 'NGN',
    'rates_date' => (string) (env('CURRENCY_RATES_DATE', '') ?: '2026-12-14'),
    // code => [label, naira per unit, locale for Intl.NumberFormat]
    'currencies' => [
        'NGN' => ['Nigerian naira (₦)', 1.0, 'en-NG'],
        'USD' => ['US dollar ($)', $rate('USD', 1500.0), 'en-US'],
        'EUR' => ['Euro (€)', $rate('EUR', 1750.0), 'en-IE'],
        'GHS' => ['Ghanaian cedi (GH₵)', $rate('GHS', 135.0), 'en-GH'],
        'ZAR' => ['South African rand (R)', $rate('ZAR', 85.0), 'en-ZA'],
        'KES' => ['Kenyan shilling (KSh)', $rate('KES', 11.6), 'en-KE'],
    ],
];
