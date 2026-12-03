<?php
/** IQSkool — English: child profiles, PIN and picture login, trusted devices (step 0.7b). Spec: docs/content-guide.md (kid-friendly words) */
declare(strict_types=1);

return [
    'confirm_first_title' => 'Confirm your email first', 'confirm_first' => 'To keep children safe, a parent confirms their email before adding a child. Open the link we sent to {email}, then come back here. No email? Send it again.',
    // child-facing (short, friendly)
    'login_title' => 'Who is learning today?', 'login_meta' => 'Child sign-in on a family device.',
    'pick_lead' => 'Tap your picture to start.',
    'pin_title' => 'Hi {name}! Type your secret PIN', 'picture_title' => 'Hi {name}! Tap your {n} secret pictures in order',
    'pin_label' => 'Secret PIN', 'go' => "Let's go!", 'not_me' => 'Not you? Pick again',
    'wrong' => "Oops, that's not right. Try again!", 'locked' => 'Too many tries. Take a short break and ask a grown-up for help.',
    'picture_step' => 'Picture {i}', 'clear' => 'Start again', 'chosen' => 'Pictures chosen',
    'no_device' => 'This device is not set up for children yet',
    'no_device_lead' => 'A parent or guardian can set it up in a minute: sign in, open Devices, and choose “Trust this device”.',
    'no_device_cta' => 'Parent sign-in', 'no_children' => 'No children are set up on this device yet. Ask a grown-up to add you.',
    'older' => 'Aged 13 or older with your own email? Use the normal sign-in.',
    'welcome' => 'Welcome back, {name}!', 'signed_out' => 'See you soon!',
    // guardian-facing
    'add_title' => 'Add a child', 'add_lead' => 'Children under 13 (and older children without their own email) sign in on your trusted devices with a PIN or picture password. No email needed.',
    'name' => 'First name or nickname', 'name_hint' => 'Shown to the child and on reports. Avoid surnames.',
    'birth_month' => 'Month of birth', 'birth_year' => 'Year of birth', 'age_range' => 'Children must be 5 to 17.',
    'method' => 'How will they sign in?', 'method_pin' => 'PIN (4–6 numbers)', 'method_pin_hint' => 'Good for ages 8+.',
    'method_picture' => 'Picture password (4 pictures)', 'method_picture_hint' => 'Good for ages 5–8. They tap 4 pictures in order.',
    'pin' => 'Choose a PIN', 'pin_format' => 'Use {min} to {max} numbers.', 'pin_easy' => 'That PIN is too easy to guess (like 1234 or 1111). Try another.',
    'picture_format' => 'Choose {n} pictures, one for each step.', 'picture_easy' => 'Use at least two different pictures.',
    'consent' => 'I am this child’s parent or legal guardian and I agree to the Terms and the Children’s privacy notice for them.',
    'consent_required' => 'Please confirm you are the parent or guardian.',
    'submit_add' => 'Add child', 'added' => '{name} is ready. Set up this device so they can sign in.',
    'change_title' => 'Change {name}’s sign-in', 'submit_change' => 'Save new sign-in', 'changed' => '{name}’s sign-in was changed and unlocked.',
    'not_yours' => 'You can only manage your own children.',
    'children_title' => 'Your children', 'children_lead' => 'Add children, change how they sign in, and see their reports.',
    'add_cta' => 'Add a child', 'none' => 'No children yet. Add your first child to get started.',
    'age' => 'Age {n}', 'band' => 'Band', 'login' => 'Sign-in', 'own_account' => 'Own account (13+)',
    'login_pin' => 'PIN', 'login_picture' => 'Pictures', 'locked_badge' => 'Locked for a few minutes', 'change_login' => 'Change sign-in',
    'reports' => 'Reports', 'devices_title' => 'Trusted devices',
    'devices_lead' => 'Children can only sign in on devices you trust. Trust shared family phones, tablets and computers; remove any you lose or give away.',
    'trust_label' => 'Name this device', 'trust_placeholder' => 'e.g. Family tablet', 'trust_submit' => 'Trust this device',
    'trusted' => 'This device is trusted. Children can now sign in at {url}.', 'this_device' => 'This device',
    'device_added' => 'Trusted {date}', 'device_seen' => 'last used {date}', 'never' => 'never', 'revoke' => 'Remove', 'revoked' => 'Device removed.',
    'no_devices' => 'No trusted devices yet.', 'child_login_link' => 'Open child sign-in',
];
