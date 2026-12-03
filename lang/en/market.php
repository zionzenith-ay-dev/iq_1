<?php
/** IQSkool — English: tutor marketplace (eligibility, listing, subjects, matching, earnings). Spec: docs/billing.md §9c */
declare(strict_types=1);

return [
    'tiers' => ['platinum' => 'Platinum (top 3%)', 'gold' => 'Gold (top 10%)', 'silver' => 'Silver (top 20%)'],
    'tier_short' => ['platinum' => 'Platinum', 'gold' => 'Gold', 'silver' => 'Silver'],
    'home_title' => 'Your tutor marketplace status', 'home_lead' => 'The top 20% of appraised tutors who have completed the required courses can publish StudyMate subjects (and earn royalties) and take learners for live tutoring.',
    'eligible' => 'You are eligible: {tier}', 'not_eligible' => 'Not eligible yet',
    'criteria' => 'What you need', 'c_appraisal' => 'A signed-off appraisal by a school or the IQSkool tutor network (self-appraisals don’t count)',
    'c_rank' => 'An appraisal score in the top 20% of appraised educators', 'c_courses' => 'Required courses completed: {list}',
    'score' => 'Appraisal score {score} / 4 · rank {rank} of {total} (top {pct}%)', 'no_score' => 'No signed-off appraisal yet.',
    'perks' => 'Your tier', 'perk_royalty' => 'Royalty share: {pct}% of the plan revenue your subjects earn', 'perk_fee' => 'Tutoring platform fee: {pct}%', 'perk_max' => 'Up to {n} live learners',
    'reasons' => ['no_appraisal' => 'You need a signed-off appraisal from a school or the IQSkool tutor network.', 'not_top' => 'Your appraisal score is not in the top 20% yet. Complete your development goals and ask for a new appraisal.',
                  'courses' => 'Complete the required courses first.'],
    'take_course' => 'Book course', 'stats_learners' => 'Live learners', 'stats_subjects' => 'Published subjects', 'stats_pending' => 'Pending earnings',
    // listing
    'listing_title' => 'Live tutoring listing', 'listing_lead' => 'Parents find you by exam. Bookings run for 3 or 6 months and are paid upfront through IQSkool; you are paid monthly.',
    'headline' => 'Headline', 'headline_ph' => 'e.g. WAEC Mathematics specialist, 12 years teaching', 'bio' => 'About you (shown to parents)', 'exams' => 'Exams you prepare learners for',
    'subjects' => 'Subjects (comma separated)', 'rate' => 'Monthly rate (₦)', 'sessions' => 'Sessions per week', 'max_students' => 'Maximum learners',
    'save' => 'Save', 'activate' => 'Save and go live', 'pause' => 'Pause listing', 'saved' => 'Listing saved.', 'status' => 'Status',
    'statuses' => ['draft' => 'Draft', 'active' => 'Live', 'paused' => 'Paused', 'suspended' => 'Suspended'],
    'choose_exams' => 'Choose at least one exam.', 'rate_range' => 'Set a monthly rate between {min} and {max}.', 'not_eligible_yet' => 'Only eligible tutors can do this — see your status on the tutor home.',
    // subjects
    'subjects_title' => 'My StudyMate subjects', 'subjects_lead' => 'Create a subject for a StudyMate level (and an exam if you like). After review it appears for learners on plans that include tutor subjects, and you earn a share of their plan revenue based on how much they use it.',
    'new_subject' => 'New subject', 'title' => 'Subject title', 'level' => 'StudyMate level', 'exam' => 'Exam (optional)', 'summary' => 'Summary for learners and parents',
    'units' => 'Units (one per line, at least 3)', 'units_min' => 'Add at least 3 units, one per line.', 'save_draft' => 'Save draft', 'submit_review' => 'Submit for review',
    'subject_saved' => 'Subject saved.', 'subject_submitted' => 'Submitted for review. Reviewers check accuracy, safety and level.', 'none_subjects' => 'No subjects yet.',
    'subject_statuses' => ['draft' => 'Draft', 'review' => 'In review', 'published' => 'Published', 'rejected' => 'Changes requested', 'retired' => 'Retired'],
    'review_note' => 'Reviewer note', 'units_n' => '{n} units', 'edit' => 'Edit',
    // review (author)
    'review_title' => 'Tutor subjects waiting for review', 'review_lead' => 'Check accuracy, age-appropriateness, curriculum fit and safeguarding before publishing.',
    'approve' => 'Publish', 'reject' => 'Request changes', 'note' => 'Note to the tutor', 'reviewed' => 'Review saved.', 'none_review' => 'Nothing waiting for review.', 'by' => 'by {name}',
    // learner tutor subjects
    'learn_title' => 'Subjects by IQSkool tutors', 'learn_lead' => 'Extra StudyMate subjects created by top-appraised tutors and reviewed by our content team.',
    'complete_unit' => 'Mark unit done', 'unit_done' => 'Unit recorded. Keep going!', 'none_published' => 'No tutor subjects for your level yet.',
    // matching
    'find_title' => 'Find a tutor', 'find_lead' => 'We match your child with top-appraised tutors who teach their exam and have space. Booking is for 3 or 6 months, paid upfront; sessions happen on IQSkool.',
    'child' => 'Child', 'exam_needed' => 'Exam', 'subject_needed' => 'Subject (optional)', 'tenure' => 'How long?', 'tenures' => [3 => '3 months', 6 => '6 months'],
    'notes' => 'Anything the tutor should know (optional)', 'search' => 'Find tutors', 'matches' => 'Best matches', 'no_matches' => 'No tutors with space for this exam right now. Try another exam or check back soon.',
    'per_month' => '{amount}/month', 'sessions_week' => '{n} sessions a week', 'total_for' => '{amount} for {n} months', 'book' => 'Book {name}',
    'subject_match' => 'Teaches {subject}', 'tutor_unavailable' => 'That tutor is no longer available. Please choose another.',
    'my_bookings' => 'Your tutoring bookings', 'booking_statuses' => ['pending_payment' => 'Awaiting payment', 'active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled'],
    'pay_now' => 'Pay now', 'safeguard_note' => 'All tutors have completed safeguarding training and an appraisal. Sessions take place on IQSkool; never share personal contact details.',
    // students and earnings
    'students_title' => 'Your learners', 'no_students' => 'No active learners yet.', 'learner' => 'Learner', 'guardian' => 'Parent', 'period' => 'Period', 'ends' => 'Ends {date}',
    'earnings_title' => 'Earnings', 'earnings_lead' => 'Tutoring is paid monthly over the booking; royalties are calculated monthly from learners’ use of your subjects.',
    'source' => 'Source', 'sources' => ['booking' => 'Live tutoring', 'royalty' => 'Subject royalty', 'adjustment' => 'Adjustment', 'etutoring' => 'eTutor class', 'referral' => 'eTutor referral', 'escrow' => 'Class released from escrow'], 'amount' => 'Amount',
    'payout_statuses' => ['pending' => 'Pending', 'approved' => 'Approved', 'sending' => 'Sending', 'paid' => 'Paid', 'held' => 'On hold', 'failed' => 'Failed — will retry'], 'no_earnings' => 'No earnings yet.',
    'royalties' => 'Royalty detail', 'minutes' => '{n} learner minutes', 'learners_n' => '{n} learners', 'share' => '{pct}% share',
    'finance_title' => 'Tutor payouts', 'finance_lead' => 'Run royalties for a month, then review pending payouts.', 'run' => 'Calculate royalties for {period}', 'ran' => 'Royalties calculated: {n} subjects, {amount}.',
    'tutor' => 'Tutor',
];
