<?php
/** IQSkool — Translations (en) — tutor identity check (KYC) before payouts. */
declare(strict_types=1);

return [
    'title' => 'Identity check (KYC)',
    'lead' => 'Before we pay you, we check who you are, as the law requires for payments. Give your legal name as it appears on your ID and on your bank account, your date of birth, and a photo or scan of a government ID. Your ID number and document are stored encrypted and only IQSkool finance staff can open them.',
    'status' => ['missing' => 'Not started', 'pending' => 'Being checked', 'verified' => 'Verified', 'rejected' => 'Not accepted'],
    'ready' => 'You can be paid.',
    'why' => [
        'no_account' => 'Add the bank account payouts go to.', 'kyc_missing' => 'Complete your identity check to be paid.', 'kyc_pending' => 'We are checking your identity (usually within 2 working days).',
        'kyc_rejected' => 'Your identity check was not accepted. Please submit it again.', 'name_mismatch' => 'The name on your bank account does not match your legal name. Use an account in your own name.',
    ],
    'rejected_note' => 'Why it was not accepted: {note}',
    'on_file' => 'On file: {type} ending {last4}, submitted {date}.',
    'legal_name' => 'Legal name', 'legal_name_hint' => 'First and last name, exactly as on your ID.', 'dob' => 'Date of birth',
    'id_type' => 'ID type', 'id_number' => 'ID number', 'id_number_hint' => 'NIN and BVN: 11 digits. Passport: a letter and 8 digits.',
    'types' => ['nin' => 'National Identity Number (NIN)', 'bvn' => 'Bank Verification Number (BVN)', 'passport' => 'International passport', 'drivers' => 'Driver’s licence', 'voters' => 'Voter’s card'],
    'address' => 'Home address', 'optional' => 'Optional',
    'document' => 'Photo or scan of the ID', 'document_hint' => 'JPEG, PNG or PDF, up to 5 MB. All four corners visible and the text readable.',
    'submit' => 'Submit for checking', 'resubmit' => 'Submit again', 'update' => 'Update my details', 'submitted' => 'Thank you. We will check your details, usually within 2 working days.',
    'err_name' => 'Enter your first and last name as on your ID.', 'err_dob' => 'Enter your date of birth. You must be {age} or older.', 'err_type' => 'Choose an ID type.',
    'err_number_nin' => 'A NIN is 11 digits.', 'err_number_bvn' => 'A BVN is 11 digits.', 'err_number_passport' => 'A passport number is a letter and 8 digits, for example A12345678.',
    'err_number_drivers' => 'Enter the licence number (8 to 20 letters and digits).', 'err_number_voters' => 'Enter the voter’s card number (9 to 25 letters and digits).',
    'err_address' => 'Keep the address under 200 characters.', 'err_document' => 'Add a photo or scan of your ID.', 'err_document_size' => 'The file is too large (5 MB at most).', 'err_document_type' => 'Use a JPEG, PNG or PDF file.',
    'n_verified_title' => 'Identity verified', 'n_verified_body' => 'Your identity check is complete. Your payouts can now be sent.',
    'n_rejected_title' => 'Identity check not accepted', 'n_rejected_body' => 'We could not accept your identity check: {note} Please submit it again.',
    // Finance
    'finance_title' => 'Tutor identity checks', 'finance_lead' => 'Check each educator before their first payout. Compare the document with the legal name and date of birth, and the name the bank returned for their account. Payouts go only to verified educators whose account name matches.',
    'stat_pending' => 'Waiting for a check', 'stat_verified' => 'Verified', 'stat_blocked' => 'Educators with money waiting who cannot be paid',
    'pending_title' => 'Waiting for a check', 'none_pending' => 'No identity checks are waiting.',
    'born' => 'born {date}', 'submitted_on' => 'submitted {date}', 'bank_name' => 'Bank account name: {name} ({bank})', 'match_yes' => 'Name matches', 'match_no' => 'Name does not match',
    'waiting_money' => '{amount} waiting', 'view_document' => 'Download ID', 'note' => 'Note (needed to reject)', 'verify' => 'Verify', 'reject' => 'Reject',
    'review_hint' => 'You cannot check your own identity. Each download of a document is recorded in the audit log.',
    'reviewed_verify' => 'Identity verified. The educator has been told.', 'reviewed_reject' => 'Identity check rejected. The educator has been told why.',
    'err_review' => 'This check is not waiting for a review.', 'err_reject_note' => 'Say why it was rejected, so the educator can fix it.', 'err_no_document' => 'The document could not be opened.',
    'blocked_title' => 'Money waiting, cannot be paid yet', 'educator' => 'Educator', 'waiting' => 'Waiting', 'reason' => 'Why',
    'done_title' => 'Recently checked', 'none_done' => 'Nothing checked yet.',
];
