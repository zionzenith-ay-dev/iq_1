<?php
/** IQSkool — English: help centre articles (pre-launch set). */
declare(strict_types=1);

return [
    'meta' => ['title' => 'Help centre', 'description' => 'Answers about IQSkool accounts, plans, safety and learning.'],
    'title' => 'Help centre', 'intro' => 'Answers to common questions. Can’t find what you need? Contact us.',
    'helpful' => 'Still need help?', 'not_found' => 'Article not found.',
    'categories' => ['getting-started' => 'Getting started', 'plans' => 'Plans and payments', 'safety' => 'Safety and privacy', 'learning' => 'Learning'],
    'articles' => [
        'what-is-iqskool' => ['category' => 'getting-started', 'title' => 'What is IQSkool?', 'body' => ['IQSkool is one safe account for learners aged 5–18 and their educators, with StudyMate, TechKids, ExamPrep, MindGames, Olympiad, EdNet and the Resource Hub.', 'It launches in Nigeria on 1 January 2027. Pilot families and schools are joining now.']],
        'add-children' => ['category' => 'getting-started', 'title' => 'How do I add my children?', 'body' => ['After you create your account, choose “Add a child” and enter their first name, birth month and year, and class.', 'Then give consent and set a PIN or picture password so they can sign in on a device you trust.']],
        'which-plan' => ['category' => 'plans', 'title' => 'Which plan should I choose?', 'body' => ['One child: Pro (₦4,500), Elite (₦6,500) or Genius (₦9,000) per month for StudyMate and MindGames. TechKids courses are add-ons with their own one-off fee.', 'Two children: Family (₦7,500/month). Three to five children: Family Plus (₦12,500/month).', 'Save 10% on 6 months and 20% on 12 months.']],
        'payment-methods' => ['category' => 'plans', 'title' => 'How can I pay?', 'body' => ['Card, bank transfer or USSD. Schools can pay by invoice, per term.']],
        'child-safety' => ['category' => 'safety', 'title' => 'How does IQSkool keep children safe?', 'body' => ['No adverts or shopping links for children, no free chat for under-13s, games only within the child’s age band, and parent controls for screen time and features.', 'Our safeguarding team reviews every report, and urgent concerns within one hour.']],
        'data-download-delete' => ['category' => 'safety', 'title' => 'Can I download or delete my child’s data?', 'body' => ['Yes. From your privacy settings you can download all data or ask for deletion. Deletion is completed within 30 days.']],
        'offline-learning' => ['category' => 'learning', 'title' => 'Can my child learn offline?', 'body' => ['Yes. The next week of lessons and practice can be downloaded and works without data; answers sync when you are back online.']],
        'ai-study-buddy' => ['category' => 'learning', 'title' => 'What is the AI study buddy?', 'body' => ['A helper for learners aged 13+ that asks guiding questions instead of giving answers. It is off until a parent turns it on, and it runs on IQSkool’s own servers.']],
    ],
];
