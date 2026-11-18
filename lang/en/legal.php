<?php
/** IQSkool — English: legal pages. DRAFTS (version 0.1) pending legal review before launch. */
declare(strict_types=1);

$draft = 'Draft version 0.1 (November 2026) — pending legal review before IQSkool launches.';
return [
    'draft' => $draft,
    'summary_title' => 'In short',
    'pages' => [
        'terms' => ['title' => 'Terms of service', 'summary' => ['IQSkool is a learning service for families, schools and educators.', 'Adults are responsible for children’s accounts.', 'Plans renew until cancelled; you can cancel any time.', 'Be kind and safe; we may suspend accounts that put children at risk.'],
            'sections' => [['h' => 'Who we are', 'p' => 'IQSkool provides online learning, practice, games, competitions and educator tools.'],
                           ['h' => 'Accounts', 'p' => 'Adults create accounts. Children under 13 use profiles created by a parent, guardian or school, with consent.'],
                           ['h' => 'Plans and payments', 'p' => 'Paid plans are billed in advance for the chosen period and renew automatically until cancelled. Prices are shown in naira on the pricing page.'],
                           ['h' => 'Acceptable use', 'p' => 'You agree to follow the acceptable use policy.'],
                           ['h' => 'Content and intellectual property', 'p' => 'IQSkool content is licensed for personal and school learning use. Learners own their projects.'],
                           ['h' => 'Changes and contact', 'p' => 'We will tell you about important changes. Questions: see the contact page.']]],
        'privacy' => ['title' => 'Privacy notice', 'summary' => ['We collect only what we need to teach and keep children safe.', 'We never sell personal data or show ads to children.', 'AI runs on our own servers; data does not go to outside AI services.', 'You can download or delete your data.'],
            'sections' => [['h' => 'What we collect', 'p' => 'Adults: name, email or phone, billing details (payments are handled by our payment providers). Children: first name or nickname, birth year and month, class, and learning progress.'],
                           ['h' => 'Why', 'p' => 'To provide learning, show progress to parents and teachers, keep the service safe, and meet legal duties.'],
                           ['h' => 'Sharing', 'p' => 'With your child’s school only with your consent; with service providers under contract (hosting, payments, messaging); never for advertising.'],
                           ['h' => 'Your rights', 'p' => 'Access, correction, export, deletion and withdrawal of consent — under the Nigeria Data Protection Act 2023 and, where relevant, UK/EU GDPR and COPPA.'],
                           ['h' => 'Retention', 'p' => 'We keep data while the account is active and delete or anonymise it afterwards, as set out in our retention rules.'],
                           ['h' => 'Contact our Data Protection Officer', 'p' => 'Use the contact page and choose “Privacy request”.']]],
        'cookies' => ['title' => 'Cookie notice', 'summary' => ['We use only the cookies needed to run the site and keep you signed in.', 'No advertising or tracking cookies.'],
            'sections' => [['h' => 'Essential cookies', 'p' => 'A session cookie (iqs_session) to keep you signed in and protect forms, and a trusted-device cookie for children’s PIN sign-in.'],
                           ['h' => 'Analytics', 'p' => 'We measure usage with our own privacy-friendly analytics; no third-party trackers on children’s pages.']]],
        'children-privacy' => ['title' => 'Children’s privacy (for parents)', 'summary' => ['You create and control your child’s profile.', 'Your child has no public profile and no free chat under 13.', 'You can see, download or delete your child’s data at any time.'],
            'sections' => [['h' => 'Consent', 'p' => 'We ask for your verified consent before a child under 13 can use IQSkool, and separately for optional features such as the AI study buddy or voice practice.'],
                           ['h' => 'What children see', 'p' => 'No adverts, no shopping links, no contact from strangers, and age-appropriate content for their band.'],
                           ['h' => 'Safety team', 'p' => 'Every report is reviewed by our safeguarding team; urgent concerns within one hour.']]],
        'refunds' => ['title' => 'Refund policy', 'summary' => ['Full refund within 7 days of your first payment.', 'After that, cancel any time and keep access until the end of the period.'],
            'sections' => [['h' => 'First payment', 'p' => 'If IQSkool is not right for you, request a refund within 7 days of your first payment.'],
                           ['h' => 'Renewals', 'p' => 'Cancel before the renewal date to avoid the next charge. Unusual cases are reviewed individually.'],
                           ['h' => 'Schools', 'p' => 'School licences follow the terms in the school order form.']]],
        'acceptable-use' => ['title' => 'Acceptable use policy', 'summary' => ['Be kind, honest and safe.', 'No cheating in contests, no sharing others’ data, no harmful content.'],
            'sections' => [['h' => 'Do', 'p' => 'Use IQSkool to learn, teach and compete fairly. Report anything unsafe.'],
                           ['h' => 'Don’t', 'p' => 'Harass anyone, share personal details, upload harmful content, cheat in contests, attack the service or misuse others’ accounts.'],
                           ['h' => 'Consequences', 'p' => 'We may remove content, restrict features or close accounts, and inform parents, schools or authorities where required.']]],
    ],
];
