<?php
/**
 * IQSkool — application settings. Values come from environment variables (.env); never commit secrets.
 * Spec: docs/local-setup.md · docs/deployment.md §5
 */
declare(strict_types=1);

return [
    'name'          => 'IQSkool',
    'env'           => env('APP_ENV', 'local'),           // local | testing | staging | production
    'debug'         => env('APP_DEBUG', '0') === '1',
    'url'           => rtrim((string) env('APP_URL', 'http://localhost:8080'), '/'),
    'locale'        => env('APP_LOCALE', 'en'),
    'timezone'      => 'Africa/Lagos',                     // display time zone; storage is UTC
    'support_email' => env('SUPPORT_EMAIL', 'iqboom@bipnnov.com'),   // D-13: switch when the IQSkool mailbox exists
    'support_phone' => env('SUPPORT_PHONE', '+234 904 128 8005'),
    'whatsapp'      => env('SUPPORT_WHATSAPP', '2349041288005'),
    'region'        => env('APP_REGION', 'NG'),
];
