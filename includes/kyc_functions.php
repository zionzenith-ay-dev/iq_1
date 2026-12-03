<?php
/**
 * IQSkool — tutor KYC before payouts (docs/paystack-integration.md §8a, docs/etutor-payouts.md §8).
 *
 * An educator gives their legal name, date of birth, a government ID number and a photo or scan of the ID. The number
 * is stored encrypted (last 4 shown) and the document is an encrypted file under storage/private/kyc that only finance
 * staff open (each view audited). Finance verifies or rejects. Payouts are sent only when the educator is verified and
 * the name their bank returned for the payout account matches their legal name (payouts_send()).
 *
 * Step 4.x
 */
declare(strict_types=1);

const KYC_ID_TYPES = ['nin', 'bvn', 'passport', 'drivers', 'voters'];
const KYC_MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

function kyc_dir(): string
{
    $dir = IQS_ROOT . '/storage/private/kyc';
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    return $dir;
}

function kyc_for(string $userId): ?array
{
    return db_one('SELECT * FROM en_payout_kyc WHERE user_id = ?', [$userId]);
}

/** Is the ID number the right shape for its type? NIN and BVN are 11 digits; passports a letter and 8 digits. */
function kyc_id_valid(string $type, string $number): bool
{
    return match ($type) {
        'nin', 'bvn' => (bool) preg_match('/^\d{11}$/', $number),
        'passport' => (bool) preg_match('/^[A-Z]\d{8}$/', $number),
        'drivers' => (bool) preg_match('/^[A-Z0-9]{8,20}$/', $number),
        'voters' => (bool) preg_match('/^[A-Z0-9]{9,25}$/', $number),
        default => false,
    };
}

/** Name tokens: upper case letters only, short particles dropped. */
function kyc_name_tokens(string $name): array
{
    $clean = preg_replace('/[^A-Z ]+/', ' ', strtoupper(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name));
    return array_values(array_filter(explode(' ', (string) $clean), fn ($t) => strlen($t) >= 2));
}

/**
 * Does a bank account name belong to this legal name? Banks return names in any order ("OKAFOR CHIOMA ADA"), sometimes
 * with a middle name missing, so at least two of the legal name's words must appear in the account name (or every word
 * when the legal name has only one or two).
 */
function kyc_name_match(string $legalName, string $accountName): bool
{
    $legal = array_unique(kyc_name_tokens($legalName));
    $account = kyc_name_tokens($accountName);
    if ($legal === [] || $account === []) {
        return false;
    }
    $common = count(array_intersect($legal, $account));
    return $common >= min(2, count($legal));
}

/**
 * Submit (or resubmit) KYC. $file is the uploaded ID ($_FILES entry). Resubmitting puts the educator back to pending.
 * @return array{ok:bool, errors?:array}
 */
function kyc_submit(array $user, array $input, ?array $file): array
{
    $errors = [];
    $legal = trim(preg_replace('/\s+/', ' ', (string) ($input['legal_name'] ?? '')));
    if (mb_strlen($legal) < 5 || mb_strlen($legal) > 120 || count(kyc_name_tokens($legal)) < 2) {
        $errors['legal_name'] = t('kyc.err_name');
    }
    $dob = (string) ($input['date_of_birth'] ?? '');
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $dob);
    if ($d === false || $d->format('Y-m-d') !== $dob || $d > new DateTimeImmutable('-' . (int) config('payments.kyc.min_age', 18) . ' years') || $d < new DateTimeImmutable('-100 years')) {
        $errors['date_of_birth'] = t('kyc.err_dob', ['age' => (int) config('payments.kyc.min_age', 18)]);
    }
    $type = (string) ($input['id_type'] ?? '');
    $number = strtoupper(preg_replace('/[\s-]+/', '', (string) ($input['id_number'] ?? '')));
    if (!in_array($type, KYC_ID_TYPES, true)) {
        $errors['id_type'] = t('kyc.err_type');
    } elseif (!kyc_id_valid($type, $number)) {
        $errors['id_number'] = t('kyc.err_number_' . $type);
    }
    $address = trim((string) ($input['address'] ?? ''));
    if (mb_strlen($address) > 200) {
        $errors['address'] = t('kyc.err_address');
    }
    $mime = null;
    $size = (int) ($file['size'] ?? 0);
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $size === 0) {
        $errors['document'] = t('kyc.err_document');
    } elseif ($size > (int) config('payments.kyc.max_bytes', 5242880)) {
        $errors['document'] = t('kyc.err_document_size');
    } else {
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        if (!isset(KYC_MIMES[$mime])) {
            $errors['document'] = t('kyc.err_document_type');
        }
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $name = uuid7() . '.bin';
    $bytes = (string) file_get_contents((string) $file['tmp_name']);
    if (file_put_contents(kyc_dir() . '/' . $name, auth_encrypt($bytes), LOCK_EX) === false) {
        return ['ok' => false, 'errors' => ['document' => t('kyc.err_document')]];
    }
    $old = kyc_for($user['id']);
    db_exec("INSERT INTO en_payout_kyc (user_id, legal_name, date_of_birth, id_type, id_number_enc, id_last4, document_file, document_mime, address, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
             ON DUPLICATE KEY UPDATE legal_name = VALUES(legal_name), date_of_birth = VALUES(date_of_birth), id_type = VALUES(id_type), id_number_enc = VALUES(id_number_enc),
               id_last4 = VALUES(id_last4), document_file = VALUES(document_file), document_mime = VALUES(document_mime), address = VALUES(address), status = 'pending',
               submitted_at = UTC_TIMESTAMP(3), reviewed_by = NULL, reviewed_at = NULL, review_note = NULL",
        [$user['id'], $legal, $dob, $type, auth_encrypt($number), substr($number, -4), $name, $mime, $address ?: null]);
    if ($old !== null && $old['document_file'] !== $name && is_file(kyc_dir() . '/' . basename($old['document_file']))) {
        unlink(kyc_dir() . '/' . basename($old['document_file']));
    }
    audit('kyc.submitted', 'user', $user['id'], 'kyc', $user['id'], ['id_type' => $type, 'resubmitted' => $old !== null]);
    return ['ok' => true];
}

