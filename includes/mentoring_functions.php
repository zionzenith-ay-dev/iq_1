<?php
/**
 * IQSkool — mentoring subscriptions (FR-EN-18): premium one-to-one mentoring for special students — special educational
 * needs, gifted and talented, intensive exam coaching, career and study-skills mentoring — billed per hour at a higher
 * rate than standard tutoring.
 *
 * Who can mentor: only top-tier EdNet tutors (payments.mentoring_tiers, platinum and gold by appraisal rank, with the
 * marketplace's required courses done) who apply and are approved by an admin. If a mentor drops out of the top tiers,
 * their programmes stop taking new families until they are back.
 * How families pay: hours per month × months × the hourly rate, prepaid at checkout and held in escrow. Each completed
 * session releases its minutes to the mentor after the dispute window; hours not used by the end go back to the family.
 * Safeguarding: sessions are one-to-one online with the family's knowledge; notes are shared with the family.
 * docs/billing.md §9f · docs/CLIENT_REQUIREMENTS.md FR-EN-18
 */
declare(strict_types=1);

const MENTORING_AUDIENCES = ['special_needs', 'gifted', 'exam_intensive', 'career', 'study_skills', 'talent', 'skills', 'course_field', 'leadership'];
/** Who a programme is for: the values en_mentor_offers.audience accepts (its CHECK, migration 224). A mentor's specialisms use the full list. */
const MENTORING_OFFER_AUDIENCES = ['special_needs', 'gifted', 'exam_intensive', 'career', 'study_skills'];
/** Development areas a programme and a growth plan can cover (PL-071). Copy: mentoring.areas.<key> (title, text, topics). */
const MENTORING_AREAS = ['academic', 'skills', 'talent', 'career', 'course_field', 'study_habits', 'character', 'wellbeing'];
/** Strength-discovery domains, each scored 1–5 by the mentor from activities and conversation. Copy: mentoring.strengths.<key>. */
const MENTORING_STRENGTHS = ['analytical', 'verbal', 'creative', 'practical', 'people', 'leadership', 'digital', 'physical'];
const DEV_ITEM_KINDS = ['goal', 'training', 'opportunity', 'milestone'];
const DEV_ITEM_STATUSES = ['todo', 'doing', 'done', 'missed'];
const MENTORING_MINUTES = [30, 45, 60, 90, 120];

/** The tutor's current tier if it qualifies for mentoring, else null (fresh from the appraisal ranking). */
function mentoring_tier(string $userId): ?string
{
    $e = market_eligibility($userId);
    return $e['eligible'] && in_array($e['tier'], (array) config('payments.mentoring_tiers'), true) ? $e['tier'] : null;
}

/** The stored tier (refreshed nightly and on listing saves) — cheap check for browse and checkout. */
function mentoring_stored_tier(string $userId): ?string
{
    $t = db_one('SELECT tier FROM en_tutors WHERE user_id = ?', [$userId])['tier'] ?? null;
    return in_array($t, (array) config('payments.mentoring_tiers'), true) ? $t : null;
}

function mentoring_mentor(string $userId): ?array
{
    $m = db_one('SELECT * FROM en_mentors WHERE user_id = ?', [$userId]);
    if ($m !== null) {
        $m['specialisms'] = json_decode((string) $m['specialisms'], true) ?: [];
    }
    return $m;
}

/** Approved and still top tier. */
function mentoring_can_offer(string $userId): bool
{
    $m = mentoring_mentor($userId);
    return $m !== null && $m['status'] === 'approved' && mentoring_stored_tier($userId) !== null;
}

/** A top-tier tutor applies to mentor. @return array{ok:bool, error?:string} */
function mentoring_apply(array $user, array $input): array
{
    $tier = mentoring_tier($user['id']);
    if ($tier === null) {
        return ['ok' => false, 'error' => t('mentoring.err_tier')];
    }
    $specialisms = array_values(array_intersect(MENTORING_AUDIENCES, (array) ($input['specialisms'] ?? [])));
    $statement = trim((string) ($input['statement'] ?? ''));
    if ($specialisms === []) {
        return ['ok' => false, 'error' => t('mentoring.err_specialisms')];
    }
    if (mb_strlen($statement) < 80) {
        return ['ok' => false, 'error' => t('mentoring.err_statement')];
    }
    $m = mentoring_mentor($user['id']);
    if ($m !== null && in_array($m['status'], ['approved', 'suspended'], true)) {
        return ['ok' => false, 'error' => t('mentoring.err_already')];
    }
    market_refresh_tutor($user['id']);
    db_exec("INSERT INTO en_mentors (user_id, status, specialisms, statement, tier_at_review) VALUES (?, 'pending', ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = 'pending', specialisms = VALUES(specialisms), statement = VALUES(statement), tier_at_review = VALUES(tier_at_review),
             reviewed_by = NULL, reviewed_at = NULL, review_note = NULL",
        [$user['id'], json_encode($specialisms), mb_substr($statement, 0, 1500), $tier]);
    audit('mentoring.applied', 'user', $user['id'], 'user', $user['id'], ['tier' => $tier]);
    return ['ok' => true];
}

/** Admin decision on a mentor application (or suspend an approved mentor). */
function mentoring_review(array $staff, string $userId, string $decision, string $note): array
{
    $m = mentoring_mentor($userId);
    $map = ['approve' => 'approved', 'reject' => 'rejected', 'suspend' => 'suspended'];
    if ($m === null || !isset($map[$decision]) || $staff['id'] === $userId) {
        return ['ok' => false, 'error' => t('mentoring.err_not_found')];
    }
    if ($decision === 'approve' && mentoring_tier($userId) === null) {
        return ['ok' => false, 'error' => t('mentoring.err_tier_now')];
    }
    if ($decision !== 'approve' && mb_strlen(trim($note)) < 5) {
        return ['ok' => false, 'error' => t('mentoring.err_note')];
    }
    db_exec('UPDATE en_mentors SET status = ?, reviewed_by = ?, reviewed_at = UTC_TIMESTAMP(3), review_note = ? WHERE user_id = ?',
        [$map[$decision], $staff['id'], mb_substr(trim($note), 0, 500) ?: null, $userId]);
    if ($decision !== 'approve') {
        db_exec("UPDATE en_mentor_offers SET status = 'paused' WHERE tutor_user_id = ? AND status = 'open'", [$userId]);
    }
    audit('mentoring.' . $map[$decision], 'staff', $staff['id'], 'user', $userId);
    notify_in_app('user', $userId, 'tutoring', t('mentoring.n_review_title'), t('mentoring.n_review.' . $map[$decision]), '/tutor/mentoring', 'mentor-review:' . $userId . ':' . $map[$decision]);
    return ['ok' => true];
}

