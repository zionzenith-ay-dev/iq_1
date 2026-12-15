<?php
/** IQSkool — Translations (en) — premium mentoring for special students, by approved top-tier EdNet tutors, billed per hour. */
declare(strict_types=1);

return [
    'audiences' => ['special_needs' => 'Special educational needs', 'gifted' => 'Gifted and talented', 'exam_intensive' => 'Intensive exam coaching',
                    'career' => 'Career and university mentoring', 'study_skills' => 'Study skills and confidence'],
    'all_audiences' => 'All kinds of mentoring', 'audience' => 'Who it is for',
    // Tutor
    'tutor_title' => 'Mentoring for special students', 'tutor_lead' => 'Premium one-to-one mentoring, billed per hour ({min}–{max}). Only platinum and gold tutors can apply, and an admin approves each mentor. Families prepay hours; each session you complete is paid from escrow.',
    'your_tier' => 'Your tier: {tier}', 'no_tier' => 'Not in the top tiers', 'mentor_statuses' => ['pending' => 'Application under review', 'approved' => 'Approved mentor', 'rejected' => 'Not approved', 'suspended' => 'Suspended'],
    'not_eligible' => 'Mentoring is open to platinum and gold tutors who have finished the marketplace courses.', 'see_eligibility' => 'See your tier and courses',
    'specialisms' => 'What you can mentor', 'statement' => 'Your experience', 'statement_hint' => 'At least 80 characters: who you have mentored, training (e.g. SEN, gifted education), results.',
    'apply' => 'Apply to mentor', 'applied' => 'Application sent. An admin will review it.', 'pending_note' => 'Your application is with our team. We will let you know.',
    'review_note' => 'Note from the review: {note}', 'err_tier' => 'Only platinum and gold tutors can apply.', 'err_specialisms' => 'Choose at least one kind of mentoring.',
    'err_statement' => 'Tell us about your experience in at least 80 characters.', 'err_already' => 'You have already been reviewed.',
    'new_programme' => 'New mentoring programme', 'edit_programme' => 'Edit programme', 'title' => 'Programme name', 'subject' => 'Subject (optional)',
    'description' => 'What families get', 'description_hint' => 'How sessions work, what you focus on, and how you report progress.',
    'hourly_rate' => 'Hourly rate (₦)', 'session_minutes' => 'Session length', 'max_mentees' => 'Places', 'status' => 'Status',
    'offer_statuses' => ['open' => 'Open to families', 'paused' => 'Paused', 'closed' => 'Closed'], 'save' => 'Save programme', 'saved' => 'Programme saved.', 'edit' => 'Edit',
    'err_not_approved' => 'Only approved mentors can create programmes.', 'err_title' => 'Give the programme a name (5–120 characters).', 'err_audience' => 'Choose who it is for.',
    'err_description' => 'Describe the programme in at least 40 characters.', 'err_rate' => 'The hourly rate must be between {min} and {max}.',
    'err_minutes' => 'Choose a session length.', 'err_max' => 'Places must be between 1 and 10.',
    'mentees' => 'Your mentees', 'no_mentees' => 'No mentees yet.', 'mentees_n' => '{n} of {max} places taken',
    'schedule' => 'Schedule session', 'scheduled' => 'Session scheduled. The family has been told.', 'upcoming' => 'Upcoming sessions', 'no_upcoming' => 'No sessions scheduled.',
    'complete' => 'Complete session', 'completed' => 'Session completed. It is paid after the family’s dispute window.', 'session_cancelled' => 'Session cancelled; its time can be booked again.',
    'err_sub' => 'Choose an active mentee.', 'err_hours_left' => 'That is more time than the family has left ({n} minutes).',
    // Family
    'family_title' => 'Mentoring', 'family_lead' => 'One-to-one mentoring by our top-rated, admin-approved tutors — for children with special educational needs, gifted children, intensive exam coaching, and career or study-skills mentoring. You buy hours per month; payment is held until each session is delivered, and unused hours come back to you.',
    'safeguard_note' => 'All mentors are platinum or gold EdNet tutors with safeguarding training, approved by our team. Sessions are online and their notes are shared with you.',
    'programmes' => 'Mentoring programmes', 'no_programmes' => 'No programmes match yet. Try another kind of mentoring.',
    'per_hour' => '{amount} per hour', 'session_len' => '{n}-minute sessions', 'places' => '{n} places left', 'full' => 'This programme is full.',
    'hours_per_month' => 'Hours per month', 'months' => 'For', 'hours_n' => '{n} hours a month', 'months_n' => '{n} months', 'months_n_one' => '1 month', 'minutes_n' => '{n} minutes',
    'needs_note' => 'Anything the mentor should know', 'subscribe' => 'Continue to payment',
    'my_subs' => 'Your mentoring', 'statuses' => ['pending_payment' => 'Waiting for payment', 'active' => 'Active', 'ended' => 'Ended', 'cancelled' => 'Cancelled'],
    'plan_line' => '{hours} h/month × {months} month(s) at {rate}/h = {total}', 'hours_used' => '{used} h done, {booked} h booked of {of} h',
    'cancel_request' => 'Cancel request', 'cancelled' => 'Request cancelled.', 'see_escrow' => 'See what has been released',
    'err_closed' => 'This programme is not taking families right now.', 'err_plan' => 'Choose the hours and months.', 'err_already_in' => 'Your child is already in this programme.',
    'err_full' => 'This programme is full.', 'err_not_found' => 'That could not be found.',
    'line' => 'Mentoring: {title} with {tutor} — {hours} h/month × {months} month(s) at {rate}/h',
    // Admin
    'admin_title' => 'Mentors', 'admin_lead' => 'Platinum and gold tutors who want to offer premium mentoring. Approve only tutors whose experience fits the specialisms they chose; approval needs them to still be top tier.',
    'admin_none' => 'No applications yet.', 'note' => 'Note (needed to reject or suspend)', 'approve' => 'Approve', 'reject' => 'Reject', 'suspend' => 'Suspend',
    'reviewed' => 'Saved.', 'err_tier_now' => 'This tutor is no longer platinum or gold.', 'err_note' => 'Add a short note explaining the decision.',
    // Notifications
    'n_review_title' => 'Your mentoring application', 'n_review' => ['approved' => 'You are approved to mentor. Create your first programme.', 'rejected' => 'Your application was not approved this time.', 'suspended' => 'Your mentoring has been suspended. Your programmes are paused.'],
    'n_paid_title' => 'New mentee', 'n_paid_body' => '{name}’s family has paid for mentoring. Schedule the first session.',
    'n_session_title' => 'Mentoring session booked', 'n_session_body' => '{name}: {when}.',
];
