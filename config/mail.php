<?php
/**
 * IQSkool — outgoing email. Drivers: "log" (writes .eml files to storage/mail — default locally),
 * "smtp" (Mailpit locally on port 1025; any SMTP server with STARTTLS + AUTH in production).
 * Spec: docs/integrations.md · docs/local-setup.md
 */
declare(strict_types=1);

return [
    'driver'     => env('MAIL_DRIVER', 'log'),
    'host'       => env('MAIL_HOST', '127.0.0.1'),
    'port'       => (int) env('MAIL_PORT', '1025'),
    'encryption' => env('MAIL_ENCRYPTION', ''),        // '' | 'tls' (STARTTLS) | 'ssl'
    'username'   => env('MAIL_USERNAME', ''),
    'password'   => env('MAIL_PASSWORD', ''),
    'from'       => env('MAIL_FROM', 'no-reply@iqskool.com'),
    'from_name'  => env('MAIL_FROM_NAME', 'IQSkool'),
];
