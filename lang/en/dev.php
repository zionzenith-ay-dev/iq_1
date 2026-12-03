<?php
/** IQSkool — Translations (en) — developer hub (/dev): demo accounts and quick facts, for developers only. */
declare(strict_types=1);

return [
    'link' => 'Developers',
    'title' => 'Developer hub',
    'warning' => 'For IQSkool developers and testers only. This page exists on local and staging machines and never in production. Don’t share what is on it.',
    'lead' => 'Demo accounts, one-click sign-in, test payments and quick facts about this machine.',
    // Unlock
    'unlock_title' => 'Developer access',
    'unlock_lead' => 'Enter the developer key for this machine. Ask the tech lead if you don’t have it.',
    'key' => 'Developer key', 'unlock' => 'Open the developer hub',
    'bad_key' => 'That key is not right.', 'too_many' => 'Too many tries. Wait 15 minutes and try again.',
    'unlocked' => 'Developer access is on in this browser for 12 hours.',
    // Sections
    'quick_title' => 'Sign in as a demo role', 'all_accounts' => 'All demo accounts and children',
    'creds_title' => 'Demo credentials',
    'creds' => [
        'password' => ['Password for every demo account', 'IQSkool-Demo-2026'],
        'pin' => ['Demo children (PIN login)', 'PIN 4826, or their picture password'],
        'staff' => ['Staff two-step code', 'composer totp -- admin@demo.iqskool.com'],
        'card' => ['Paystack test card', '4084 0840 8408 4081 · any future expiry · CVV 408 · PIN 0000 · OTP 123456'],
        'nin' => ['Test NIN for the identity check', '12345678901 (any JPEG, PNG or PDF as the ID photo)'],
        'link' => ['Demo eTutor link code', 'DEMETUTRKS'],
    ],
    'walk_title' => 'Walkthroughs', 'walk_flow' => 'Flow', 'walk_steps' => 'Who and where', 'walk_see' => 'What you should see',
    'walks' => [
        ['Escrow, family side', 'parent@ → Payments held', 'Money held, classes released, Raise a problem'],
        ['Deliver and release', 'tutor@ → Sessions → complete with notes; finance@ → Escrow → Release due classes', 'Releasing soon, then a pending payout'],
        ['Pay educators', 'finance@ → Payouts → Approve; admin@ → Payouts to send → Send', 'Pending → Approved → Paid (the approver cannot send)'],
        ['Identity check (KYC)', 'tutor@ → Payouts → Identity check; finance@ → Identity checks → Verify', 'Being checked → Verified; payouts can be sent'],
        ['eTutor prices and shares', 'admin@ → eTutor pricing', 'Prices per level band, shares per tier'],
        ['Find and rate a class', 'parent@ → eTutoring → Find an eTutoring class', 'Checkout at IQSkool’s price; rate once a month'],
        ['Mentoring', 'parent@ → Mentoring → 4 hours × 1 month', 'Subscription active, hours held in escrow'],
        ['Child sign-in', '/child-login on a trusted device', 'Picture or PIN sign-in, child dashboard'],
    ],
    'env_title' => 'This machine',
    'env' => [
        'env' => 'Environment', 'debug' => 'Debug', 'url' => 'App URL', 'php' => 'PHP', 'db' => 'Database',
        'migrations' => 'Migrations applied', 'paystack' => 'Paystack mode', 'payouts' => 'Payout provider', 'kyc' => 'KYC required',
        'mail' => 'Mail driver', 'sms' => 'SMS driver', 'demo_users' => 'Demo accounts', 'key_required' => 'Developer key required',
    ],
    'yes' => 'yes', 'no' => 'no',
    'cmd_title' => 'Commands',
    'cmds' => [
        ['Set up and load demo data', 'composer setup && composer migrate && composer seed-demo'],
        ['All checks before a push', 'composer lint && vendor/bin/phpunit && php scripts/check-architecture.php --base=origin/main'],
        ['Sign-in journeys', 'php scripts/auth-smoke.php http://localhost:8080'],
        ['Page smoke test', 'php scripts/smoke-test.php http://localhost:8080'],
        ['Browser journeys', 'E2E_BASE_URL=http://localhost:8080 npx playwright test --trace off'],
        ['Accessibility', 'node scripts/a11y-check.js http://localhost:8080'],
        ['Newest email / SMS sent', 'php scripts/dev/mail-last.php · php scripts/dev/sms-last.php'],
        ['Monthly eTutor payouts / escrow releases', 'php scripts/etutor-payouts.php · php scripts/escrow-run.php'],
    ],
    'tools_title' => 'Tools and pages',
    'tools' => [
        ['/admin/ui', 'Component gallery (sign in as admin)'],
        ['/dev/login', 'One-click sign-in for every demo account and child'],
        ['/status', 'Service status'],
        ['/developers', 'Public API docs'],
    ],
    'docs_title' => 'Developer docs (in the repository)',
    'docs' => [
        ['docs/demo-accounts.md', 'Every demo account, child and walkthrough'],
        ['docs/local-setup.md', 'Run IQSkool on your machine'],
        ['docs/security-qa-checklist.md', 'Security and QA checklist'],
        ['docs/paystack-integration.md', 'Payments, webhooks, transfers, escrow'],
        ['docs/etutor-payouts.md', 'eTutor prices, shares and payouts'],
    ],
    'lock' => 'Close developer access in this browser', 'locked' => 'Developer access is off in this browser.',
];
