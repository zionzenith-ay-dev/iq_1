<?php
/**
 * IQSkool — payment providers. Secrets come from the environment only (never committed).
 * Paystack mode: "live" when PAYSTACK_SECRET is set (sk_test_… for Paystack test mode, sk_live_… for real money);
 * "mock" on local machines without a key (a fake checkout page at /dev/paystack); otherwise "off".
 * PAYMENT_PROVIDER picks who takes new payments: paystack (default), flutterwave (step 2.5) or stripe (international,
 * step 3.5). A provider without its key is off, and checkout falls back to Paystack.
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
    'provider' => env('PAYMENT_PROVIDER', 'paystack'),
    'flutterwave' => [
        'secret' => env('FLUTTERWAVE_SECRET', ''),
        'webhook_hash' => env('FLUTTERWAVE_WEBHOOK_HASH', ''),
        'base_url' => 'https://api.flutterwave.com',
    ],
    'stripe' => [
        'secret' => env('STRIPE_SECRET', ''),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET', ''),
        'base_url' => 'https://api.stripe.com',
        'api_version' => '2024-06-20',
    ],
    // Schools pay seats by bank transfer against an invoice (purchase order allowed), due in 30 days.
    'school_invoice_days' => 30,
    'school_min_seats' => 10,
    'bank_transfer' => ['bank' => env('BANK_NAME', ''), 'account_name' => env('BANK_ACCOUNT_NAME', 'IQSkool'), 'account_number' => env('BANK_ACCOUNT_NUMBER', '')],
    // Affiliate postbacks are signed with HMAC-SHA256 of the raw body (header X-IQS-Signature).
    'affiliate_postback_secret' => env('AFFILIATE_POSTBACK_SECRET', ''),
    'invoice_prefix' => 'IQS',
    // VAT 7.5% (Nigeria). Advertised prices include VAT: invoices record the VAT part of the total (docs/billing.md §4).
    'vat_bps' => 750,
    // Live tutoring: platform fee by tutor tier (the rest is paid to the tutor monthly).
    'tutoring_fee_bps' => ['platinum' => 1500, 'gold' => 2000, 'silver' => 2500],
    'tutoring_rate_min_minor' => 1000000,          // ₦10,000 per month
    'tutoring_rate_max_minor' => 15000000,         // ₦150,000 per month
    // eTutor (EdNet): an educator's own students. Direct eTutoring classes pay the educator for the lessons delivered
    // each month, less the platform fee; plans bought through an educator's link earn a referral share (D-22 to confirm).
    'etutor_fee_bps' => 1500,                       // 15% platform fee on direct eTutoring
    'etutor_referral_bps' => 1000,                  // 10% of plans bought within the window through an educator's link
    'etutor_referral_days' => 365,                  // referral window from the family's sign-up through the link
    'etutor_price_min_minor' => 300000,             // ₦3,000 per month
    'etutor_price_max_minor' => 20000000,           // ₦200,000 per month
    'etutor_months' => [1, 3, 6],                   // terms a family can prepay
    // Royalties for tutor-created StudyMate subjects: tutor share of the usage-weighted plan revenue.
    'royalty_share_bps' => ['platinum' => 5000, 'gold' => 4000, 'silver' => 3000],
    // Escrow (docs/billing.md §9e): tutoring money is held until each class is delivered. A delivered class waits this
    // long for the family to raise a problem before it is released to the educator; holds close (and refund what was not
    // delivered) this many days after the term ends.
    'escrow' => [
        'dispute_hours' => (int) env('ESCROW_DISPUTE_HOURS', '48'),
        'close_grace_days' => 7,
    ],
    // How approved payouts reach educators' banks: paystack (Transfers API from the Paystack balance, default), kuda
    // (Kuda Business API, for when funds are swept to a Kuda business account) or manual (finance downloads a bank file
    // and marks the batch paid). Mock mode on local machines without keys. docs/paystack-integration.md §8–9.
    'payout_provider' => env('PAYOUT_PROVIDER', 'paystack'),
    'payout_min_minor' => 100000,                   // ₦1,000: smaller balances roll over to the next run
    'kuda' => [
        'base_url' => env('KUDA_BASE_URL', 'https://kuda-openapi.kuda.com/v2.1'),
        'email' => env('KUDA_EMAIL', ''),
        'api_key' => env('KUDA_API_KEY', ''),
        'account_number' => env('KUDA_ACCOUNT_NUMBER', ''),
    ],
    // Mentoring (FR-EN-18): premium per-hour mentoring for special students, by approved platinum and gold tutors only.
    'mentoring_tiers' => ['platinum', 'gold'],
    'mentoring_rate_min_minor' => 800000,           // ₦8,000 per hour
    'mentoring_rate_max_minor' => 6000000,          // ₦60,000 per hour
    'mentoring_fee_bps' => ['platinum' => 1500, 'gold' => 2000],
    'mentoring_months' => [1, 3],
    'mentoring_hours' => [2, 4, 6, 8, 12],          // hours per month a family can buy
    // eTutoring add-on (docs/etutor-payouts.md): prices and educator shares live in en_etutor_prices / en_etutor_rates
    // (admin-editable). A cohort runs best with 5 to the tier cap; every fifth month of payouts earns a bonus when parents
    // rate the educator's classes at least min_rating_pct over those five months.
    'etutor_cohort_min' => 5,
    'etutor_bonus' => ['every_months' => 5, 'bonus_bps' => 5000, 'min_rating_pct' => 70, 'min_ratings' => 3],
    // Tutor KYC (docs/paystack-integration.md §8a): payouts go only to verified educators whose bank account name matches.
    'kyc' => ['required' => env('KYC_REQUIRED', '1') === '1', 'max_bytes' => 5 * 1024 * 1024, 'min_age' => 18],
    // Authors' share of sales of the Resource Hub eBooks and workbooks they wrote (proposal; decision D-17).
    'author_share_bps' => 3000,
];