/** Applications and mentors for the admin page. */
function mentoring_mentors(?string $status = null): array
{
    $rows = db_all('SELECT m.*, u.display_name, u.email, t.tier FROM en_mentors m JOIN acc_users u ON u.id = m.user_id LEFT JOIN en_tutors t ON t.user_id = m.user_id'
        . ($status !== null ? ' WHERE m.status = ?' : '') . " ORDER BY FIELD(m.status, 'pending', 'approved', 'suspended', 'rejected'), m.created_at", $status !== null ? [$status] : []);
    foreach ($rows as &$r) {
        $r['specialisms'] = json_decode((string) $r['specialisms'], true) ?: [];
    }
    return $rows;
}

// --- programmes (offers) -------------------------------------------------------------------------------------------

function mentoring_offer(string $id): ?array
{
    return db_one('SELECT o.*, u.display_name AS tutor_name FROM en_mentor_offers o JOIN acc_users u ON u.id = o.tutor_user_id WHERE o.id = ?', [$id]);
}

/** One of the mentor's own programmes (for editing), or null. */
function mentoring_own_offer(string $tutorId, string $id): ?array
{
    return db_one('SELECT * FROM en_mentor_offers WHERE id = ? AND tutor_user_id = ?', [$id, $tutorId]);
}

function mentoring_offers_for(string $tutorId): array
{
    return db_all("SELECT o.*, (SELECT COUNT(*) FROM en_mentor_subscriptions s WHERE s.offer_id = o.id AND s.status = 'active') AS mentees
                   FROM en_mentor_offers o WHERE o.tutor_user_id = ? AND o.status <> 'closed' ORDER BY o.created_at DESC", [$tutorId]);
}

/** Create or edit a programme. @return array{ok:bool, errors?:array, id?:string} */
function mentoring_offer_save(array $user, array $input): array
{
    if (!mentoring_can_offer($user['id'])) {
        return ['ok' => false, 'errors' => ['title' => t('mentoring.err_not_approved')]];
    }
    $errors = [];
    $title = trim((string) ($input['title'] ?? ''));
    $audience = (string) ($input['audience'] ?? '');
    $description = trim((string) ($input['description'] ?? ''));
    $rate = (int) round((float) ($input['hourly_rate'] ?? 0) * 100);
    $minutes = (int) ($input['session_minutes'] ?? 60);
    $max = (int) ($input['max_mentees'] ?? 5);
    $min = (int) config('payments.mentoring_rate_min_minor');
    $maxRate = (int) config('payments.mentoring_rate_max_minor');
    if (mb_strlen($title) < 5 || mb_strlen($title) > 120) {
        $errors['title'] = t('mentoring.err_title');
    }
    if (!in_array($audience, MENTORING_OFFER_AUDIENCES, true)) {
        $errors['audience'] = t('mentoring.err_audience');
    }
    if (mb_strlen($description) < 40) {
        $errors['description'] = t('mentoring.err_description');
    }
    if ($rate < $min || $rate > $maxRate) {
        $errors['hourly_rate'] = t('mentoring.err_rate', ['min' => format_money($min), 'max' => format_money($maxRate)]);
    }
    if (!in_array($minutes, MENTORING_MINUTES, true)) {
        $errors['session_minutes'] = t('mentoring.err_minutes');
    }
    if ($max < 1 || $max > 10) {
        $errors['max_mentees'] = t('mentoring.err_max');
    }
    $areas = array_values(array_intersect(MENTORING_AREAS, (array) ($input['areas'] ?? [])));
    if ($areas === []) {
        $errors['areas'] = t('mentoring.err_areas');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $areasJson = (string) json_encode($areas);
    $subject = mb_substr(trim((string) ($input['subject'] ?? '')), 0, 60) ?: null;
    $summary = mb_substr(trim((string) ($input['summary'] ?? '')), 0, 140) ?: null;
    $id = (string) ($input['id'] ?? '');
    $existing = $id !== '' ? db_one('SELECT id FROM en_mentor_offers WHERE id = ? AND tutor_user_id = ?', [$id, $user['id']]) : null;
    $status = in_array($input['status'] ?? 'open', ['open', 'paused', 'closed'], true) ? (string) ($input['status'] ?? 'open') : 'open';
    if ($existing !== null) {
        db_exec('UPDATE en_mentor_offers SET title = ?, summary = ?, audience = ?, subject = ?, areas = ?, description = ?, hourly_rate_minor = ?, session_minutes = ?, max_mentees = ?, status = ? WHERE id = ?',
            [$title, $summary, $audience, $subject, $areasJson, mb_substr($description, 0, 1500), $rate, $minutes, $max, $status, $id]);
    } else {
        $id = uuid7();
        db_exec('INSERT INTO en_mentor_offers (id, tutor_user_id, title, summary, audience, subject, areas, description, hourly_rate_minor, session_minutes, max_mentees, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $user['id'], $title, $summary, $audience, $subject, $areasJson, mb_substr($description, 0, 1500), $rate, $minutes, $max, $status]);
    }
    audit('mentoring.offer_saved', 'user', $user['id'], 'mentor_offer', $id, ['rate' => $rate, 'status' => $status]);
    return ['ok' => true, 'id' => $id];
}

/** Open programmes families can join: approved mentors who are still top tier. */
function mentoring_browse(string $audience = ''): array
{
    $tiers = (array) config('payments.mentoring_tiers');
    $in = implode(',', array_fill(0, count($tiers), '?'));
    $params = $tiers;
    $where = '';
    if (in_array($audience, MENTORING_AUDIENCES, true)) {
        $where = ' AND o.audience = ?';
        $params[] = $audience;
    }
    return db_all("SELECT o.*, u.display_name AS tutor_name, t.tier, t.headline, m.specialisms,
                   (SELECT COUNT(*) FROM en_mentor_subscriptions s WHERE s.offer_id = o.id AND s.status = 'active') AS mentees
                   FROM en_mentor_offers o JOIN en_mentors m ON m.user_id = o.tutor_user_id AND m.status = 'approved'
                   JOIN en_tutors t ON t.user_id = o.tutor_user_id AND t.tier IN ($in) JOIN acc_users u ON u.id = o.tutor_user_id
                   WHERE o.status = 'open'$where ORDER BY o.sort_order, FIELD(t.tier, 'platinum', 'gold'), o.hourly_rate_minor LIMIT 60", $params);   // sql: fixed fragment ($where is a constant clause)
}

/** The one-line card text: the summary, else the first sentence of the description, at most 140 characters. */
function mentoring_offer_summary(array $offer): string
{
    $text = trim((string) ($offer['summary'] ?? ''));
    if ($text === '') {
        $desc = trim((string) ($offer['description'] ?? ''));
        $text = preg_match('/^.+?[.!?](?=\s|$)/u', $desc, $m) ? $m[0] : $desc;
    }
    return mb_strimwidth($text, 0, 140, '…');
}

/** Every programme that is not closed, for the admin list at /admin/mentors (display order first). */
function mentoring_admin_offers(): array
{
    return db_all("SELECT o.*, u.display_name AS tutor_name,
                   (SELECT COUNT(*) FROM en_mentor_subscriptions s WHERE s.offer_id = o.id AND s.status = 'active') AS mentees
                   FROM en_mentor_offers o JOIN acc_users u ON u.id = o.tutor_user_id
                   WHERE o.status <> 'closed' ORDER BY o.sort_order, o.created_at DESC LIMIT 200");
}

/**
 * An admin edits how a programme shows on the EdNet page: the card summary, the display order and the status
 * (open, paused or closed). The mentor still owns the title, description and rate.
 * @return array{ok:bool, error?:string}
 */
function mentoring_admin_offer_update(array $admin, string $id, array $input): array
{
    if (db_one('SELECT id FROM en_mentor_offers WHERE id = ?', [$id]) === null) {
        return ['ok' => false, 'error' => t('mentoring.err_offer')];
    }
    $status = (string) ($input['status'] ?? 'open');
    if (!in_array($status, ['open', 'paused', 'closed'], true)) {
        return ['ok' => false, 'error' => t('mentoring.err_status')];
    }
    $summary = mb_substr(trim((string) ($input['summary'] ?? '')), 0, 140) ?: null;
    $order = max(0, min(999, (int) ($input['sort_order'] ?? 100)));
    db_exec('UPDATE en_mentor_offers SET summary = ?, sort_order = ?, status = ? WHERE id = ?', [$summary, $order, $status, $id]);
    audit('mentoring.offer_admin_updated', 'user', $admin['id'], 'mentor_offer', $id, ['status' => $status, 'sort_order' => $order]);
    return ['ok' => true];
}

// --- subscriptions -------------------------------------------------------------------------------------------------

/** The platform fee for a mentor's tier. */
function mentoring_fee_bps(string $tutorId): int
{
    $fees = (array) config('payments.mentoring_fee_bps');
    return (int) ($fees[mentoring_stored_tier($tutorId) ?? 'gold'] ?? 2000);
}

/**
 * A family asks for mentoring: hours per month and months; a waiting subscription is created for checkout.
 * @return array{ok:bool, error?:string, id?:string}
 */
function mentoring_subscribe(array $user, string $offerId, string $learnerId, int $hours, int $months, string $note = ''): array
{
    $offer = mentoring_offer($offerId);
    if ($offer === null || $offer['status'] !== 'open' || !mentoring_can_offer($offer['tutor_user_id'])) {
        return ['ok' => false, 'error' => t('mentoring.err_closed')];
    }
    if (!billing_can_pay_for($user, $learnerId)) {
        return ['ok' => false, 'error' => t('billing.not_your_child')];
    }
    if ($offer['audience'] === 'special_needs' && !onboarding_done($learnerId)) {   // PL-075: onboarding comes first
        return ['ok' => false, 'error' => t('onboarding.err_first')];
    }
    if (!in_array($hours, (array) config('payments.mentoring_hours'), true) || !in_array($months, (array) config('payments.mentoring_months'), true)) {
        return ['ok' => false, 'error' => t('mentoring.err_plan')];
    }
    if (db_one("SELECT 1 AS x FROM en_mentor_subscriptions WHERE offer_id = ? AND learner_id = ? AND status = 'active'", [$offerId, $learnerId]) !== null) {
        return ['ok' => false, 'error' => t('mentoring.err_already_in')];
    }
    $pending = db_one("SELECT id FROM en_mentor_subscriptions WHERE offer_id = ? AND learner_id = ? AND status = 'pending_payment'", [$offerId, $learnerId]);
    $taken = (int) db_one("SELECT COUNT(*) AS n FROM en_mentor_subscriptions WHERE offer_id = ? AND status = 'active'", [$offerId])['n'];
    if ($pending === null && $taken >= (int) $offer['max_mentees']) {
        return ['ok' => false, 'error' => t('mentoring.err_full')];
    }
    $total = (int) $offer['hourly_rate_minor'] * $hours * $months;
    $note = mb_substr(trim($note), 0, 800) ?: null;
    if ($pending !== null) {
        db_exec('UPDATE en_mentor_subscriptions SET hours_per_month = ?, months = ?, hourly_rate_minor = ?, total_minor = ?, platform_fee_bps = ?, needs_note = ?, payer_user_id = ? WHERE id = ?',
            [$hours, $months, $offer['hourly_rate_minor'], $total, mentoring_fee_bps($offer['tutor_user_id']), $note, $user['id'], $pending['id']]);
        return ['ok' => true, 'id' => $pending['id']];
    }
    $id = uuid7();
    $org = db_one('SELECT org_id FROM prf_learner_profiles WHERE id = ?', [$learnerId])['org_id'] ?? null;
    db_exec('INSERT INTO en_mentor_subscriptions (id, offer_id, tutor_user_id, learner_id, payer_user_id, org_id, hours_per_month, months, hourly_rate_minor, total_minor, platform_fee_bps, needs_note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $offerId, $offer['tutor_user_id'], $learnerId, $user['id'], $org, $hours, $months, $offer['hourly_rate_minor'], $total, mentoring_fee_bps($offer['tutor_user_id']), $note]);
    audit('mentoring.requested', 'user', $user['id'], 'mentor_subscription', $id, ['hours' => $hours, 'months' => $months], $org);
    return ['ok' => true, 'id' => $id];
}

/** The invoice line for a waiting subscription the user pays for. */
function mentoring_quote_line(array $user, string $subscriptionId): ?array
{
    $s = db_one("SELECT s.*, o.title, u.display_name AS tutor_name FROM en_mentor_subscriptions s JOIN en_mentor_offers o ON o.id = s.offer_id
                 JOIN acc_users u ON u.id = s.tutor_user_id WHERE s.id = ? AND s.status = 'pending_payment' AND s.payer_user_id = ?", [$subscriptionId, $user['id']]);
    if ($s === null || !billing_can_pay_for($user, $s['learner_id']) || !mentoring_can_offer($s['tutor_user_id'])) {
        return null;
    }
    return ['description' => t('mentoring.line', ['title' => $s['title'], 'tutor' => $s['tutor_name'], 'hours' => $s['hours_per_month'], 'months' => $s['months'],
            'rate' => format_money((int) $s['hourly_rate_minor'])]) . ' — ' . billing_learner_name($s['learner_id']),
            'price_id' => null, 'quantity' => 1, 'unit' => (int) $s['total_minor'], 'item_type' => 'mentoring', 'item_ref' => $s['id'],
            'learner_id' => $s['learner_id'], 'term_months' => (int) $s['months']];
}

/** Payment confirmed: start the subscription and hold the money in escrow by the minute. Returns [platform, tutor, held]. */
function mentoring_activate_subscription(string $id, array $invoice): array
{
    $s = db_one('SELECT * FROM en_mentor_subscriptions WHERE id = ?', [$id]);
    if ($s === null || $s['status'] !== 'pending_payment') {
        return [0, 0];
    }
    $start = gmdate('Y-m-d');
    $end = substr(billing_add_months($start . ' 00:00:00', (int) $s['months']), 0, 10);
    db_exec("UPDATE en_mentor_subscriptions SET status = 'active', invoice_id = ?, starts_on = ?, ends_on = ? WHERE id = ?", [$invoice['id'], $start, $end, $id]);
    escrow_hold_create('mentoring', $id, $invoice, $s['tutor_user_id'], $s['payer_user_id'], $s['learner_id'], $s['org_id'], (int) $s['total_minor'],
        (int) $s['platform_fee_bps'], 'minute', (int) $s['hours_per_month'] * (int) $s['months'] * 60, $end);
    emit_event('mentoring.activated', 'mentor_subscription', $id, ['hours' => (int) $s['hours_per_month'], 'months' => (int) $s['months']], $s['org_id']);
    notify_in_app('user', $s['tutor_user_id'], 'tutoring', t('mentoring.n_paid_title'), t('mentoring.n_paid_body', ['name' => billing_learner_name($s['learner_id'])]), '/tutor/mentoring');
    return [0, 0, (int) $s['total_minor']];
}

/** Cancel a subscription still waiting for payment. */
function mentoring_subscription_cancel(array $user, string $id): bool
{
    $n = db_exec("UPDATE en_mentor_subscriptions SET status = 'cancelled' WHERE id = ? AND payer_user_id = ? AND status = 'pending_payment'", [$id, $user['id']]);
    if ($n > 0) {
        audit('mentoring.cancelled', 'user', $user['id'], 'mentor_subscription', $id);
    }
    return $n > 0;
}

const MENTORING_SUB_SELECT = "SELECT s.*, o.title, o.audience, o.session_minutes, u.display_name AS tutor_name, p.display_name AS learner_name,
    COALESCE((SELECT SUM(x.minutes) FROM en_mentor_sessions x WHERE x.subscription_id = s.id AND x.status = 'completed'), 0) AS minutes_done,
    COALESCE((SELECT SUM(x.minutes) FROM en_mentor_sessions x WHERE x.subscription_id = s.id AND x.status = 'scheduled'), 0) AS minutes_booked
    FROM en_mentor_subscriptions s JOIN en_mentor_offers o ON o.id = s.offer_id JOIN acc_users u ON u.id = s.tutor_user_id
    LEFT JOIN prf_learner_profiles p ON p.id = s.learner_id";

function mentoring_subs_for_tutor(string $tutorId): array
{
    return db_all(MENTORING_SUB_SELECT . " WHERE s.tutor_user_id = ? AND s.status IN ('active','ended') ORDER BY s.status, s.ends_on DESC LIMIT 100", [$tutorId]);
}

function mentoring_subs_for_payer(string $userId): array
{
    return db_all(MENTORING_SUB_SELECT . " WHERE s.payer_user_id = ? AND s.status <> 'cancelled' ORDER BY FIELD(s.status, 'pending_payment', 'active', 'ended'), s.created_at DESC LIMIT 100", [$userId]);
}

/** Minutes bought over the whole subscription. */
function mentoring_minutes_bought(array $s): int
{
    return (int) $s['hours_per_month'] * (int) $s['months'] * 60;
}

// --- sessions ------------------------------------------------------------------------------------------------------

/** @return array{ok:bool, errors?:array, id?:string} */
function mentoring_session_schedule(array $tutor, array $input): array
{
    $errors = [];
    $s = db_one(MENTORING_SUB_SELECT . " WHERE s.id = ? AND s.tutor_user_id = ? AND s.status = 'active'", [(string) ($input['subscription_id'] ?? ''), $tutor['id']]);
    if ($s === null) {
        $errors['subscription_id'] = t('mentoring.err_sub');
    }
    $startsAt = tutoring_local_to_utc((string) ($input['date'] ?? ''), (string) ($input['time'] ?? ''));
    if ($startsAt === null) {
        $errors['date'] = t('tutoring.err_date');
    } elseif (strtotime($startsAt . ' UTC') < time() + 600) {
        $errors['date'] = t('tutoring.err_past');
    } elseif ($s !== null && substr($startsAt, 0, 10) > $s['ends_on']) {
        $errors['date'] = t('tutoring.err_after_booking', ['date' => format_date($s['ends_on'])]);
    }
    $minutes = (int) ($input['minutes'] ?? 0);
    if (!in_array($minutes, MENTORING_MINUTES, true)) {
        $errors['minutes'] = t('mentoring.err_minutes');
    } elseif ($s !== null && (int) $s['minutes_done'] + (int) $s['minutes_booked'] + $minutes > mentoring_minutes_bought($s)) {
        $errors['minutes'] = t('mentoring.err_hours_left', ['n' => max(0, mentoring_minutes_bought($s) - (int) $s['minutes_done'] - (int) $s['minutes_booked'])]);
    }
    $topic = trim((string) ($input['topic'] ?? ''));
    if (mb_strlen($topic) < 3 || mb_strlen($topic) > 160) {
        $errors['topic'] = t('tutoring.err_topic');
    }
    $link = trim((string) ($input['meeting_link'] ?? ''));
    if ($link !== '' && (!filter_var($link, FILTER_VALIDATE_URL) || !str_starts_with($link, 'https://') || strlen($link) > 300)) {
        $errors['meeting_link'] = t('tutoring.err_link');
    }
    if ($errors === [] && db_one("SELECT id FROM en_mentor_sessions WHERE tutor_user_id = ? AND status = 'scheduled'
                                  AND starts_at < DATE_ADD(?, INTERVAL ? MINUTE) AND DATE_ADD(starts_at, INTERVAL minutes MINUTE) > ?",
        [$tutor['id'], $startsAt, $minutes, $startsAt]) !== null) {
        $errors['time'] = t('tutoring.err_overlap');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    db_exec('INSERT INTO en_mentor_sessions (id, subscription_id, tutor_user_id, learner_id, starts_at, minutes, topic, meeting_link) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $s['id'], $tutor['id'], $s['learner_id'], $startsAt, $minutes, $topic, $link ?: null]);
    audit('mentoring.session_scheduled', 'user', $tutor['id'], 'mentor_session', $id, ['starts_at' => $startsAt]);
    notify_in_app('user', $s['payer_user_id'], 'tutoring', t('mentoring.n_session_title'), t('mentoring.n_session_body', ['name' => (string) $s['learner_name'], 'when' => tutoring_local($startsAt)]), '/parent/etutoring#specialists');
    return ['ok' => true, 'id' => $id];
}

/** Complete a session that has started: notes for the family, and its minutes released from escrow. */
function mentoring_session_complete(array $tutor, string $id, string $notes): array
{
    $x = db_one('SELECT * FROM en_mentor_sessions WHERE id = ? AND tutor_user_id = ?', [$id, $tutor['id']]);
    $notes = trim($notes);
    if ($x === null || $x['status'] !== 'scheduled') {
        return ['ok' => false, 'error' => t('tutoring.err_not_found')];
    }
    if (strtotime($x['starts_at'] . ' UTC') > time()) {
        return ['ok' => false, 'error' => t('tutoring.err_not_started')];
    }
    if (mb_strlen($notes) < 10) {
        return ['ok' => false, 'error' => t('tutoring.err_notes')];
    }
    db_exec("UPDATE en_mentor_sessions SET status = 'completed', notes = ?, completed_at = UTC_TIMESTAMP(3) WHERE id = ?", [mb_substr($notes, 0, 1000), $id]);
    escrow_release('mentoring', $x['subscription_id'], 'mentor_session', $id, (int) $x['minutes']);
    audit('mentoring.session_completed', 'user', $tutor['id'], 'mentor_session', $id);
    $profile = db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [$x['learner_id']]);
    if ($profile) {
        learning_event($profile, 'examprep', 'completed', 'mentoring', $id, true, null, (int) $x['minutes'] * 60000, ['subject' => 'mentoring', 'title' => $x['topic']]);
    }
    return ['ok' => true];
}

/** The mentor or the paying family cancels an upcoming session; its minutes are free to book again. */
function mentoring_session_cancel(array $user, string $id): array
{
    $x = db_one('SELECT x.*, s.payer_user_id FROM en_mentor_sessions x JOIN en_mentor_subscriptions s ON s.id = x.subscription_id WHERE x.id = ?', [$id]);
    if ($x === null || $x['status'] !== 'scheduled' || ($x['tutor_user_id'] !== $user['id'] && $x['payer_user_id'] !== $user['id'])) {
        return ['ok' => false, 'error' => t('tutoring.err_not_found')];
    }
    if (strtotime($x['starts_at'] . ' UTC') < time()) {
        return ['ok' => false, 'error' => t('tutoring.err_started')];
    }
    db_exec("UPDATE en_mentor_sessions SET status = 'cancelled', cancelled_by = ? WHERE id = ?", [$user['id'], $id]);
    audit('mentoring.session_cancelled', 'user', $user['id'], 'mentor_session', $id);
    return ['ok' => true];
}

/** Sessions of a subscription (newest first). */
function mentoring_sessions(string $subscriptionId): array
{
    return db_all('SELECT * FROM en_mentor_sessions WHERE subscription_id = ? ORDER BY starts_at DESC LIMIT 100', [$subscriptionId]);
}

/** Upcoming sessions for a mentor. */
function mentoring_upcoming_for_tutor(string $tutorId): array
{
    return db_all("SELECT x.*, p.display_name AS learner_name, o.title FROM en_mentor_sessions x JOIN en_mentor_subscriptions s ON s.id = x.subscription_id
                   JOIN en_mentor_offers o ON o.id = s.offer_id LEFT JOIN prf_learner_profiles p ON p.id = x.learner_id
                   WHERE x.tutor_user_id = ? AND x.status = 'scheduled' ORDER BY x.starts_at LIMIT 50", [$tutorId]);
}

/** End subscriptions whose term is over (nightly, with the escrow run). */
function mentoring_end_due(?string $today = null): int
{
    return db_exec("UPDATE en_mentor_subscriptions SET status = 'ended' WHERE status = 'active' AND ends_on <= ?", [$today ?? gmdate('Y-m-d')]);
}

// --- Growth plans (PL-071) ------------------------------------------------------------------------------------------
// One plan per mentoring subscription. The mentor runs strength discovery (eight domains scored 1–5 with evidence), notes
// the learner's interests and aspirations, picks the focus areas, and builds the plan: goals, training steps,
// opportunities and milestones, each with an area, an optional due date and a status. The family and the learner see it
// read-only. Opportunities are text only (name, provider, deadline) — never a link — so a child never sees a shopping link.

/** The development areas an offer covers (JSON column), in MENTORING_AREAS order. */
function mentoring_offer_areas(array $offer): array
{
    $a = json_decode((string) ($offer['areas'] ?? '[]'), true);
    return array_values(array_intersect(MENTORING_AREAS, is_array($a) ? $a : []));
}

function dev_plan_decode(?array $plan): ?array
{
    if ($plan === null) {
        return null;
    }
    $strengths = json_decode((string) $plan['strengths'], true);
    $focus = json_decode((string) $plan['focus_areas'], true);
    $plan['strengths'] = is_array($strengths) ? array_intersect_key(array_map('intval', $strengths), array_flip(MENTORING_STRENGTHS)) : [];
    $plan['focus_areas'] = array_values(array_intersect(MENTORING_AREAS, is_array($focus) ? $focus : []));
    return $plan;
}

const DEV_PLAN_SELECT = 'SELECT p.*, s.status AS sub_status, s.payer_user_id, s.ends_on, o.title AS programme, o.audience, u.display_name AS tutor_name,
                         lp.display_name AS learner_name FROM en_dev_plans p JOIN en_mentor_subscriptions s ON s.id = p.subscription_id
                         JOIN en_mentor_offers o ON o.id = s.offer_id JOIN acc_users u ON u.id = p.tutor_user_id
                         JOIN prf_learner_profiles lp ON lp.id = p.learner_id';

/** The mentor's plan for one of their subscriptions (created on first open from the programme's areas). */
function dev_plan_for_tutor(array $tutor, string $subscriptionId): ?array
{
    $s = db_one("SELECT s.*, o.areas FROM en_mentor_subscriptions s JOIN en_mentor_offers o ON o.id = s.offer_id WHERE s.id = ? AND s.tutor_user_id = ? AND s.status IN ('active','ended')",
        [$subscriptionId, $tutor['id']]);
    if ($s === null) {
        return null;
    }
    if (db_one('SELECT id FROM en_dev_plans WHERE subscription_id = ?', [$s['id']]) === null) {
        db_exec('INSERT IGNORE INTO en_dev_plans (id, subscription_id, learner_id, tutor_user_id, focus_areas) VALUES (?, ?, ?, ?, ?)',
            [uuid7(), $s['id'], $s['learner_id'], $tutor['id'], (string) json_encode(mentoring_offer_areas($s))]);
    }
    return dev_plan_decode(db_one(DEV_PLAN_SELECT . ' WHERE p.subscription_id = ?', [$s['id']]));
}

/** A plan the payer (parent) may read: their own subscription. */
function dev_plan_for_payer(array $payer, string $subscriptionId): ?array
{
    return dev_plan_decode(db_one(DEV_PLAN_SELECT . ' WHERE p.subscription_id = ? AND s.payer_user_id = ?', [$subscriptionId, $payer['id']]));
}

/** Plans for one learner (the learner's own view), newest first. */
function dev_plans_for_learner(string $learnerId): array
{
    return array_map('dev_plan_decode', db_all(DEV_PLAN_SELECT . " WHERE p.learner_id = ? AND s.status IN ('active','ended') ORDER BY p.status, p.updated_at DESC LIMIT 10", [$learnerId]));
}

/** Subscription id => plan id for a payer, so the family page can link each mentoring to its plan. */
function dev_plan_ids_for_payer(string $payerId): array
{
    return array_column(db_all('SELECT p.subscription_id, p.id FROM en_dev_plans p JOIN en_mentor_subscriptions s ON s.id = p.subscription_id WHERE s.payer_user_id = ?', [$payerId]), 'id', 'subscription_id');
}

/** Items of a plan grouped by kind, in DEV_ITEM_KINDS order. */
function dev_plan_items(string $planId): array
{
    $out = array_fill_keys(DEV_ITEM_KINDS, []);
    foreach (db_all('SELECT * FROM en_dev_plan_items WHERE plan_id = ? ORDER BY FIELD(status, \'doing\', \'todo\', \'done\', \'missed\'), due_on IS NULL, due_on, sort_order, created_at', [$planId]) as $it) {
        $out[$it['kind']][] = $it;
    }
    return $out;
}

/** The learner's top strengths (score 4 or 5), best first. */
function dev_top_strengths(array $plan, int $limit = 3): array
{
    $s = array_filter($plan['strengths'], fn ($v) => $v >= 4);
    arsort($s);
    return array_slice(array_keys($s), 0, $limit);
}

/** Done items out of all items (missed ones count as not done). */
function dev_plan_progress(array $items): array
{
    $all = array_merge(...array_values($items));
    return ['done' => count(array_filter($all, fn ($i) => $i['status'] === 'done')), 'total' => count($all)];
}

/** Save the profile part of a plan: strength scores and evidence, interests, aspirations, focus areas. */
function dev_plan_save_profile(array $tutor, string $subscriptionId, array $input): array
{
    $plan = dev_plan_for_tutor($tutor, $subscriptionId);
    if ($plan === null) {
        return ['ok' => false, 'error' => t('mentoring.err_not_found')];
    }
    $scores = [];
    foreach (MENTORING_STRENGTHS as $k) {
        $v = (int) ($input['strength'][$k] ?? 0);
        if ($v >= 1 && $v <= 5) {
            $scores[$k] = $v;
        }
    }
    $focus = array_values(array_intersect(MENTORING_AREAS, (array) ($input['focus_areas'] ?? [])));
    if ($focus === []) {
        return ['ok' => false, 'error' => t('mentoring.err_areas')];
    }
    db_exec('UPDATE en_dev_plans SET strengths = ?, strengths_note = ?, interests = ?, aspirations = ?, focus_areas = ?, status = ? WHERE id = ?', [
        (string) json_encode($scores), mb_substr(trim((string) ($input['strengths_note'] ?? '')), 0, 1000), mb_substr(trim((string) ($input['interests'] ?? '')), 0, 500),
        mb_substr(trim((string) ($input['aspirations'] ?? '')), 0, 500), (string) json_encode($focus), ($input['status'] ?? '') === 'completed' ? 'completed' : 'active', $plan['id']]);
    audit('mentoring.plan_saved', 'user', $tutor['id'], 'dev_plan', (string) $plan['id'], ['strengths' => count($scores)]);
    return ['ok' => true];
}

/** Add a step to a plan: goal, training, opportunity or milestone. */
function dev_plan_add_item(array $tutor, string $subscriptionId, array $input): array
{
    $plan = dev_plan_for_tutor($tutor, $subscriptionId);
    if ($plan === null) {
        return ['ok' => false, 'error' => t('mentoring.err_not_found')];
    }
    $kind = (string) ($input['kind'] ?? '');
    $area = (string) ($input['area'] ?? '');
    $title = trim((string) ($input['title'] ?? ''));
    $due = (string) ($input['due_on'] ?? '');
    if (!in_array($kind, DEV_ITEM_KINDS, true) || !in_array($area, MENTORING_AREAS, true)) {
        return ['ok' => false, 'error' => t('mentoring.err_item_kind')];
    }
    if (mb_strlen($title) < 3 || mb_strlen($title) > 160) {
        return ['ok' => false, 'error' => t('mentoring.err_item_title')];
    }
    if ($due !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
        return ['ok' => false, 'error' => t('mentoring.err_item_due')];
    }
    if ((int) db_one('SELECT COUNT(*) AS n FROM en_dev_plan_items WHERE plan_id = ?', [$plan['id']])['n'] >= 60) {
        return ['ok' => false, 'error' => t('mentoring.err_item_max')];
    }
    $id = uuid7();
    db_exec('INSERT INTO en_dev_plan_items (id, plan_id, kind, area, title, detail, provider, due_on, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $plan['id'], $kind, $area, $title, mb_substr(trim((string) ($input['detail'] ?? '')), 0, 600), mb_substr(trim((string) ($input['provider'] ?? '')), 0, 120), $due ?: null, $tutor['id']]);
    audit('mentoring.plan_item_added', 'user', $tutor['id'], 'dev_plan', (string) $plan['id'], ['kind' => $kind, 'area' => $area]);
    return ['ok' => true, 'id' => $id];
}

/** Move a step to todo, doing, done or missed (only the plan's mentor). */
function dev_plan_item_status(array $tutor, string $itemId, string $status): bool
{
    if (!in_array($status, DEV_ITEM_STATUSES, true)) {
        return false;
    }
    $it = db_one('SELECT i.id FROM en_dev_plan_items i JOIN en_dev_plans p ON p.id = i.plan_id WHERE i.id = ? AND p.tutor_user_id = ?', [$itemId, $tutor['id']]);
    if ($it === null) {
        return false;
    }
    db_exec('UPDATE en_dev_plan_items SET status = ? WHERE id = ?', [$status, $itemId]);
    return true;
}

/* ------------------------------------------------------------------------------------------------------------------
 * Special-kid onboarding (PL-075, en_special_onboarding): every special-needs programme starts with a compulsory
 * onboarding session with the parent and the child. The parent asks for it (the child's needs, concerns and free
 * times); an approved specialist (a mentor with the special_needs specialism) schedules it, evaluates the child with the
 * parent, maps a weekly schedule and recommends subject-specific or general learning programmes. Special-needs
 * programmes can be booked once the child's onboarding is completed (mentoring_subscribe()).
 * ---------------------------------------------------------------------------------------------------------------- */

const ONBOARDING_NEEDS = ['adhd', 'dyslexia', 'dyscalculia', 'dysgraphia', 'dyspraxia', 'autism', 'speech_language', 'processing', 'other'];
const ONBOARDING_DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
const ONBOARDING_PARTS = ['morning', 'afternoon', 'evening'];
const ONBOARDING_TRACKS = ['subject', 'general', 'both'];
const ONBOARDING_MINUTES = 60;   // the onboarding session itself (parent and child together)

/** The valid "mon_afternoon" style slots from user input. @return list<string> */
function onboarding_slots(mixed $input): array
{
    $ok = [];
    foreach (ONBOARDING_DAYS as $d) {
        foreach (ONBOARDING_PARTS as $p) {
            $ok[] = "{$d}_{$p}";
        }
    }
    return array_values(array_intersect($ok, array_filter((array) $input, 'is_string')));
}

/** Decode the JSON columns of an onboarding row. */
function onboarding_decode(?array $row): ?array
{
    if ($row === null) {
        return null;
    }
    $row['needs'] = json_decode((string) $row['needs'], true) ?: [];
    $row['availability'] = json_decode((string) $row['availability'], true) ?: [];
    $row['schedule_map'] = json_decode((string) ($row['schedule_map'] ?? ''), true) ?: [];
    return $row;
}

const ONBOARDING_SELECT = 'SELECT o.*, p.display_name AS learner_name, p.birth_year, p.birth_month, g.display_name AS guardian_name, s.display_name AS specialist_name
                           FROM en_special_onboarding o JOIN prf_learner_profiles p ON p.id = o.learner_id JOIN acc_users g ON g.id = o.guardian_user_id
                           LEFT JOIN acc_users s ON s.id = o.specialist_user_id';

/** Has this child completed the special-kid onboarding? */
function onboarding_done(string $learnerId): bool
{
    return db_one("SELECT 1 AS x FROM en_special_onboarding WHERE learner_id = ? AND status = 'completed' LIMIT 1", [$learnerId]) !== null;
}

/** The child's latest onboarding that is not cancelled, or null. */
function onboarding_for_learner(string $learnerId): ?array
{
    return onboarding_decode(db_one(ONBOARDING_SELECT . " WHERE o.learner_id = ? AND o.status <> 'cancelled' ORDER BY o.created_at DESC LIMIT 1", [$learnerId]));
}

/** Onboardings a parent asked for (newest first). */
function onboarding_for_guardian(string $userId): array
{
    return array_map('onboarding_decode', db_all(ONBOARDING_SELECT . " WHERE o.guardian_user_id = ? AND o.status <> 'cancelled' ORDER BY o.created_at DESC", [$userId]));
}

/** A parent asks for the onboarding session. @return array{ok:bool, id?:string, errors?:array<string,string>} */
function onboarding_request(array $user, array $input): array
{
    $learnerId = (string) ($input['learner'] ?? '');
    $needs = array_values(array_intersect(ONBOARDING_NEEDS, array_filter((array) ($input['needs'] ?? []), 'is_string')));
    $slots = onboarding_slots($input['availability'] ?? []);
    $concerns = mb_substr(trim((string) ($input['concerns'] ?? '')), 0, 800);
    $errors = [];
    if (!billing_can_pay_for($user, $learnerId)) {
        $errors['learner'] = t('billing.not_your_child');
    } elseif (($open = onboarding_for_learner($learnerId)) !== null) {
        $errors['learner'] = t($open['status'] === 'completed' ? 'onboarding.err_done' : 'onboarding.err_open');
    }
    if ($needs === []) {
        $errors['needs'] = t('onboarding.err_needs');
    }
    if ($slots === []) {
        $errors['availability'] = t('onboarding.err_slots');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    db_exec('INSERT INTO en_special_onboarding (id, learner_id, guardian_user_id, needs, concerns, availability) VALUES (?, ?, ?, ?, ?, ?)',
        [$id, $learnerId, $user['id'], json_encode($needs), $concerns !== '' ? $concerns : null, json_encode($slots)]);
    audit('onboarding.requested', 'user', $user['id'], 'special_onboarding', $id, ['needs' => $needs]);
    return ['ok' => true, 'id' => $id];
}

/** A parent cancels an onboarding that has not happened yet. */
function onboarding_cancel(array $user, string $id): bool
{
    $n = db_exec("UPDATE en_special_onboarding SET status = 'cancelled' WHERE id = ? AND guardian_user_id = ? AND status IN ('requested', 'scheduled')", [$id, $user['id']]);
    if ($n > 0) {
        audit('onboarding.cancelled', 'user', $user['id'], 'special_onboarding', $id);
    }
    return $n > 0;
}

/** Approved specialists for special needs (an approved mentor with the special_needs specialism) run onboarding. */
function onboarding_is_specialist(string $userId): bool
{
    $m = mentoring_mentor($userId);
    return $m !== null && $m['status'] === 'approved' && in_array('special_needs', $m['specialisms'], true);
}

/** The specialist's onboarding desk: waiting requests nobody has taken, and their own. Grouped by status. */
function onboarding_queue(array $specialist): array
{
    $rows = array_map('onboarding_decode', db_all(ONBOARDING_SELECT . " WHERE (o.status = 'requested' AND o.specialist_user_id IS NULL) OR (o.specialist_user_id = ? AND o.status <> 'cancelled')
                                                  ORDER BY FIELD(o.status, 'scheduled', 'requested', 'completed'), COALESCE(o.scheduled_at, o.created_at)", [$specialist['id']]));
    $out = ['requested' => [], 'scheduled' => [], 'completed' => []];
    foreach ($rows as $r) {
        $out[$r['status']][] = $r;
    }
    return $out;
}

/** A specialist takes a waiting request and books the session with the parent and child. */
function onboarding_schedule(array $specialist, string $id, array $input): array
{
    if (!onboarding_is_specialist($specialist['id'])) {
        return ['ok' => false, 'errors' => ['id' => t('onboarding.err_not_specialist')]];
    }
    $row = db_one("SELECT * FROM en_special_onboarding WHERE id = ? AND status IN ('requested', 'scheduled') AND (specialist_user_id IS NULL OR specialist_user_id = ?)", [$id, $specialist['id']]);
    $errors = [];
    if ($row === null) {
        $errors['id'] = t('onboarding.err_missing');
    }
    $at = tutoring_local_to_utc((string) ($input['date'] ?? ''), (string) ($input['time'] ?? ''));
    if ($at === null) {
        $errors['date'] = t('tutoring.err_date');
    } elseif (strtotime($at . ' UTC') < time() + 600) {
        $errors['date'] = t('tutoring.err_past');
    }
    $link = trim((string) ($input['meeting_link'] ?? ''));
    if ($link !== '' && (!filter_var($link, FILTER_VALIDATE_URL) || !str_starts_with($link, 'https://') || strlen($link) > 300)) {
        $errors['meeting_link'] = t('tutoring.err_link');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    db_exec("UPDATE en_special_onboarding SET specialist_user_id = ?, status = 'scheduled', scheduled_at = ?, meeting_link = ? WHERE id = ?", [$specialist['id'], $at, $link ?: null, $id]);
    audit('onboarding.scheduled', 'user', $specialist['id'], 'special_onboarding', $id, ['at' => $at]);
    $name = (string) (db_one('SELECT display_name FROM prf_learner_profiles WHERE id = ?', [$row['learner_id']])['display_name'] ?? '');
    notify_in_app('user', $row['guardian_user_id'], 'tutoring', t('onboarding.n_scheduled_title'), t('onboarding.n_scheduled_body', ['name' => $name, 'when' => tutoring_local($at)]), '/parent/etutoring#specialists');
    return ['ok' => true];
}

/**
 * After the session: the specialist records the evaluation, the confirmed needs, the weekly schedule map (free slots,
 * sessions a week, minutes a session) and the recommended track (subject-specific, general learning or both).
 */
function onboarding_complete(array $specialist, string $id, array $input): array
{
    $row = db_one("SELECT * FROM en_special_onboarding WHERE id = ? AND status = 'scheduled' AND specialist_user_id = ?", [$id, $specialist['id']]);
    $errors = [];
    if ($row === null) {
        $errors['id'] = t('onboarding.err_missing');
    }
    $needs = array_values(array_intersect(ONBOARDING_NEEDS, array_filter((array) ($input['needs'] ?? []), 'is_string')));
    $slots = onboarding_slots($input['slots'] ?? []);
    $evaluation = trim((string) ($input['evaluation'] ?? ''));
    $perWeek = (int) ($input['per_week'] ?? 0);
    $minutes = (int) ($input['minutes'] ?? 0);
    $track = (string) ($input['track'] ?? '');
    if ($needs === []) {
        $errors['needs'] = t('onboarding.err_needs');
    }
    if (mb_strlen($evaluation) < 40 || mb_strlen($evaluation) > 2000) {
        $errors['evaluation'] = t('onboarding.err_evaluation');
    }
    if ($slots === []) {
        $errors['slots'] = t('onboarding.err_slots');
    }
    if ($perWeek < 1 || $perWeek > 5) {
        $errors['per_week'] = t('onboarding.err_per_week');
    }
    if (!in_array($minutes, MENTORING_MINUTES, true)) {
        $errors['minutes'] = t('mentoring.err_minutes');
    }
    if (!in_array($track, ONBOARDING_TRACKS, true)) {
        $errors['track'] = t('onboarding.err_track');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    db_exec("UPDATE en_special_onboarding SET status = 'completed', needs = ?, evaluation = ?, schedule_map = ?, track = ?, completed_at = UTC_TIMESTAMP(3) WHERE id = ?",
        [json_encode($needs), $evaluation, json_encode(['slots' => $slots, 'per_week' => $perWeek, 'minutes' => $minutes]), $track, $id]);
    audit('onboarding.completed', 'user', $specialist['id'], 'special_onboarding', $id, ['track' => $track]);
    $name = (string) (db_one('SELECT display_name FROM prf_learner_profiles WHERE id = ?', [$row['learner_id']])['display_name'] ?? '');
    notify_in_app('user', $row['guardian_user_id'], 'tutoring', t('onboarding.n_done_title'), t('onboarding.n_done_body', ['name' => $name]), '/parent/etutoring#specialists');
    return ['ok' => true];
}

/** "Mon afternoon, Wed evening" for a list of slots. */
function onboarding_slot_text(array $slots): string
{
    return implode(', ', array_map(function (string $s): string {
        [$d, $p] = explode('_', $s, 2);
        return t('onboarding.days.' . $d) . ' ' . t('onboarding.parts.' . $p);
    }, $slots));
}

/** Programmes to suggest after onboarding: special-needs programmes first, then the rest for the recommended track. */
function onboarding_next_offers(?array $onboarding, int $limit = 3): array
{
    $all = mentoring_browse();
    if ($onboarding === null || $onboarding['status'] !== 'completed') {
        return [];
    }
    $want = $onboarding['track'] === 'general' ? ['special_needs', 'study_skills'] : ($onboarding['track'] === 'subject' ? ['special_needs', 'exam_intensive'] : ['special_needs', 'study_skills', 'exam_intensive']);
    $picked = array_values(array_filter($all, fn (array $o): bool => in_array($o['audience'], $want, true)));
    usort($picked, fn ($a, $b) => (int) ($b['audience'] === 'special_needs') <=> (int) ($a['audience'] === 'special_needs'));
    return array_slice($picked, 0, $limit);
}
