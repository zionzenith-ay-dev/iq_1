<?php
/**
 * IQSkool — tutoring escrow and educator payouts.
 *
 * Families pay upfront for a live-tutoring booking, an eTutoring class place or a mentoring subscription. The money is
 * held (ledger account escrow:held, physically in the IQSkool Paystack balance) and released to the educator one
 * delivered class at a time: a completed session, a month of eTutoring lessons, or the minutes of a mentoring session.
 * A release waits for the family's dispute window (payments.escrow.dispute_hours) and then becomes a pending payout.
 * What is never delivered goes back to the family when the hold closes (a refund request finance approves). Finance can
 * freeze a hold, and resolves disputes by releasing or refunding.
 *
 * Amounts use cumulative rounding: the value of the first n units is floor(total × n ÷ units_total), so the releases
 * and refunds of a hold always add up to exactly what was paid.
 *
 * Payouts: finance approves pending payouts, then sends them through the payout provider (Paystack Transfers by
 * default, Kuda Business, or a bank file for manual upload). docs/billing.md §9e · docs/paystack-integration.md
 */
declare(strict_types=1);

const ESCROW_SOURCES = ['booking', 'etutoring', 'mentoring'];

/** Weeks in a tutoring term of n months (13 weeks a quarter). */
function escrow_weeks(int $months): int
{
    return (int) round($months * 52 / 12);
}

/** The gross value of the first $n units of a hold (cumulative rounding). */
function escrow_value(int $total, int $unitsTotal, int $n): int
{
    $n = max(0, min($unitsTotal, $n));
    return intdiv($total * $n, max(1, $unitsTotal));
}

/**
 * Split $units starting after $before units into [gross, tutor, fee] (fee also cumulative, so it adds up exactly).
 * @return array{0:int, 1:int, 2:int}
 */
function escrow_split(int $total, int $unitsTotal, int $feeBps, int $before, int $units): array
{
    $g0 = escrow_value($total, $unitsTotal, $before);
    $g1 = escrow_value($total, $unitsTotal, $before + $units);
    $fee = intdiv($g1 * $feeBps, 10000) - intdiv($g0 * $feeBps, 10000);
    return [$g1 - $g0, $g1 - $g0 - $fee, $fee];
}

