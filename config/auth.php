<?php
/**
 * IQSkool — authentication settings. Secrets come from the environment only.
 * Spec: docs/auth-guide.md · docs/security.md
 */
declare(strict_types=1);

return [
    // Roles people may choose when they register themselves. Staff, judges, sponsors and authors are invited.
    'registerable_roles' => ['parent', 'student', 'teacher', 'tutor', 'school', 'club'],
    'min_student_age'    => 13,        // under-13s are added by a parent or school, never self-registered
    'adult_age'          => 18,        // students under 18 need guardian consent by email
    'password_min'       => 10,
    'password_max'       => 128,
    'max_failed_logins'  => 8,         // then the account is locked for lockout_minutes
    'lockout_minutes'    => 15,
    'login_rate_limit'   => [10, 900], // per IP + email per 15 minutes
    'register_rate_limit'=> [5, 3600], // per IP per hour
    'rate_limit_scale'   => env('APP_ENV', 'production') === 'local' ? 10 : 1,   // looser limits for local testing only
    'token_ttl' => ['verify_email' => 86400, 'reset_password' => 1800, 'guardian_consent' => 7 * 86400],
    'staff_2fa_required' => env('STAFF_2FA_REQUIRED', '1') === '1',
    'session_idle_minutes' => ['staff' => 30, 'default' => 720],
    'redirect_base' => rtrim((string) env('APP_URL', 'http://localhost:8080'), '/'),

    // OAuth / OpenID Connect providers. A provider is shown only when its client ID and secret are set.
    'providers' => [
        'google' => [
            'label' => 'Google', 'client_id' => env('GOOGLE_CLIENT_ID', ''), 'client_secret' => env('GOOGLE_CLIENT_SECRET', ''),
            'authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'userinfo_url' => 'https://openidconnect.googleapis.com/v1/userinfo',
            'scope' => 'openid email profile', 'extra' => ['prompt' => 'select_account'],
        ],
        'facebook' => [
            'label' => 'Facebook', 'client_id' => env('FACEBOOK_CLIENT_ID', ''), 'client_secret' => env('FACEBOOK_CLIENT_SECRET', ''),
            // Keep the Graph API version current (Meta retires versions about two years after release).
            'authorize_url' => 'https://www.facebook.com/' . env('FACEBOOK_GRAPH_VERSION', 'v23.0') . '/dialog/oauth',
            'token_url' => 'https://graph.facebook.com/' . env('FACEBOOK_GRAPH_VERSION', 'v23.0') . '/oauth/access_token',
            'userinfo_url' => 'https://graph.facebook.com/me?fields=id,name,email',
            'scope' => 'email,public_profile', 'extra' => [],
        ],
        'linkedin' => [
            'label' => 'LinkedIn', 'client_id' => env('LINKEDIN_CLIENT_ID', ''), 'client_secret' => env('LINKEDIN_CLIENT_SECRET', ''),
            'authorize_url' => 'https://www.linkedin.com/oauth/v2/authorization',
            'token_url' => 'https://www.linkedin.com/oauth/v2/accessToken',
            'userinfo_url' => 'https://api.linkedin.com/v2/userinfo',
            'scope' => 'openid profile email', 'extra' => [],
        ],
        // Local testing only: a fake provider served by the app itself (APP_ENV=local and AUTH_DEVMOCK=1).
        'devmock' => [
            'label' => 'Dev sign-in (local only)', 'client_id' => 'devmock', 'client_secret' => 'devmock',
            'authorize_url' => '/dev/oauth', 'token_url' => '', 'userinfo_url' => '', 'scope' => 'openid email profile', 'extra' => [],
        ],
    ],
];
