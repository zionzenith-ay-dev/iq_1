<?php
/** IQSkool — security headers and session settings. Spec: docs/security.md §2 */
declare(strict_types=1);

return [
    'csp' => "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: https:; "
           . "font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
    // On HTTPS the session cookie gets the __Host- prefix: the browser then only accepts it from this exact host, over
    // HTTPS, for path / (no subdomain can set or read it). Plain-HTTP local machines keep the plain name.
    'session_name' => (str_starts_with((string) env('APP_URL', ''), 'https://') ? '__Host-' : '') . env('SESSION_NAME', 'iqs_session'),
    'session_lifetime' => 60 * 60 * 12,
    'hsts' => env('APP_ENV', 'local') === 'production',
    'contact_rate_limit' => [5, 3600],   // 5 contact/demo requests per hour per IP
    'newsletter_rate_limit' => [5, 3600], // 5 newsletter sign-ups per hour per IP (each sends one confirmation email)
    // Where rate-limit counters live: auto = Redis when set, else the database on staging and production (shared across
    // sessions and servers), else the session (local machines). Or force redis | db | session.
    'rate_limit_store' => env('RATE_LIMIT_STORE', 'auto'),
    // Load balancers and proxies in front of PHP (AWS ALB, Azure App Service, a reverse proxy), as comma-separated
    // addresses or CIDR ranges. Only when REMOTE_ADDR is one of these is X-Forwarded-For used for the client address.
    // Leave empty when Nginx already sets the real address (infra/nginx/cloudflare-realip.conf) or nothing is in front.
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),
    // Bot protection on sign-up, sign-in, password reset, phone sign-in, contact and newsletter forms
    // (docs/security-qa-checklist.md SQ-A15): a hidden honeypot field, a minimum time between showing the form and
    // posting it, and, when keys are set, a Cloudflare Turnstile challenge (always on sign-up; on the other forms after
    // repeated failures from the same address). Turnstile is a bot check, not AI; it is never shown on children's pages.
    'bot' => [
        'min_seconds' => (int) ((string) env('BOT_MIN_SECONDS', '') !== '' ? env('BOT_MIN_SECONDS') : (in_array(env('APP_ENV', 'local'), ['production', 'staging'], true) ? 3 : 0)),
        'challenge_after' => 3,   // failures from one address in 15 minutes before the challenge appears
        'turnstile_site_key' => (string) env('TURNSTILE_SITE_KEY', ''),
        'turnstile_secret' => (string) env('TURNSTILE_SECRET', ''),
    ],
];
