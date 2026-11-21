<?php
/** IQSkool — security headers and session settings. Spec: docs/security.md §2 */
declare(strict_types=1);

return [
    'csp' => "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: https:; "
           . "font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
    'session_name'     => env('SESSION_NAME', 'iqs_session'),
    'session_lifetime' => 60 * 60 * 12,
    'hsts'             => env('APP_ENV', 'local') === 'production',
    'contact_rate_limit' => [5, 3600],   // 5 contact/demo requests per hour per IP
    'newsletter_rate_limit' => [5, 3600], // 5 newsletter sign-ups per hour per IP (each sends one confirmation email)
];
