<?php
/** IQSkool — English: safety reports and the safeguarding console (step 0.10). Spec: docs/safeguarding-and-child-safety.md */
declare(strict_types=1);

return [
    // report form (everyone, children included)
    'report_title' => 'Report a concern', 'report_lead' => 'Tell us if something online made you feel unsafe or worried. A trained person reads every report.',
    'report_child_lead' => 'If something made you feel unsafe, tell us here. You can also tell your parent or teacher.',
    'what' => 'What is it about?', 'details' => 'What happened? (optional)', 'send' => 'Send report',
    'categories' => ['harm' => 'Someone may be hurt or in danger', 'self_harm' => 'Someone may hurt themselves', 'grooming' => 'An adult is asking for private contact or photos',
                     'bullying' => 'Bullying or unkind messages', 'inappropriate' => 'Rude or grown-up content', 'privacy' => 'Personal details shared', 'other' => 'Something else'],
    'thanks' => 'Thank you for telling us. A trained person will look at this soon.', 'thanks_urgent' => 'Thank you. Our safeguarding team will look at this within the hour.',
    'emergency' => 'If someone is in immediate danger, call 112 now.',
    'bad_category' => 'Choose what the report is about.', 'say_more' => 'Tell us a little about what happened.', 'too_many' => 'You’ve sent several reports in a short time. Please wait a little.',
    // queue
    'queue_title' => 'Safeguarding queue', 'queue_lead' => 'Urgent: review within 1 hour, 24/7. High: triage within 4 hours. Normal: within 24 hours.',
    'risk' => 'Risk', 'risks' => ['urgent' => 'Urgent', 'high' => 'High', 'normal' => 'Normal'], 'overdue' => 'Overdue', 'due_in' => 'Due in {time}', 'overdue_by' => 'Overdue by {time}',
    'acted' => 'Being handled', 'no_reports' => 'Nothing waiting. Well done.', 'open' => 'Open', 'all' => 'All', 'filter' => 'Filter', 'reported' => 'Reported',
    'minutes' => '{n} min', 'hours' => '{n} h',
    // report detail
    'reports_title' => 'Safety reports', 'reports_lead' => 'Open a report from the queue to act on it. Every action is recorded.', 'back' => 'Back to the queue',
    'from' => 'From', 'about' => 'About', 'system' => 'Automatic check', 'case' => 'Case', 'case_statuses' => ['open' => 'Open', 'escalated' => 'Escalated to DSL', 'closed' => 'Closed'],
    'timeline' => 'What has been done', 'no_actions' => 'No actions yet.', 'act' => 'Take action', 'action' => 'Action', 'notes' => 'Notes', 'outcome' => 'Outcome (when closing)',
    'record' => 'Record action', 'reporter_types' => ['user' => 'Adult account', 'learner' => 'Child', 'system' => 'Automatic', 'ai' => 'AI safety check'],
    'actions' => ['triage' => 'Triage (take ownership)', 'note' => 'Add a note', 'escalate' => 'Escalate to the DSL', 'contact_guardian' => 'Contacted the guardian or school',
                  'hide_content' => 'Hide the content', 'warn' => 'Warn the account', 'restrict' => 'Restrict features', 'suspend' => 'Suspend the reported adult account',
                  'refer' => 'Refer to authorities', 'close' => 'Close the case'],
    'outcomes' => ['no_concern' => 'No concern found', 'advice_given' => 'Advice given', 'content_removed' => 'Content removed', 'account_restricted' => 'Account restricted',
                   'account_suspended' => 'Account suspended', 'referred' => 'Referred to authorities', 'duplicate' => 'Duplicate report'],
    'report_missing' => 'That report doesn’t exist.', 'bad_action' => 'Choose an action from the list.', 'case_closed' => 'This case is closed.',
    'notes_needed' => 'Add notes for this action.', 'outcome_needed' => 'Choose an outcome to close the case.', 'suspend_users_only' => 'Only an adult account that was reported can be suspended.',
    'action_saved' => 'Action recorded.',
    // incidents
    'incidents_title' => 'Incidents', 'incidents_lead' => 'Every case, with its owner, actions and referrals. Closed cases stay for the record.',
    'owner' => 'Owner', 'opened' => 'Opened', 'referrals' => 'Referrals', 'no_cases' => 'No cases.', 'view' => 'View', 'status' => 'Status',
    // consents
    'consents_title' => 'Consents', 'consents_lead' => 'Look up a child’s consent records by learner ID or the guardian’s email. Look-ups are recorded.',
    'lookup' => 'Learner ID or guardian email', 'search' => 'Look up', 'scope' => 'Scope', 'method' => 'Method', 'granted' => 'Given', 'revoked' => 'Withdrawn',
    'active' => 'Active', 'policy' => 'Policy', 'no_consents' => 'No consent records found.', 'revoke' => 'Withdraw consent', 'reason' => 'Reason (recorded)',
    'revoke_note' => 'Use this after a dispute — for example, the person who consented was not the child’s guardian. Features that need it stop at once.',
    'reason_needed' => 'Give a reason (at least 5 characters).', 'consent_missing' => 'That consent is not active.', 'consent_revoked' => 'Consent withdrawn.',
    'methods' => ['card_check' => 'Card check', 'otp_verified_phone' => 'Phone code', 'school_agent' => 'School as agent', 'id_check' => 'ID check',
                  'guardian_email_link' => 'Email link to guardian', 'guardian_account' => 'Guardian’s own account'],
];
