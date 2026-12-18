<?php
/**
 * IQSkool — authentication settings. Secrets come from the environment only.
 * Spec: docs/auth-guide.md · docs/security.md
 */
declare(strict_types=1);

return [
    // Roles people may choose when they register themselves. Staff, judges, sponsors and authors are invited.
    'registerable_roles' => ['parent', 'student', 'teacher', 'tutor', 'school', 'club'],
    'min_student_age' => 13,        // under-13s are added by a parent or school, never self-registered
    'adult_age' => 18,        // students under 18 need guardian consent by email
    'password_min' => 10,
    'password_max' => 128,
    'max_failed_logins' => 8,         // then the account is locked for lockout_minutes
    'lockout_minutes' => 15,
    'login_rate_limit' => [10, 900], // per IP + email per 15 minutes
    'register_rate_limit' => [5, 3600], // per IP per hour
    'rate_limit_scale' => env('APP_ENV', 'production') === 'local' ? 10 : 1,   // looser limits for local testing only
    'token_ttl' => ['verify_email' => 86400, 'reset_password' => 1800, 'guardian_consent' => 7 * 86400],
    // Sign-up without a wait: adults (and students 18+) are signed in as soon as they register and confirm their email
    // later from a banner. Paying, adding a child and tutor payouts still need a confirmed email. Students under 18 still
    // need their guardian's approval before they can sign in. Set VERIFY_EMAIL_BEFORE_USE=1 to require the email link
    // before the first sign-in instead.
    'verify_email_before_use' => env('VERIFY_EMAIL_BEFORE_USE', '0') === '1',
    'staff_2fa_required' => env('STAFF_2FA_REQUIRED', '1') === '1',
    // Demo one-click sign-in (/dev/login) for the seeded @demo.iqskool.com accounts only: on by default on local
    // machines, opt-in on staging (DEMO_QUICK_LOGIN=1), and always off in production whatever the variable says.
    'demo_quick_login' => env('APP_ENV', 'production') !== 'production' && (((string) env('DEMO_QUICK_LOGIN', '')) ?: (env('APP_ENV', 'production') === 'local' ? '1' : '0')) === '1',
    // Developer hub (/dev) and demo sign-in need this key on staging (16+ characters; without it they stay closed there).
    // Local machines don't need it unless it is set. Never used in production, where /dev does not exist.
    'dev_access_key' => (string) env('DEV_ACCESS_KEY', ''),
    'session_idle_minutes' => ['staff' => 30, 'default' => 720, 'child' => 60],
    // Child login (step 0.7b): children under 13 sign in on a guardian-trusted device with a PIN or picture password.
    'child' => [
        'max_failed' => 5, 'lockout_minutes' => 15, 'device_days' => 180, 'pin_min' => 4, 'pin_max' => 6,
        'picture_length' => 4, 'device_cookie' => 'iqs_device', 'min_age' => 5, 'max_age' => 17,
    ],
    'redirect_base' => rtrim((string) env('APP_URL', 'http://localhost:8080'), '/'),

    // OAuth / OpenID Connect providers. A provider is shown only when its client ID and secret are set.
    'providers' => [
        'google' => [
            'label' => 'Google', 'client_id' => env('GOOGLE_CLIENT_ID', ''), 'client_secret' => env('GOOGLE_CLIENT_SECRET', ''),
            'authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'userinfo_url' => 'https://openidconnect.googleapis.com/v1/userinfo',
            'scope' => 'openid email profile', 'extra' => ['prompt' => 'select_account'],
            'issuer' => ['https://accounts.google.com', 'accounts.google.com'],
            'jwks_url' => 'https://www.googleapis.com/oauth2/v3/certs',
            'discovery_url' => 'https://accounts.google.com/.well-known/openid-configuration',
        ],
        'facebook' => [
            'label' => 'Facebook', 'client_id' => env('FACEBOOK_CLIENT_ID', ''), 'client_secret' => env('FACEBOOK_CLIENT_SECRET', ''),
            // Keep the Graph API version current (Meta retires versions about two years after release).
            'authorize_url' => 'https://www.facebook.com/' . env('FACEBOOK_GRAPH_VERSION', 'v23.0') . '/dialog/oauth',
            'token_url' => 'https://graph.facebook.com/' . env('FACEBOOK_GRAPH_VERSION', 'v23.0') . '/oauth/access_token',
            'userinfo_url' => 'https://graph.facebook.com/me?fields=id,name,email',
            'scope' => 'email,public_profile', 'extra' => [],
            'appsecret_proof' => true,   // Graph calls carry HMAC-SHA256(access_token, app secret) — enable "Require App Secret" in Meta
        ],
        'linkedin' => [
            'label' => 'LinkedIn', 'client_id' => env('LINKEDIN_CLIENT_ID', ''), 'client_secret' => env('LINKEDIN_CLIENT_SECRET', ''),
            'authorize_url' => 'https://www.linkedin.com/oauth/v2/authorization',
            'token_url' => 'https://www.linkedin.com/oauth/v2/accessToken',
            'userinfo_url' => 'https://api.linkedin.com/v2/userinfo',
            'scope' => 'openid profile email', 'extra' => [],
            'issuer' => ['https://www.linkedin.com'],
            'jwks_url' => 'https://www.linkedin.com/oauth/openid/jwks',
            'discovery_url' => 'https://www.linkedin.com/oauth/.well-known/openid-configuration',
        ],
        // Local testing only: a fake provider served by the app itself (APP_ENV=local and AUTH_DEVMOCK=1).
        'devmock' => [
            'label' => 'Dev sign-in (local only)', 'client_id' => 'devmock', 'client_secret' => 'devmock',
            'authorize_url' => '/dev/oauth', 'token_url' => '', 'userinfo_url' => '', 'scope' => 'openid email profile', 'extra' => [],
        ],
    ],
];