/** The decrypted ID document for finance staff: [mime, bytes, extension] or null. Every view is audited. */
function kyc_document(array $staff, string $userId): ?array
{
    $k = kyc_for($userId);
    if ($k === null || $staff['id'] === $userId) {
        return null;
    }
    $path = kyc_dir() . '/' . basename($k['document_file']);
    $bytes = is_file($path) ? auth_decrypt((string) file_get_contents($path)) : null;
    if ($bytes === null) {
        return null;
    }
    audit('kyc.document_viewed', 'staff', $staff['id'], 'kyc', $userId);
    return [$k['document_mime'], $bytes, KYC_MIMES[$k['document_mime']] ?? 'bin'];
}

/**
 * Finance verifies or rejects an educator (never their own). Rejecting needs a reason the educator will see.
 * @return array{ok:bool, error?:string}
 */
function kyc_review(array $staff, string $userId, string $decision, string $note): array
{
    $k = kyc_for($userId);
    $note = trim($note);
    if ($k === null || $k['status'] !== 'pending' || $staff['id'] === $userId || !in_array($decision, ['verify', 'reject'], true)) {
        return ['ok' => false, 'error' => t('kyc.err_review')];
    }
    if ($decision === 'reject' && mb_strlen($note) < 5) {
        return ['ok' => false, 'error' => t('kyc.err_reject_note')];
    }
    $status = $decision === 'verify' ? 'verified' : 'rejected';
    db_exec('UPDATE en_payout_kyc SET status = ?, reviewed_by = ?, reviewed_at = UTC_TIMESTAMP(3), review_note = ? WHERE user_id = ?', [$status, $staff['id'], mb_substr($note, 0, 255) ?: null, $userId]);
    audit('kyc.' . $status, 'staff', $staff['id'], 'kyc', $userId, ['note' => $note]);
    notify_in_app('user', $userId, 'billing', t('kyc.n_' . $status . '_title'), $status === 'verified' ? t('kyc.n_verified_body') : t('kyc.n_rejected_body', ['note' => $note]), '/tutor/payouts#kyc');
    return ['ok' => true];
}

/**
 * Can this educator be paid now? [ok, reason]; reason is kyc_missing, kyc_pending, kyc_rejected, no_account or
 * name_mismatch. When config payments.kyc.required is off only the bank account is needed.
 */
function kyc_payable(string $userId): array
{
    $acct = db_one('SELECT account_name FROM en_payout_accounts WHERE user_id = ?', [$userId]);
    if ($acct === null) {
        return [false, 'no_account'];
    }
    if (!config('payments.kyc.required', true)) {
        return [true, ''];
    }
    $k = kyc_for($userId);
    if ($k === null) {
        return [false, 'kyc_missing'];
    }
    if ($k['status'] !== 'verified') {
        return [false, 'kyc_' . $k['status']];
    }
    return kyc_name_match((string) $k['legal_name'], (string) $acct['account_name']) ? [true, ''] : [false, 'name_mismatch'];
}

/** KYC records for finance: pending first, with the bank account name and whether it matches. */
function kyc_queue(string $status = 'pending'): array
{
    $rows = db_all("SELECT k.user_id, k.legal_name, k.date_of_birth, k.id_type, k.id_last4, k.address, k.status, k.submitted_at, k.review_note, k.reviewed_at,
                           u.display_name, u.email, a.account_name, a.bank_name, a.account_last4,
                           (SELECT COALESCE(SUM(p.amount_minor), 0) FROM en_payouts p WHERE p.tutor_user_id = k.user_id AND p.status IN ('pending','approved')) AS waiting_minor
                    FROM en_payout_kyc k JOIN acc_users u ON u.id = k.user_id LEFT JOIN en_payout_accounts a ON a.user_id = k.user_id
                    WHERE k.status = ? ORDER BY k.submitted_at LIMIT 200", [$status]);
    foreach ($rows as &$r) {
        $r['name_match'] = $r['account_name'] !== null && kyc_name_match((string) $r['legal_name'], (string) $r['account_name']);
    }
    return $rows;
}

/** Educators with money waiting who cannot be paid yet, and why (finance payouts page). */
function kyc_blocked_payees(): array
{
    $out = [];
    foreach (db_all("SELECT p.tutor_user_id, u.display_name, SUM(p.amount_minor) AS total FROM en_payouts p JOIN acc_users u ON u.id = p.tutor_user_id
                     WHERE p.status IN ('pending','approved') GROUP BY p.tutor_user_id, u.display_name ORDER BY total DESC LIMIT 200") as $r) {
        [$ok, $why] = kyc_payable($r['tutor_user_id']);
        if (!$ok) {
            $out[] = $r + ['reason' => $why];
        }
    }
    return $out;
}
