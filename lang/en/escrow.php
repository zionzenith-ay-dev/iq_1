<?php
/** IQSkool — Translations (en) — tutoring escrow (money held until each class is delivered) and educator payouts. */
declare(strict_types=1);

return [
    // Tutor
    'tutor_title' => 'Escrow: paid as you teach', 'tutor_lead' => 'Families pay upfront and IQSkool holds the money. Each class you deliver is released to you {hours} hours after you complete it, unless the family raises a problem. Classes never delivered by the end of the term go back to the family.',
    'stat_held' => 'Held for classes still to teach', 'stat_waiting' => 'Delivered, releasing soon', 'stat_released' => 'Released to you',
    'holds' => 'Paid classes held in escrow', 'col_for' => 'Learner', 'col_kind' => 'Service', 'col_delivered' => 'Delivered', 'col_held' => 'Still held', 'col_status' => 'Status', 'col_closes' => 'Closes',
    'sources' => ['booking' => 'Live tutoring', 'etutoring' => 'eTutor class', 'mentoring' => 'Mentoring'],
    'statuses' => ['holding' => 'Holding', 'frozen' => 'Frozen', 'closed' => 'Closed'],
    'units' => ['session' => '{n} of {of} sessions', 'lesson' => '{n} of {of} lessons', 'minute' => '{n} of {of} minutes'],
    'bank_title' => 'Where we pay you', 'bank_lead' => 'Payouts go to a Nigerian bank account in your name. We check the account with your bank and show you the name it holds.',
    'bank' => 'Bank', 'account_number' => 'Account number (NUBAN)', 'account_hint' => '10 digits. We keep it encrypted and show only the last 4.',
    'bank_save' => 'Save bank account', 'bank_update' => 'Change bank account', 'bank_saved' => 'Bank account saved for {name}.',
    'bank_confirm_email' => 'Confirm your email address first — payouts and their receipts go to it.',
    // Family
    'family_title' => 'Payments held for your classes', 'family_lead' => 'What you pay for tutoring, eTutoring and mentoring is held by IQSkool, not paid to the educator upfront. Each class is released to the educator {hours} hours after it is delivered. If something was wrong with a class, raise it before then. Classes not delivered come back to you.',
    'family_none' => 'Nothing held yet. When you book a tutor, an eTutor class or mentoring, you will see each class released here.',
    'find_tutor' => 'Find a tutor', 'find_mentor' => 'Find a mentor',
    'family_summary' => 'Paid {paid} · held {held} · back to you {back}',
    'entry_statuses' => ['waiting' => 'Releasing soon', 'disputed' => 'Problem raised', 'released' => 'Released', 'refunded' => 'Back to you', 'cancelled' => 'Not charged', 'refund' => 'Back to you'],
    'releases_on' => 'Releases {date}', 'dispute_reason' => 'What went wrong?', 'dispute' => 'Raise a problem',
    'disputed' => 'Thank you — we have held this class while our finance team looks into it.', 'resolved' => 'Resolved: {note}',
    'refs' => ['tutor_session' => 'Session: {topic}', 'mentor_session' => 'Mentoring: {topic}', 'period' => 'Lessons in {period}', 'close' => 'Classes not delivered by the end', 'cancel' => 'Cancelled — not delivered', 'dispute' => 'Refunded after a problem was raised'],
    'refund_reason' => 'Escrow: {reason}', 'reason_undelivered' => 'classes not delivered by the end of the term', 'reason_lessons' => '{n} lessons not delivered in {period}',
    // Finance
    'finance_title' => 'Tutoring escrow', 'finance_lead' => 'Money held for classes not yet delivered. Releases wait for the family’s dispute window, then become payouts. Holds close a week after the term ends and refund what was not delivered.',
    'stat_open_holds' => 'Open holds', 'stat_held_all' => 'Held', 'stat_waiting_all' => 'Releasing soon ({n})', 'stat_disputes' => 'Problems to resolve',
    'run_now' => 'Release due classes and close finished holds', 'run_hint' => 'This also runs every night (scripts/escrow-run.php).',
    'ran' => '{n} classes released, {closed} holds closed, {amount} refunded.',
    'disputes_title' => 'Problems raised by families', 'no_disputes' => 'No open problems.', 'no_holds' => 'Nothing held right now.',
    'raised_by' => 'Raised by {name}', 'resolution' => 'Resolution note', 'resolve_release' => 'Release to educator', 'resolve_refund' => 'Refund the family',
    'resolved_ok' => 'Resolved.', 'freeze' => 'Freeze', 'unfreeze' => 'Unfreeze', 'frozen_ok' => 'Hold frozen: nothing is released until you unfreeze it.', 'unfrozen_ok' => 'Hold unfrozen.',
    // Payout sending
    'send_title' => 'Send payouts', 'send_lead' => 'Approve pending payouts, then send them: one transfer per educator through {provider}. Educators without bank details, or under ₦1,000, wait for the next run.',
    'providers' => ['paystack' => 'Paystack Transfers', 'kuda' => 'Kuda Business', 'manual' => 'a bank file you upload to your bank'],
    'approve_n' => 'Approve {n} payouts', 'send_n' => 'Send {n} approved payouts', 'approved_n' => '{n} payouts approved.',
    'sent' => '{n} transfers sent ({amount}); {skipped} educators wait.', 'two_people' => 'Two-person rule: the person who approves a payout cannot send it.',
    'bank_file' => 'Download bank file', 'in_flight' => 'Transfers in progress', 'mark_paid' => 'Mark paid', 'marked_paid' => 'Marked paid.',
    // Errors and notifications
    'err_not_found' => 'That could not be found.', 'err_window' => 'This class has already been released.', 'err_reason' => 'Tell us what went wrong in a sentence or two.',
    'err_note' => 'Add a short note for the family and educator.', 'err_bank' => 'Choose your bank.', 'err_nuban' => 'Enter the 10-digit account number.',
    'err_resolve' => 'Your bank could not confirm that account. Check the number and bank.', 'err_none_approved' => 'No approved payouts to send. Approve them first.',
    'n_refund_title' => 'Money back for classes not delivered', 'n_refund_body' => '{amount} for {name} is on its way back to you.',
    'n_dispute_title' => 'A family raised a problem with a class', 'n_dispute_body' => 'Its payment is on hold while our finance team looks into it.',
    'n_paid_title' => 'Payout sent', 'n_paid_body' => '{amount} has been paid to your bank account.',
];
