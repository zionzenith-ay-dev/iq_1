<?php
/** IQSkool — English: support desk (step 0.10). Spec: docs/roles.md §3 */
declare(strict_types=1);

return [
    'desk_title' => 'Support desk', 'desk_lead' => 'Reply within 24 hours (48 for general contact and school demos). Replies are emailed; notes stay internal.',
    'kind' => 'Type', 'kinds' => ['contact' => 'Contact', 'school_demo' => 'School demo', 'support' => 'Support', 'billing' => 'Billing', 'privacy' => 'Privacy'],
    'status' => 'Status', 'statuses' => ['new' => 'New', 'open' => 'Open', 'pending' => 'Waiting for customer', 'closed' => 'Closed'], 'not_closed' => 'Not closed', 'all' => 'All',
    'filter' => 'Filter', 'subject' => 'Subject', 'from' => 'From', 'waiting' => 'Waiting', 'hours' => '{n} h', 'overdue' => 'Reply overdue', 'assignee' => 'Assigned to',
    'no_tickets' => 'No tickets.', 'open' => 'Open', 'back' => 'Back to the desk', 'unassigned' => 'Unassigned',
    'conversation' => 'Conversation', 'customer' => 'Customer', 'internal' => 'Internal note', 'reply' => 'Reply', 'body' => 'Message',
    'macro' => 'Canned reply', 'macro_none' => 'None — write your own', 'note_only' => 'Internal note (not emailed)', 'set_status' => 'Then set status to', 'send' => 'Send',
    'macros' => [
        'thanks' => 'Thank you for getting in touch. We’re looking into this and will reply within one working day.',
        'verify_email' => 'We’ve sent a new verification link to your email. It works for 24 hours. Please check your spam folder too.',
        'payment_help' => 'Payments are one-off for 3, 6 or 12 months and never renew on their own. If a payment failed, you haven’t been charged — you can try again from Billing.',
        'privacy_request' => 'We’ve received your privacy request. You can download your data or ask for deletion yourself from Account → Privacy; we complete deletion within 30 days.',
        'school_demo' => 'Thank you for your interest. We’d love to show your team IQSkool. Which days next week suit you for a 30-minute call?',
    ],
    'ticket_missing' => 'That ticket doesn’t exist.', 'body_needed' => 'Write a message.', 'replied' => 'Reply sent.', 'noted' => 'Note added.', 'not_emailed' => 'Saved, but there is no email address to send it to.',
    // users
    'users_title' => 'Account look-up', 'users_lead' => 'Read-only. Search by exact email, or by name for adults. Every look-up is recorded. Children’s learning data is not shown here.',
    'lookup' => 'Email or name', 'search' => 'Look up', 'no_users' => 'No accounts found.', 'name' => 'Name', 'role' => 'Role', 'verified' => 'Email verified',
    'yes' => 'Yes', 'no' => 'No', 'children' => 'Children', 'two_step' => 'Two-step verification', 'joined' => 'Joined', 'last_seen' => 'Last sign-in', 'never' => 'Never',
    'open_tickets' => 'Open tickets', 'deletion' => 'Deletion scheduled', 'resend' => 'Resend verification email', 'resent' => 'Verification email sent.',
    'resend_failed' => 'Can’t resend: the account is already verified, has no email, or was sent several emails in the last hour.',
    // schools
    'schools_title' => 'School onboarding', 'schools_lead' => 'Demo requests from schools, and schools waiting for an admin to verify them.',
    'requests' => 'Demo requests', 'no_requests' => 'No open demo requests.', 'unverified' => 'Waiting for verification', 'no_unverified' => 'Every school is verified.',
    'verify_note' => 'Check the school’s registration, then ask an admin to verify it in Organisations.', 'organisation' => 'Organisation',
    // help articles
    'help_title' => 'Help articles', 'help_lead' => 'Articles in the public help centre. They are edited as reviewed content (lang/en/help.php) so every change is checked before it goes live.',
    'category' => 'Category', 'paragraphs' => '{n} paragraphs', 'view' => 'View', 'how_to_edit' => 'To change an article: send the new wording to the content team; it goes live with the next release.',
];
