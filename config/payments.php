<?php
/**
 * IQSkool — payment providers. Secrets come from the environment only (never committed).
 * Paystack mode: "live" when PAYSTACK_SECRET is set (sk_test_… for Paystack test mode, sk_live_… for real money);
 * "mock" on local machines without a key (a fake checkout page at /dev/paystack); otherwise "off".
 * Spec: docs/billing.md · ADR-002
 */
declare(strict_types=1);

return [
    'currency' => 'NGN',
    'terms' => [3, 6, 12],                        // every purchase buys access for 3, 6 or 12 months
    'term_discount_bps' => [3 => 0, 6 => 1000, 12 => 2000],
    'paystack' => [
        'secret' => env('PAYSTACK_SECRET', ''),
        'public' => env('PAYSTACK_PUBLIC', ''),
        'base_url' => 'https://api.paystack.co',
        'channels' => ['card', 'bank', 'ussd', 'bank_transfer'],
        'mock' => env('APP_ENV', 'local') === 'local' && env('PAYSTACK_MOCK', '1') === '1',
    ],
    'invoice_prefix' => 'IQS',
    // VAT 7.5% (Nigeria). Advertised prices include VAT: invoices record the VAT part of the total (docs/billing.md §4).
    'vat_bps' => 750,
    // Live tutoring: platform fee by tutor tier (the rest is paid to the tutor monthly).
    'tutoring_fee_bps' => ['platinum' => 1500, 'gold' => 2000, 'silver' => 2500],
    'tutoring_rate_min_minor' => 1000000,          // ₦10,000 per month
    'tutoring_rate_max_minor' => 15000000,         // ₦150,000 per month
    // Royalties for tutor-created StudyMate subjects: tutor share of the usage-weighted plan revenue.
    'royalty_share_bps' => ['platinum' => 5000, 'gold' => 4000, 'silver' => 3000],
    // Authors' share of sales of the Resource Hub eBooks and workbooks they wrote (proposal; decision D-17).
    'author_share_bps' => 3000,
];