/** Open a hold for a paid item (idempotent per source). Returns the hold id. */
function escrow_hold_create(string $sourceType, string $sourceId, array $invoice, string $tutorId, string $payerId, string $learnerId, ?string $orgId,
    int $total, int $feeBps, string $unit, int $unitsTotal, string $endsOn): string
{
    $existing = escrow_hold_for($sourceType, $sourceId);
    if ($existing !== null) {
        return $existing['id'];
    }
    $id = uuid7();
    $closes = gmdate('Y-m-d', strtotime($endsOn . ' +' . (int) config('payments.escrow.close_grace_days', 7) . ' days'));
    db_exec('INSERT INTO bil_escrow_holds (id, source_type, source_id, invoice_id, tutor_user_id, payer_user_id, learner_id, org_id, currency, total_minor, fee_bps, unit, units_total, closes_on)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $sourceType, $sourceId, $invoice['id'], $tutorId, $payerId, $learnerId, $orgId, $invoice['currency'] ?? 'NGN', $total, $feeBps, $unit, max(1, $unitsTotal), $closes]);
    audit('escrow.held', 'system', null, 'escrow_hold', $id, ['source' => $sourceType, 'amount' => $total, 'units' => $unitsTotal], $orgId);
    return $id;
}

function escrow_hold_for(string $sourceType, string $sourceId): ?array
{
    return db_one('SELECT * FROM bil_escrow_holds WHERE source_type = ? AND source_id = ?', [$sourceType, $sourceId]);
}

function escrow_hold(string $id): ?array
{
    return db_one('SELECT * FROM bil_escrow_holds WHERE id = ?', [$id]);
}

/** Units of a hold not yet released, waiting or refunded. */
function escrow_units_left(array $hold): int
{
    return max(0, (int) $hold['units_total'] - (int) $hold['units_released'] - (int) $hold['units_refunded']);
}

/** Ledger movement for an escrow entry: list of [account, amount]; source_type escrow. */
function escrow_book(array $hold, string $entryId, array $entries, string $sourceType = 'escrow', ?string $sourceId = null): void
{
    $txn = uuid7();
    foreach ($entries as [$account, $amount]) {
        if ((int) $amount !== 0) {
            db_exec('INSERT INTO bil_ledger_entries (id, txn_id, account, org_id, amount_minor, currency, source_type, source_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [uuid7(), $txn, $account, $hold['org_id'], (int) $amount, $hold['currency'], $sourceType, $sourceId ?? $entryId]);
        }
    }
}

/**
 * Record delivered units for release. $waitHours null = the dispute window; 0 = due now. Units are capped at what is
 * left; nothing happens for a frozen or unknown hold, or a ref already recorded. Returns the entry id or null.
 */
function escrow_release(string $sourceType, string $sourceId, string $refType, string $refId, int $units, ?int $waitHours = null): ?string
{
    $hold = escrow_hold_for($sourceType, $sourceId);
    if ($hold === null || $units <= 0) {
        return null;
    }
    $wait = $waitHours ?? (int) config('payments.escrow.dispute_hours', 48);
    return db_tx(function () use ($hold, $refType, $refId, $units, $wait): ?string {
        $h = db_one('SELECT * FROM bil_escrow_holds WHERE id = ? FOR UPDATE', [$hold['id']]);
        $units = min($units, escrow_units_left($h));
        if ($units <= 0 || $h['status'] === 'frozen') {
            return null;
        }
        [$gross, $tutor, $fee] = escrow_split((int) $h['total_minor'], (int) $h['units_total'], (int) $h['fee_bps'], (int) $h['units_released'] + (int) $h['units_refunded'], $units);
        $id = uuid7();
        $n = db_exec("INSERT IGNORE INTO bil_escrow_entries (id, hold_id, kind, ref_type, ref_id, units, gross_minor, tutor_minor, fee_minor, status, release_after)
                      VALUES (?, ?, 'release', ?, ?, ?, ?, ?, ?, 'waiting', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL ? HOUR))",
            [$id, $h['id'], $refType, $refId, $units, $gross, $tutor, $fee, max(0, $wait)]);
        if ($n === 0) {
            return null;   // this class was already recorded
        }
        db_exec('UPDATE bil_escrow_holds SET units_released = units_released + ? WHERE id = ?', [$units, $h['id']]);
        return $id;
    });
}

/**
 * Give units back to the family: book the money as owed to the buyer and open a refund request for finance (the
 * family is the requester, so any finance person can approve it). Returns the entry id or null.
 */
function escrow_refund(string $holdId, string $refType, string $refId, int $units, string $reason): ?string
{
    $result = db_tx(function () use ($holdId, $refType, $refId, $units, $reason): ?array {
        $h = db_one('SELECT * FROM bil_escrow_holds WHERE id = ? FOR UPDATE', [$holdId]);
        $units = $h === null ? 0 : min($units, escrow_units_left($h));
        if ($units <= 0) {
            return null;
        }
        [$gross] = escrow_split((int) $h['total_minor'], (int) $h['units_total'], 0, (int) $h['units_released'] + (int) $h['units_refunded'], $units);
        $id = uuid7();
        $n = db_exec("INSERT IGNORE INTO bil_escrow_entries (id, hold_id, kind, ref_type, ref_id, units, gross_minor, status, release_after, done_at)
                      VALUES (?, ?, 'refund', ?, ?, ?, ?, 'refunded', UTC_TIMESTAMP(3), UTC_TIMESTAMP(3))", [$id, $h['id'], $refType, $refId, $units, $gross]);
        if ($n === 0) {
            return null;
        }
        db_exec('UPDATE bil_escrow_holds SET units_refunded = units_refunded + ?, refunded_minor = refunded_minor + ? WHERE id = ?', [$units, $gross, $h['id']]);
        $refundId = escrow_refund_request($h, $gross, $reason);
        if ($refundId !== null) {
            db_exec('UPDATE bil_escrow_entries SET refund_id = ? WHERE id = ?', [$refundId, $id]);
        }
        // escrow:held → payable:refunds, booked against the invoice so billing_refund_decide() pays it from what is owed.
        escrow_book($h, $id, [['escrow:held', $gross], ['payable:refunds', -$gross]], 'invoice', $h['invoice_id']);
        return ['id' => $id, 'hold' => $h, 'gross' => $gross];
    });
    if ($result === null) {
        return null;
    }
    $h = $result['hold'];
    notify_in_app('user', $h['payer_user_id'], 'receipts', t('escrow.n_refund_title'), t('escrow.n_refund_body', ['amount' => format_money($result['gross']), 'name' => billing_learner_name($h['learner_id'])]), '/parent/escrow', 'escrow-refund:' . $result['id']);
    audit('escrow.refund_due', 'system', null, 'escrow_hold', $h['id'], ['amount' => $result['gross'], 'ref' => "$refType:$refId"], $h['org_id']);
    return $result['id'];
}

/** A refund request on the invoice's payment, requested in the family's name. Null when there is no card payment. */
function escrow_refund_request(array $hold, int $amount, string $reason): ?string
{
    $p = db_one("SELECT id FROM bil_payments WHERE invoice_id = ? AND status = 'succeeded' ORDER BY created_at DESC LIMIT 1", [$hold['invoice_id']]);
    if ($p === null || $amount <= 0) {
        return null;
    }
    $id = uuid7();
    db_exec("INSERT INTO bil_refunds (id, payment_id, amount_minor, reason, requested_by, status) VALUES (?, ?, ?, ?, ?, 'requested')",
        [$id, $p['id'], $amount, mb_substr(t('escrow.refund_reason', ['reason' => $reason]), 0, 255), $hold['payer_user_id']]);
    return $id;
}

/** Turn one waiting release into a pending payout (inside a transaction). $payout overrides the payout source. */
function escrow_settle(array $entry, ?array $payout = null): ?string
{
    $h = db_one('SELECT * FROM bil_escrow_holds WHERE id = ? FOR UPDATE', [$entry['hold_id']]);
    $e = db_one("SELECT * FROM bil_escrow_entries WHERE id = ? AND status = 'waiting' FOR UPDATE", [$entry['id']]);
    if ($h === null || $e === null || $h['status'] === 'frozen') {
        return null;
    }
    $payoutId = uuid7();
    [$type, $sourceId, $period] = $payout ?? ['escrow', $e['id'], gmdate('Y-m')];
    $n = (int) $e['tutor_minor'] > 0 ? db_exec("INSERT IGNORE INTO en_payouts (id, tutor_user_id, source_type, source_id, period, amount_minor, currency, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')",
        [$payoutId, $h['tutor_user_id'], $type, $sourceId, $period, (int) $e['tutor_minor'], $h['currency']]) : 0;
    db_exec("UPDATE bil_escrow_entries SET status = 'released', payout_id = ?, done_at = UTC_TIMESTAMP(3) WHERE id = ?", [$n > 0 ? $payoutId : null, $e['id']]);
    db_exec('UPDATE bil_escrow_holds SET released_minor = released_minor + ?, fee_minor = fee_minor + ? WHERE id = ?', [(int) $e['tutor_minor'], (int) $e['fee_minor'], $h['id']]);
    escrow_book($h, $e['id'], [['escrow:held', (int) $e['gross_minor']], ['payable:tutors', -(int) $e['tutor_minor']], ['revenue:sales', -(int) $e['fee_minor']]]);
    return $n > 0 ? $payoutId : null;
}

/** Release every waiting entry whose dispute window has passed. Returns how many became payouts. */
function escrow_release_due(?string $nowUtc = null): int
{
    $now = $nowUtc ?? gmdate('Y-m-d H:i:s');
    $done = 0;
    foreach (db_all("SELECT e.* FROM bil_escrow_entries e JOIN bil_escrow_holds h ON h.id = e.hold_id
                     WHERE e.kind = 'release' AND e.status = 'waiting' AND e.release_after <= ? AND h.status <> 'frozen' ORDER BY e.release_after LIMIT 1000", [$now]) as $e) {
        if (db_tx(fn () => escrow_settle($e)) !== null) {
            $done++;
        }
    }
    return $done;
}

/** Close holds whose term (plus grace) is over: refund what was never delivered. Returns [holds closed, refunded]. */
function escrow_close_due(?string $today = null): array
{
    $today ??= gmdate('Y-m-d');
    $closed = 0;
    $refunded = 0;
    foreach (db_all("SELECT * FROM bil_escrow_holds WHERE status = 'holding' AND closes_on <= ? LIMIT 500", [$today]) as $h) {
        $left = escrow_units_left($h);
        if ($left > 0 && escrow_refund($h['id'], 'close', $today, $left, t('escrow.reason_undelivered')) !== null) {
            $refunded += escrow_value((int) $h['total_minor'], (int) $h['units_total'], (int) $h['units_released'] + (int) $h['units_refunded'] + $left)
                - escrow_value((int) $h['total_minor'], (int) $h['units_total'], (int) $h['units_released'] + (int) $h['units_refunded']);
        }
        db_exec("UPDATE bil_escrow_holds SET status = 'closed', closed_at = UTC_TIMESTAMP(3) WHERE id = ? AND status = 'holding'", [$h['id']]);
        $closed++;
    }
    return [$closed, $refunded];
}

/** End a hold early (cancelled booking or subscription): everything not delivered goes back now. */
function escrow_cancel(string $sourceType, string $sourceId, string $reason): int
{
    $h = escrow_hold_for($sourceType, $sourceId);
    if ($h === null || $h['status'] === 'closed') {
        return 0;
    }
    $left = escrow_units_left($h);
    $before = (int) $h['refunded_minor'];
    if ($left > 0) {
        escrow_refund($h['id'], 'cancel', gmdate('Y-m-d'), $left, $reason);
    }
    db_exec("UPDATE bil_escrow_holds SET status = 'closed', closed_at = UTC_TIMESTAMP(3) WHERE id = ?", [$h['id']]);
    return (int) escrow_hold($h['id'])['refunded_minor'] - $before;
}

/** The nightly run: releases due, then holds to close. */
function escrow_run(?string $nowUtc = null): array
{
    $released = escrow_release_due($nowUtc);
    [$closed, $refunded] = escrow_close_due($nowUtc !== null ? substr($nowUtc, 0, 10) : null);
    return ['released' => $released, 'closed' => $closed, 'refunded_minor' => $refunded];
}

/** The family raises a problem with a delivered class before it is released. */
function escrow_dispute(array $user, string $entryId, string $reason): array
{
    $reason = trim($reason);
    $e = db_one("SELECT e.*, h.payer_user_id, h.tutor_user_id, h.org_id FROM bil_escrow_entries e JOIN bil_escrow_holds h ON h.id = e.hold_id WHERE e.id = ? AND e.kind = 'release'", [$entryId]);
    if ($e === null || $e['payer_user_id'] !== $user['id']) {
        return ['ok' => false, 'error' => t('escrow.err_not_found')];
    }
    if ($e['status'] !== 'waiting' || strtotime($e['release_after'] . ' UTC') <= time()) {
        return ['ok' => false, 'error' => t('escrow.err_window')];
    }
    if (mb_strlen($reason) < 10) {
        return ['ok' => false, 'error' => t('escrow.err_reason')];
    }
    db_exec("UPDATE bil_escrow_entries SET status = 'disputed', dispute_reason = ?, disputed_by = ?, disputed_at = UTC_TIMESTAMP(3) WHERE id = ? AND status = 'waiting'",
        [mb_substr($reason, 0, 500), $user['id'], $entryId]);
    audit('escrow.disputed', 'user', $user['id'], 'escrow_entry', $entryId, [], $e['org_id']);
    notify_in_app('user', $e['tutor_user_id'], 'tutoring', t('escrow.n_dispute_title'), t('escrow.n_dispute_body'), '/tutor/payouts', 'escrow-dispute:' . $entryId);
    return ['ok' => true];
}

/** Finance resolves a dispute: release to the educator now, or refund the class to the family. */
function escrow_resolve(array $staff, string $entryId, string $decision, string $note): array
{
    $e = db_one("SELECT * FROM bil_escrow_entries WHERE id = ? AND status = 'disputed'", [$entryId]);
    $note = trim($note);
    if ($e === null || !in_array($decision, ['release', 'refund'], true)) {
        return ['ok' => false, 'error' => t('escrow.err_not_found')];
    }
    if (mb_strlen($note) < 5) {
        return ['ok' => false, 'error' => t('escrow.err_note')];
    }
    db_exec('UPDATE bil_escrow_entries SET resolved_by = ?, resolution = ? WHERE id = ?', [$staff['id'], mb_substr($note, 0, 500), $entryId]);
    if ($decision === 'release') {
        db_exec("UPDATE bil_escrow_entries SET status = 'waiting', release_after = UTC_TIMESTAMP(3) WHERE id = ?", [$entryId]);
        db_tx(fn () => escrow_settle(db_one('SELECT * FROM bil_escrow_entries WHERE id = ?', [$entryId])));
    } else {
        // The class counts as not delivered: move its units from released to refunded, then refund them.
        db_tx(function () use ($e): void {
            db_one('SELECT id FROM bil_escrow_holds WHERE id = ? FOR UPDATE', [$e['hold_id']]);
            db_exec("UPDATE bil_escrow_entries SET status = 'cancelled', done_at = UTC_TIMESTAMP(3) WHERE id = ?", [$e['id']]);
            db_exec('UPDATE bil_escrow_holds SET units_released = units_released - ? WHERE id = ?', [(int) $e['units'], $e['hold_id']]);
        });
        escrow_refund($e['hold_id'], 'dispute', $entryId, (int) $e['units'], $note);
    }
    audit('escrow.resolved', 'staff', $staff['id'], 'escrow_entry', $entryId, ['decision' => $decision]);
    return ['ok' => true];
}

/** Freeze or unfreeze a hold (nothing is released while frozen). */
function escrow_freeze(array $staff, string $holdId, bool $freeze): bool
{
    $n = db_exec('UPDATE bil_escrow_holds SET status = ? WHERE id = ? AND status = ?', [$freeze ? 'frozen' : 'holding', $holdId, $freeze ? 'holding' : 'frozen']);
    if ($n > 0) {
        audit($freeze ? 'escrow.frozen' : 'escrow.unfrozen', 'staff', $staff['id'], 'escrow_hold', $holdId);
    }
    return $n > 0;
}

// --- views ---------------------------------------------------------------------------------------------------------

const ESCROW_HOLD_SELECT = "SELECT h.*, t.display_name AS tutor_name, p.display_name AS learner_name,
    COALESCE((SELECT SUM(e.gross_minor) FROM bil_escrow_entries e WHERE e.hold_id = h.id AND e.kind = 'release' AND e.status IN ('waiting','disputed')), 0) AS waiting_minor
    FROM bil_escrow_holds h JOIN acc_users t ON t.id = h.tutor_user_id LEFT JOIN prf_learner_profiles p ON p.id = h.learner_id";

/** Money still held for a hold (not released, not refunded). */
function escrow_held_minor(array $h): int
{
    return (int) $h['total_minor'] - (int) $h['released_minor'] - (int) $h['fee_minor'] - (int) $h['refunded_minor'];
}

function escrow_holds_for_payer(string $userId): array
{
    return db_all(ESCROW_HOLD_SELECT . ' WHERE h.payer_user_id = ? ORDER BY h.status = \'closed\', h.created_at DESC LIMIT 100', [$userId]);
}

function escrow_holds_for_tutor(string $userId): array
{
    return db_all(ESCROW_HOLD_SELECT . ' WHERE h.tutor_user_id = ? ORDER BY h.status = \'closed\', h.created_at DESC LIMIT 100', [$userId]);
}

/** Entries of a hold, newest first. */
function escrow_entries(string $holdId, int $limit = 50): array
{
    return db_all('SELECT * FROM bil_escrow_entries WHERE hold_id = ? ORDER BY created_at DESC LIMIT ' . max(1, min(500, $limit)), [$holdId]);
}

/** Totals for a tutor: held (future classes), waiting (delivered, in the dispute window) and released. */
function escrow_tutor_totals(string $userId): array
{
    $r = db_one('SELECT COALESCE(SUM(h.total_minor - h.released_minor - h.fee_minor - h.refunded_minor), 0) AS held, COALESCE(SUM(h.released_minor), 0) AS released
                 FROM bil_escrow_holds h WHERE h.tutor_user_id = ?', [$userId]);
    $w = db_one("SELECT COALESCE(SUM(e.tutor_minor), 0) AS n FROM bil_escrow_entries e JOIN bil_escrow_holds h ON h.id = e.hold_id
                 WHERE h.tutor_user_id = ? AND e.kind = 'release' AND e.status IN ('waiting','disputed')", [$userId]);
    return ['held' => (int) $r['held'], 'waiting' => (int) $w['n'], 'released' => (int) $r['released']];
}

/** Finance overview: totals and the open disputes. */
function escrow_finance_overview(): array
{
    $t = db_one("SELECT COUNT(*) AS holds, COALESCE(SUM(total_minor - released_minor - fee_minor - refunded_minor), 0) AS held FROM bil_escrow_holds WHERE status <> 'closed'");
    $due = db_one("SELECT COUNT(*) AS n, COALESCE(SUM(gross_minor), 0) AS amt FROM bil_escrow_entries WHERE kind = 'release' AND status = 'waiting'");
    $disputes = db_all("SELECT e.*, h.source_type, h.tutor_user_id, t.display_name AS tutor_name, u.display_name AS payer_name, p.display_name AS learner_name
                        FROM bil_escrow_entries e JOIN bil_escrow_holds h ON h.id = e.hold_id JOIN acc_users t ON t.id = h.tutor_user_id
                        JOIN acc_users u ON u.id = h.payer_user_id LEFT JOIN prf_learner_profiles p ON p.id = h.learner_id
                        WHERE e.status = 'disputed' ORDER BY e.disputed_at LIMIT 100");
    $holds = db_all(ESCROW_HOLD_SELECT . " WHERE h.status <> 'closed' ORDER BY h.closes_on LIMIT 200");
    return ['holds' => (int) $t['holds'], 'held' => (int) $t['held'], 'waiting_n' => (int) $due['n'], 'waiting' => (int) $due['amt'], 'disputes' => $disputes, 'list' => $holds];
}

/** Label for an escrow entry's class reference. */
function escrow_ref_label(array $e): string
{
    return match ($e['ref_type']) {
        'tutor_session' => t('escrow.refs.tutor_session', ['topic' => (string) (db_one('SELECT topic FROM en_tutor_sessions WHERE id = ?', [$e['ref_id']])['topic'] ?? '')]),
        'mentor_session' => t('escrow.refs.mentor_session', ['topic' => (string) (db_one('SELECT topic FROM en_mentor_sessions WHERE id = ?', [$e['ref_id']])['topic'] ?? '')]),
        'period' => t('escrow.refs.period', ['period' => $e['ref_id']]),
        default => t('escrow.refs.' . (in_array($e['ref_type'], ['close', 'cancel', 'dispute'], true) ? $e['ref_type'] : 'close')),
    };
}

// --- payout accounts and sending -----------------------------------------------------------------------------------

/** The payout provider: paystack | kuda | manual. */
function payout_provider(): string
{
    $p = (string) config('payments.payout_provider', 'paystack');
    return in_array($p, ['paystack', 'kuda', 'manual'], true) ? $p : 'paystack';
}

function payout_account(string $userId): ?array
{
    return db_one('SELECT user_id, provider, bank_code, bank_name, account_name, account_last4, recipient_code, verified_at FROM en_payout_accounts WHERE user_id = ?', [$userId]);
}

/** Banks for the form. */
function payout_banks(): array
{
    try {
        return paystack_banks();
    } catch (Throwable) {
        return [];
    }
}

/**
 * Save an educator's bank account: check the 10-digit NUBAN with the bank (name enquiry), create the Paystack transfer
 * recipient, and keep the number only encrypted. Needs a confirmed email.
 * @return array{ok:bool, error?:string, name?:string}
 */
function payout_account_save(array $user, string $bankCode, string $accountNumber): array
{
    $accountNumber = preg_replace('/\D/', '', $accountNumber) ?? '';
    $banks = payout_banks();
    if (!isset($banks[$bankCode])) {
        return ['ok' => false, 'error' => t('escrow.err_bank')];
    }
    if (strlen($accountNumber) !== 10) {
        return ['ok' => false, 'error' => t('escrow.err_nuban')];
    }
    try {
        $mockName = (string) (kyc_for($user['id'])['legal_name'] ?? $user['display_name'] ?? '');   // used only by the test-mode bank lookup
        $name = payout_provider() === 'kuda' ? kuda_resolve_account($accountNumber, $bankCode, $mockName) : paystack_resolve_account($accountNumber, $bankCode, $mockName);
        $recipient = payout_provider() === 'paystack' ? paystack_create_recipient($name, $accountNumber, $bankCode) : null;
    } catch (Throwable) {
        return ['ok' => false, 'error' => t('escrow.err_resolve')];
    }
    if ($name === '') {
        return ['ok' => false, 'error' => t('escrow.err_resolve')];
    }
    db_exec('INSERT INTO en_payout_accounts (user_id, provider, bank_code, bank_name, account_name, account_last4, account_number_enc, recipient_code, verified_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(3))
             ON DUPLICATE KEY UPDATE provider = VALUES(provider), bank_code = VALUES(bank_code), bank_name = VALUES(bank_name), account_name = VALUES(account_name),
             account_last4 = VALUES(account_last4), account_number_enc = VALUES(account_number_enc), recipient_code = VALUES(recipient_code), verified_at = VALUES(verified_at)',
        [$user['id'], payout_provider(), $bankCode, $banks[$bankCode], mb_substr($name, 0, 120), substr($accountNumber, -4), auth_encrypt($accountNumber), $recipient]);
    audit('payout.account_saved', 'user', $user['id'], 'user', $user['id'], ['bank' => $bankCode, 'last4' => substr($accountNumber, -4)]);
    if (filter_var((string) ($user['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {   // SQ-P09: tell the educator, so a takeover can't move payouts quietly
        mail_send_template((string) $user['email'], 'payout-account-changed', ['name' => strtok((string) ($user['name'] ?? $user['display_name'] ?? ''), ' ') ?: 'there',
            'bank_name' => $banks[$bankCode], 'last4' => substr($accountNumber, -4), 'account_name' => mb_substr($name, 0, 120), 'url' => url('/tutor/payouts')]);
    }
    return ['ok' => true, 'name' => $name];
}

/** Approve pending payouts up to this month (finance). Returns how many. */
function payouts_approve(array $staff, ?string $tutorId = null): int
{
    $sql = "UPDATE en_payouts SET status = 'approved', approved_by = ? WHERE status IN ('pending','failed') AND period <= ?";
    $params = [$staff['id'], gmdate('Y-m')];
    if ($tutorId !== null) {
        $sql .= ' AND tutor_user_id = ?';
        $params[] = $tutorId;
    }
    $n = db_exec($sql, $params);
    audit('payout.approved', 'staff', $staff['id'], 'payout', null, ['count' => $n]);
    return $n;
}

/**
 * Send approved payouts, one transfer per educator (all their approved payouts together), through the payout provider.
 * The approver must not send (two-person rule). Educators without bank details, or below the minimum, wait. The batch
 * reference is unique per educator and run, so a retried call never pays twice.
 * @return array{ok:bool, error?:string, sent:int, amount:int, skipped:int, batch?:string}
 */
function payouts_send(array $staff): array
{
    $groups = db_all("SELECT tutor_user_id, SUM(amount_minor) AS total, GROUP_CONCAT(id) AS ids, MAX(approved_by = ?) AS mine
                      FROM en_payouts WHERE status = 'approved' GROUP BY tutor_user_id", [$staff['id']]);
    if ($groups === []) {
        return ['ok' => false, 'error' => t('escrow.err_none_approved'), 'sent' => 0, 'amount' => 0, 'skipped' => 0];
    }
    $batch = 'IQS-PO-' . gmdate('ymdHi') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
    $sent = 0;
    $amount = 0;
    $skipped = 0;
    $provider = payout_provider();
    foreach ($groups as $g) {
        $acct = db_one('SELECT * FROM en_payout_accounts WHERE user_id = ?', [$g['tutor_user_id']]);
        // Two-person rule, minimum amount, and KYC: a verified educator whose bank account name matches (kyc_payable()).
        if ((int) $g['mine'] === 1 || $acct === null || (int) $g['total'] < (int) config('payments.payout_min_minor', 100000) || !kyc_payable($g['tutor_user_id'])[0]) {
            $skipped++;
            continue;
        }
        $ids = explode(',', (string) $g['ids']);
        $ref = $batch . '-' . substr(str_replace('-', '', $g['tutor_user_id']), -8);
        $in = implode(',', array_fill(0, count($ids), '?'));
        db_exec("UPDATE en_payouts SET status = 'sending', transfer_ref = ? WHERE status = 'approved' AND id IN ($in)", array_merge([$ref], $ids));   // sql: placeholders only
        try {
            if ($provider === 'manual') {
                [$status, $code] = ['pending', $ref];
            } elseif ($provider === 'kuda') {
                [$status, $code] = kuda_transfer((string) auth_decrypt((string) $acct['account_number_enc']), $acct['bank_code'], $acct['account_name'], (int) $g['total'], $ref, 'IQSkool tutoring payout');
            } else {
                [$status, $code] = paystack_transfer((string) $acct['recipient_code'], (int) $g['total'], $ref, 'IQSkool tutoring payout');
            }
        } catch (Throwable $e) {
            db_exec("UPDATE en_payouts SET status = 'failed', failure = ? WHERE transfer_ref = ?", [mb_substr($e->getMessage(), 0, 255), $ref]);
            $skipped++;
            continue;
        }
        db_exec('UPDATE en_payouts SET provider_ref = ? WHERE transfer_ref = ?', [$code, $ref]);
        if ($status === 'success') {
            payout_transfer_result($ref, 'success');
        } elseif ($status === 'failed') {
            payout_transfer_result($ref, 'failed', 'rejected by provider');
        }
        $sent++;
        $amount += (int) $g['total'];
    }
    audit('payout.sent', 'staff', $staff['id'], 'payout', null, ['batch' => $batch, 'provider' => $provider, 'count' => $sent, 'amount' => $amount]);
    return ['ok' => true, 'sent' => $sent, 'amount' => $amount, 'skipped' => $skipped, 'batch' => $batch];
}

/**
 * The provider's answer for a transfer (webhook transfer.success / transfer.failed / transfer.reversed, Kuda status
 * query, or finance marking a bank-file batch paid). Paid payouts are booked out of payable:tutors. Idempotent.
 */
function payout_transfer_result(string $transferRef, string $status, string $failure = ''): int
{
    $rows = db_all("SELECT * FROM en_payouts WHERE transfer_ref = ? AND status = 'sending'", [$transferRef]);
    if ($rows === []) {
        return 0;
    }
    if ($status === 'success') {
        db_tx(function () use ($rows, $transferRef): void {
            $n = db_exec("UPDATE en_payouts SET status = 'paid', paid_at = UTC_TIMESTAMP(3), failure = NULL WHERE transfer_ref = ? AND status = 'sending'", [$transferRef]);
            if ($n === 0) {
                return;
            }
            $total = array_sum(array_map(fn ($r) => (int) $r['amount_minor'], $rows));
            $txn = uuid7();
            $cash = 'cash:' . (payout_provider() === 'kuda' ? 'kuda' : 'paystack');
            foreach ([['payable:tutors', $total], [$cash, -$total]] as [$account, $amt]) {
                db_exec("INSERT INTO bil_ledger_entries (id, txn_id, account, org_id, amount_minor, currency, source_type, source_id) VALUES (?, ?, ?, NULL, ?, 'NGN', 'payout', ?)",
                    [uuid7(), $txn, $account, $amt, $rows[0]['id']]);
            }
        });
        notify_in_app('user', $rows[0]['tutor_user_id'], 'tutoring', t('escrow.n_paid_title'), t('escrow.n_paid_body', ['amount' => format_money(array_sum(array_map(fn ($r) => (int) $r['amount_minor'], $rows)))]), '/tutor/payouts', 'payout:' . $transferRef);
    } elseif (in_array($status, ['failed', 'reversed'], true)) {
        db_exec("UPDATE en_payouts SET status = 'failed', failure = ? WHERE transfer_ref = ? AND status = 'sending'", [mb_substr($failure !== '' ? $failure : $status, 0, 255), $transferRef]);
    }
    return count($rows);
}

/** A bank file (CSV) for the manual provider: one row per educator in sending batches. Needs finance. */
function payouts_bank_file(): string
{
    $out = fopen('php://temp', 'w+');
    csv_put($out, ['reference', 'bank_code', 'bank_name', 'account_number', 'account_name', 'amount_naira', 'narration']);
    foreach (db_all("SELECT p.transfer_ref, SUM(p.amount_minor) AS total, a.bank_code, a.bank_name, a.account_name, a.account_number_enc
                     FROM en_payouts p JOIN en_payout_accounts a ON a.user_id = p.tutor_user_id WHERE p.status = 'sending' GROUP BY p.transfer_ref, a.user_id") as $r) {
        csv_put($out, [$r['transfer_ref'], $r['bank_code'], $r['bank_name'], (string) auth_decrypt((string) $r['account_number_enc']), $r['account_name'],
            number_format((int) $r['total'] / 100, 2, '.', ''), 'IQSkool tutoring payout']);
    }
    rewind($out);
    return (string) stream_get_contents($out);
}

/** Payouts in flight (sending), grouped by transfer reference, for finance. */
function payouts_in_flight(): array
{
    return db_all("SELECT p.transfer_ref, MAX(p.provider_ref) AS provider_ref, u.display_name AS tutor_name, SUM(p.amount_minor) AS total, MIN(p.updated_at) AS since
                   FROM en_payouts p JOIN acc_users u ON u.id = p.tutor_user_id WHERE p.status = 'sending' GROUP BY p.transfer_ref, u.display_name ORDER BY since");
}
