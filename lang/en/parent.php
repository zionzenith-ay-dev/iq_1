<?php
/** IQSkool — parent and guardian dashboard copy: the home overview (step 0.8), child progress, approvals, consents, wellbeing, the AI helper and the weekly report (step 1.5). */
declare(strict_types=1);

return [
    'home_title' => 'Your family', 'home_lead' => 'Each child’s plan and learning this week, and anything that needs you.',
    'no_children' => 'Add your first child to get started. Children under 13 sign in with a PIN or picture password on a device you trust.',
    'add_child' => 'Add a child', 'this_week' => 'This week', 'minutes' => '{n} min', 'streak' => '{n}-day streak', 'mastered' => '{n} topics mastered',
    'plan' => 'Plan: {plan}', 'plan_until' => 'until {date}', 'open_reports' => 'Reports',
    'alert_consent' => '{name} can’t study until you give consent.', 'alert_consent_action' => 'Give consent',
    'alert_ending' => '{name}’s {plan} plan ends on {date}.', 'alert_ending_action' => 'Extend the plan',
    'alert_locked' => '{name}’s sign-in is locked after wrong tries. Set a new PIN or pictures to unlock it.', 'alert_locked_action' => 'Manage sign-in',
    'alert_none' => 'Nothing needs you right now.', 'needs_you' => 'Needs you',
    'quick' => 'Quick links', 'q_children' => 'Children and sign-in', 'q_devices' => 'Trusted devices', 'q_reports' => 'Reports', 'q_tutors' => 'Find a tutor',
    'q_billing' => 'Plans and billing', 'q_courses' => 'Courses for parents',

    // One child (/parent/child)
    'choose_child' => 'Child', 'show' => 'Show', 'child_week' => 'This week', 'w_minutes' => 'Minutes learning', 'w_days' => 'Active days',
    'w_accuracy' => 'Practice accuracy', 'w_mastered' => 'Topics mastered', 'na' => '—',
    'sm_title' => 'StudyMate subjects', 'sm_none' => 'No StudyMate topics started yet.', 'sm_row' => '{mastered} of {topics} topics mastered · best score {best}',
    'tk_title' => 'TechKids courses', 'tk_none' => 'No TechKids course started yet.', 'tk_status' => ['active' => 'In progress', 'completed' => 'Completed', 'paused' => 'Paused'],
    'ep_title' => 'ExamPrep mocks', 'ep_none' => 'No mock taken yet.', 'ep_row' => '{exam}: {pct}% on {date}',
    'mg_title' => 'MindGames', 'mg_rating' => 'IQ-Chess rating against the computer: {n}', 'mg_none' => 'No IQ-Chess games yet.',
    'ol_title' => 'Olympiad', 'ol_none' => 'No contest entered yet.', 'ol_row' => '{name}: {score} points{award}',
    'rw_title' => 'Rewards', 'rw_row' => 'Level {level} · {xp} XP · {badges} badges',
    'full_report' => 'Full report and sharing',

    // Approvals (/parent/approvals)
    'ap_title' => 'Waiting for you', 'ap_lead' => 'A teacher added your child to a class. Approve it and the teacher can see your child’s progress in their subjects; decline it and your child leaves the class.',
    'ap_none' => 'Nothing to approve.', 'ap_row' => '{child} was added to {class} at {school}', 'ap_teacher' => 'Teacher: {name}',
    'ap_approve' => 'Approve', 'ap_decline' => 'Decline', 'ap_approved' => 'Approved. The teacher can now see {child}’s progress.', 'ap_declined' => 'Declined. {child} has left the class.',
    'ap_missing' => 'That request is no longer waiting.',

    // Consents (/parent/consent)
    'cn_title' => 'Consents', 'cn_lead' => 'What you have agreed to for each child. Withdrawing a consent switches that feature off straight away; withdrawing account consent pauses your child’s access until you give it again.',
    'cn_scope' => ['account' => 'IQSkool account', 'ai_helper' => 'AI study helper questions', 'class_link' => 'Sharing progress with classes', 'voice' => 'Voice practice'],
    'cn_granted' => 'Given {date}', 'cn_revoked' => 'Withdrawn {date}', 'cn_withdraw' => 'Withdraw', 'cn_confirm' => 'Withdraw this consent?',
    'cn_done' => 'Consent withdrawn.', 'cn_failed' => 'That consent can’t be withdrawn here.', 'cn_none' => 'No consents recorded yet.',
    'cn_policy' => 'Policy {policy} v{version}',

    // Wellbeing (/parent/wellbeing)
    'wb_title' => 'Wellbeing settings', 'wb_lead' => 'Healthy limits for each child. IQSkool stops new learning when the daily time is used or during bedtime, and tells your child why.',
    'wb_limit' => 'Daily learning time', 'wb_no_limit' => 'No limit', 'wb_minutes' => '{n} minutes', 'wb_bedtime_start' => 'Bedtime starts', 'wb_bedtime_end' => 'Bedtime ends',
    'wb_bedtime_hint' => 'Lagos time. Leave both empty for no bedtime.', 'wb_bedtime_both' => 'Set both bedtime times (as HH:MM), or leave both empty.',
    'wb_leaderboards' => 'Show my child’s first name on leaderboards', 'wb_chat' => 'Allow moderated class chat (13 and over only)',
    'wb_chat_off' => 'Chat isn’t available for children under 13.', 'wb_save' => 'Save settings', 'wb_saved' => 'Settings saved for {child}.',

    // AI helper (/parent/ai)
    'ai_title' => 'AI study helper', 'ai_lead' => 'For children aged 12 to 17. With your permission the helper answers questions with hints from IQSkool lessons — it never gives answers, never runs during tests, and anything worrying goes to our safeguarding team.',
    'ai_none' => 'The AI helper is for children aged 12 to 17. Younger children get hints written by our teachers instead.',
    'ai_use' => 'Last 30 days: {c} conversations, {q} questions', 'ai_on' => 'On', 'ai_off' => 'Off',

    // Weekly report email
    'wr_subject' => 'Your IQSkool weekly report', 'wr_intro' => 'Here is what your children learned this week.',
    'wr_child' => '{name}: {minutes} minutes on {days} days, {mastered} topics mastered{accuracy}.', 'wr_accuracy' => ', {n}% right in practice',
    'wr_strengths' => 'Going well: {list}.', 'wr_focus' => 'Worth practising: {list}.', 'wr_quiet' => '{name} didn’t study this week. A few minutes a day makes a big difference.',
];
