<?php
/**
 * IQSkool — application settings. Values come from environment variables (.env); never commit secrets.
 * Spec: docs/local-setup.md · docs/deployment.md §5
 */
declare(strict_types=1);

return [
    'name' => 'IQSkool',
    'env' => env('APP_ENV', 'local'),           // local | testing | staging | production
    'debug' => env('APP_DEBUG', '0') === '1',
    'url' => rtrim((string) env('APP_URL', 'http://localhost:8080'), '/'),
    'locale' => env('APP_LOCALE', 'en'),
    'timezone' => 'Africa/Lagos',                     // display time zone; storage is UTC
    'support_email' => env('SUPPORT_EMAIL', 'support@iqskool.com'),   // D-13: every address is on iqskool.com
    // Realtime server (step 2.2) for games between learners and live contests, e.g. wss://rt.iqskool.com; empty = off.
    'realtime_url' => env('REALTIME_URL', ''),
    'support_phone' => env('SUPPORT_PHONE', '+234 904 128 8005'),
    'whatsapp' => env('SUPPORT_WHATSAPP', '2349041288005'),
    'region' => env('APP_REGION', 'NG'),
    // The IQSkool lead tutor: teacher of every IQSkool Academy class (the default classes for self-paced learners).
    // Outside production the demo account is used when this one does not exist (database/seeds/demo/users_per_role.sql).
    'lead_tutor_email' => env('LEAD_TUTOR_EMAIL', 'leadtutor@iqskool.com'),
];
