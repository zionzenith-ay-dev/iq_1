<?php
/** IQSkool — English: shared strings (navigation, footer, buttons, validation, modules). Spec: docs/localisation.md */
declare(strict_types=1);

return [
    'brand' => 'IQSkool',
    'tagline' => 'Learn, practise, compete and teach better — in one safe account.',
    'skip_to_content' => 'Skip to main content',
    'nav' => [
        'label' => 'Main navigation', 'menu' => 'Menu', 'products' => 'Products', 'pricing' => 'Pricing',
        'parents' => 'For parents', 'schools' => 'For schools', 'teachers' => 'For teachers',
        'login' => 'Log in', 'dashboard' => 'My dashboard', 'start' => 'Start free', 'waitlist' => 'Join the pilot', 'search' => 'Search',
    ],
    'modules' => [
        'studymate' => ['name' => 'StudyMate', 'tagline' => 'Top your class', 'description' => 'Personalised practice for Elementary, Middle School, High School and A-Level.'],
        'techkids'  => ['name' => 'TechKids', 'tagline' => 'Build real tech skills', 'description' => '23 project-based courses, from Scratch to AI engineering, IoT and business intelligence.'],
        'examprep'  => ['name' => 'ExamPrep', 'tagline' => 'Walk into the exam hall ready', 'description' => 'CBT simulator and mocks for Common Entrance, BECE, WAEC, NECO, JAMB, IGCSE, A-Level and SAT.'],
        'mindgames' => ['name' => 'MindGames', 'tagline' => 'Play to think', 'description' => 'Chess, Q-Maths Quest, Q-Code Quest, word tiles, Word Grid, Q-Lang, the Weekly Cup and the IQSkool Olympiad.'],
        'olympiad'  => ['name' => 'Olympiad', 'tagline' => 'Compete and get recognised', 'description' => 'Daily challenges to national finals, with ratings and verifiable certificates.'],
        'ednet'     => ['name' => 'EdNet', 'tagline' => 'Grow every educator', 'description' => 'Appraisal, short courses, certification, resources, Ed-Connect and time-saving tools for teachers.'],
        'resources' => ['name' => 'Resource Hub', 'tagline' => 'Books, software and ed-tools', 'description' => 'IQSkool eBooks and workbooks, learning software and trusted partner picks for families and schools.'],
    ],
    'footer' => [
        'products' => 'Products', 'company' => 'Company', 'help' => 'Help', 'legal' => 'Legal',
        'about' => 'About', 'careers' => 'Careers', 'contact' => 'Contact', 'blog' => 'Blog', 'how' => 'How it works',
        'help_centre' => 'Help centre', 'status' => 'Service status', 'changelog' => "What's new",
        'terms' => 'Terms', 'privacy' => 'Privacy', 'cookies' => 'Cookies', 'children_privacy' => "Children's privacy",
        'refunds' => 'Refunds', 'acceptable_use' => 'Acceptable use',
        'note' => 'Built for Nigerian, African and diaspora learners aged 5–18, and the educators who teach them.',
        'copyright' => '© {year} IQSkool. All rights reserved.',
    ],
    'actions' => ['learn_more' => 'Learn more', 'see_pricing' => 'See pricing', 'contact_us' => 'Contact us', 'send' => 'Send',
                  'search' => 'Search', 'back_home' => 'Back to home', 'view_all' => 'View all', 'request_demo' => 'Request a school demo',
                  'close' => 'Close', 'dismiss' => 'Dismiss this message', 'show' => 'Show', 'hide' => 'Hide'],
    'breadcrumbs' => 'Breadcrumb',
    'pagination' => ['label' => 'Pages', 'previous' => 'Previous', 'next' => 'Next', 'page' => 'Page'],
    'stepper' => ['label' => 'Progress', 'step' => 'Step {n} of {total}', 'done' => 'done'],
    'cookies' => ['label' => 'Cookies', 'text' => 'We use only the cookies needed to keep you signed in and protect forms — no advertising or tracking cookies.',
                  'link' => 'Read the cookie notice', 'ok' => 'OK'],
    'status_badge' => ['live' => 'Live', 'coming' => 'Coming soon', 'pilot' => 'Pilot 2027'],
    'tiers' => ['free' => 'Free', 'pro' => 'Pro', 'elite' => 'Elite', 'genius' => 'Genius'],
    'bot' => ['honeypot' => 'Leave this field empty', 'retry' => 'Something went wrong with the form. Please check it and send it again.'],
    'validation' => [
        'required' => 'This field is required.', 'email' => 'Enter a valid email address.', 'phone' => 'Enter a valid phone number.',
        'int' => 'Enter a whole number.', 'min' => 'Must be at least {n} characters.', 'max' => 'Must be at most {n} characters.',
        'in' => 'Choose one of the options.', 'form_errors' => 'Please fix the highlighted fields.',
    ],
    'db_down' => 'Some information is temporarily unavailable. Please try again shortly.',
    'ages' => 'Ages {min}–{max}',
    'errors' => [
        '403' => ['title' => 'You don’t have access to this page', 'text' => 'If you think this is a mistake, sign in with the right account or contact us.'],
        '404' => ['title' => 'We can’t find that page', 'text' => 'The link may be old or mistyped. Try the home page or search.'],
        '419' => ['title' => 'Your session expired', 'text' => 'For your security the form timed out. Go back, refresh the page and try again.'],
        '500' => ['title' => 'Something went wrong', 'text' => 'Our team has been alerted. Please try again in a moment.'],
        '503' => ['title' => 'We’ll be right back', 'text' => 'IQSkool is being updated or is temporarily unavailable. Please try again shortly.'],
        'reference' => 'Reference: {id}',
    ],
    // Strings for page scripts (public/assets/js), passed in <meta name="iqs-i18n">.
    'js' => [
        'saving' => 'Saving…', 'saved' => 'Saved', 'not_saved' => 'Not saved — use the button to save', 'offline_retry' => 'Offline — will try again',
        'unanswered' => '{n} questions are not answered yet. Submit anyway?', 'show_hint' => 'Show a hint', 'read_aloud' => 'Read aloud',
        'run' => 'Run', 'running' => 'Running…', 'too_long' => 'Stopped: it ran for more than 10 seconds.', 'runner_off' => 'Running Python is not available on this device.',
        'add_letter' => 'Add letter', 'shuffle' => 'Shuffle', 'listen' => 'Listen', 'undo' => 'Undo', 'clear' => 'Clear',
        'qc_forward' => 'Forward', 'qc_left' => 'Turn left', 'qc_right' => 'Turn right', 'qc_commands' => 'Commands', 'qc_length' => 'Length',
        'draft_restored' => 'Your unsent notes were restored from this device.',
        'offline_wait' => 'You are offline. Your notes are kept on this device; send them when you are back online.', 'back_online' => 'Back online — you can send now.',
    ],
    'open' => 'Open',
];
