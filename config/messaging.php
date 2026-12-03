<?php
/**
 * IQSkool — SMS (Termii) and one-time codes. Values come from the environment; never commit keys.
 * SMS_DRIVER=log writes each message to storage/sms/ (local and CI); termii sends through api.ng.termii.com.
 * Spec: docs/auth-guide.md §6 (phone codes) · docs/integrations.md
 */
declare(strict_types=1);

return [
    'sms' => [
        'driver' => env('SMS_DRIVER', env('APP_ENV', 'local') === 'production' ? 'termii' : 'log'),
        'termii' => [
            'api_key' => env('TERMII_API_KEY', ''),
            'sender_id' => env('TERMII_SENDER_ID', 'IQSkool'),
            'url' => env('TERMII_URL', 'https://api.ng.termii.com/api/sms/send'),
            'channel' => env('TERMII_CHANNEL', 'dnd'),   // "dnd" reaches numbers on Nigeria's do-not-disturb list (transactional)
            'webhook_secret' => env('TERMII_SECRET_KEY', ''),   // signs delivery reports sent to /webhooks/termii (X-Termii-Signature)
        ],
    ],
    // WhatsApp Business (Meta Cloud API): templated messages to adults who opt in; delivery reports and STOP replies
    // arrive at /webhooks/whatsapp. Register that URL and the verify token in the Meta app dashboard.
    'whatsapp' => [
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN', ''),
        'app_secret' => env('WHATSAPP_APP_SECRET', ''),      // signs webhook calls (X-Hub-Signature-256)
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN', ''),  // echoed back once when Meta checks the webhook URL
    ],
    'otp' => [
        'length' => 6,
        'ttl_seconds' => 600,          // 10 minutes
        'max_attempts' => 5,           // wrong codes before the code is void
        'resend_seconds' => 60,        // wait before another code to the same number
        'per_number_per_hour' => 5,
        'per_number_per_day' => 10,    // SQ-A13: caps codes (and SMS spend) per number across all purposes
        'wrong_per_number_per_hour' => 10,   // wrong codes across all codes to one number before it is locked for the hour
        // SQ-X19 (SMS pumping): codes are only sent to these country codes. Comma-separated in OTP_COUNTRIES.
        'countries' => array_values(array_filter(array_map('trim', explode(',', (string) env('OTP_COUNTRIES', '234'))))),
        'default_country' => '234',    // numbers written as 080… are Nigerian
    ],
];
