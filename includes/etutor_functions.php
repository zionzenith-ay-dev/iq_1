<?php
/**
 * IQSkool — eTutor (EdNet): an educator's own students and live classes.
 *
 * 1. Registration links: a teacher or tutor makes a link (/etutor/join?code=…) and shares it. Families and students
 *    who open it sign up (or sign in), choose the learner and join the educator's students; the link can point them
 *    to a plan (Pro, Elite, Genius, family bundles) or to one of the educator's direct eTutoring classes. The first link
 *    an account came through is its referral: plans that account buys in the referral window earn the educator a
 *    share (payments.etutor_referral_bps), paid with the monthly payouts.
 * 2. Direct eTutoring: the educator sells a class (en_etutor_offers) at a monthly price for a fixed number of live
 *    lessons a month. Families prepay 1, 3 or 6 months (checkout type "etutoring").
 * 3. Live classroom: the educator schedules each month's lessons (never more than the class promises a month), starts
 *    a lesson so learners can join the room, marks attendance and completes it with notes and homework. Each month the
 *    payout run pays the educator for the lessons delivered; lessons not delivered are owed back to the family
 *    (billing.refund_due, listed for finance).
 *
 * Times are entered and shown in Africa/Lagos (config app.timezone) and stored in UTC; a "month" is a local calendar
 * month ("YYYY-MM"). Educators see a joined learner's progress like a tutor with an active booking (authz_relation()).
 * Spec: docs/CLIENT_REQUIREMENTS.md FR-EN-15–17 · docs/billing.md §9d · docs/DATABASE.md §5.11
 */
declare(strict_types=1);

const ETUTOR_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // no 0/O, 1/I
const ETUTOR_CODE_LENGTH = 10;
const ETUTOR_LEVELS = ['elementary', 'middle-school', 'high-school', 'a-level'];
const ETUTOR_MAX_LESSONS_PER_MONTH = 20;
const ETUTOR_MAX_STUDENTS = 50;
const ETUTOR_JOIN_EARLY_MINUTES = 15;   // learners may open the room this long before the start time once it is live
const ETUTOR_ATTENDANCE = ['present', 'late', 'absent'];
const ETUTOR_REQUIRED_COURSES = ['safeguarding-essentials'];   // before a class can open to families (SG-12)

/* --- registration links --------------------------------------------------------------------------------------- */

function etutor_code_new(): string
{
    do {
        $code = '';
        for ($i = 0; $i < ETUTOR_CODE_LENGTH; $i++) {
            $code .= ETUTOR_CODE_ALPHABET[random_int(0, strlen(ETUTOR_CODE_ALPHABET) - 1)];
        }
    } while (db_one('SELECT 1 AS x FROM en_etutor_links WHERE code = ?', [$code]) !== null);
    return $code;
}

/** What someone types or pastes: upper case, only code characters. */
function etutor_code_normalise(string $input): string
{
    return substr((string) preg_replace('/[^A-Z0-9]/', '', strtoupper($input)), 0, ETUTOR_CODE_LENGTH);
}

function etutor_join_url(string $code): string
{
    return url('/etutor/join?code=' . rawurlencode($code));
}

/** @return array{ok:bool, errors?:array, id?:string, code?:string} */
function etutor_link_create(array $user, array $input): array
{
    $errors = [];
    $label = trim((string) ($input['label'] ?? ''));
    if (mb_strlen($label) < 2 || mb_strlen($label) > 80) {
        $errors['label'] = t('etutor.err_label');
    }
    $plan = (string) ($input['plan_code'] ?? '');
    if ($plan !== '' && !in_array($plan, billing_plan_codes(), true)) {
        $errors['plan_code'] = t('etutor.err_plan');
    }
    $offerId = (string) ($input['offer_id'] ?? '');
    if ($offerId !== '') {
        $offer = etutor_offer($offerId);
        if ($offer === null || $offer['educator_user_id'] !== $user['id'] || $offer['status'] === 'closed') {
            $errors['offer_id'] = t('etutor.err_offer');
        }
    }
    $maxUses = trim((string) ($input['max_uses'] ?? ''));
    if ($maxUses !== '' && (!ctype_digit($maxUses) || (int) $maxUses < 1 || (int) $maxUses > 10000)) {
        $errors['max_uses'] = t('etutor.err_max_uses');
    }
    $days = trim((string) ($input['expires_days'] ?? ''));
    if ($days !== '' && (!ctype_digit($days) || (int) $days < 1 || (int) $days > 365)) {
        $errors['expires_days'] = t('etutor.err_expires');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    $code = etutor_code_new();
    db_exec('INSERT INTO en_etutor_links (id, educator_user_id, code, label, plan_code, offer_id, max_uses, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $user['id'], $code, $label, $plan ?: null, $offerId ?: null, $maxUses === '' ? null : (int) $maxUses,
         $days === '' ? null : gmdate('Y-m-d H:i:s', time() + (int) $days * 86400)]);
    audit('etutor.link_created', 'user', $user['id'], 'etutor_link', $id, ['plan' => $plan, 'offer' => $offerId]);
    return ['ok' => true, 'id' => $id, 'code' => $code];
}

function etutor_link_set_active(array $user, string $id, bool $active): bool
{
    $n = db_exec('UPDATE en_etutor_links SET active = ? WHERE id = ? AND educator_user_id = ?', [$active ? 1 : 0, $id, $user['id']]);
    if ($n > 0) {
        audit($active ? 'etutor.link_on' : 'etutor.link_off', 'user', $user['id'], 'etutor_link', $id);
    }
    return $n > 0;
}

/** An educator's links with how many learners joined through each. */
function etutor_links(string $educatorId): array
{
    return db_all('SELECT l.*, o.title AS offer_title,
                          (SELECT COUNT(*) FROM en_etutor_students s WHERE s.link_id = l.id) AS joined
                   FROM en_etutor_links l LEFT JOIN en_etutor_offers o ON o.id = l.offer_id
                   WHERE l.educator_user_id = ? ORDER BY l.created_at DESC', [$educatorId]);
}

/** Why a link can't be used, or null when it can. */
function etutor_link_problem(?array $link): ?string
{
    return match (true) {
        $link === null => 'not_found',
        (int) $link['active'] !== 1 => 'off',
        $link['expires_at'] !== null && strtotime((string) $link['expires_at'] . ' UTC') < time() => 'expired',
        $link['max_uses'] !== null && (int) $link['uses'] >= (int) $link['max_uses'] => 'full',
        default => null,
    };
}

/** A link by its code, with the educator's name and profile headline and the class it points to. */
function etutor_link_by_code(string $code): ?array
{
    $code = etutor_code_normalise($code);
    if (strlen($code) !== ETUTOR_CODE_LENGTH) {
        return null;
    }
    return db_one('SELECT l.*, u.display_name AS educator_name, u.status AS educator_status,
                          (SELECT p.headline FROM en_educator_profiles p WHERE p.id = l.educator_user_id) AS headline
                   FROM en_etutor_links l JOIN acc_users u ON u.id = l.educator_user_id WHERE l.code = ?', [$code]);
}

/** Plans a link can point to: code => name. */
function etutor_plan_choices(): array
{
    $out = [];
    foreach (billing_plan_codes() as $code) {
        $out[$code] = (string) (db_one('SELECT name FROM cat_products WHERE code = ?', [$code])['name'] ?? $code);
    }
    return $out;
}

/** Record which educator's link brought an account (the first one wins). */
function etutor_note_referral(string $userId, array $link): void
{
    if ($userId === $link['educator_user_id']) {
        return;
    }
    db_exec('INSERT IGNORE INTO en_etutor_referrals (user_id, link_id, educator_user_id) VALUES (?, ?, ?)', [$userId, $link['id'], $link['educator_user_id']]);
}

/**
 * After sign-up through a link: credit the referral to the account just created. Registration never says whether an
 * email was already in use, so only an account created in the last few minutes and not yet verified is credited.
 */
function etutor_note_signup(string $email, string $code): void
{
    $link = etutor_link_by_code($code);
    if (etutor_link_problem($link) !== null) {
        return;
    }
    $u = db_one('SELECT id FROM acc_users WHERE email = ? AND email_verified_at IS NULL AND created_at > DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 10 MINUTE)',
        [mb_strtolower(trim($email))]);
    if ($u !== null) {
        etutor_note_referral($u['id'], $link);
    }
}

/**
 * Join an educator through a link for a learner the user is responsible for (their child, or themself).
 * Returns where to go next: the class checkout, the plan checkout, or the learner's eTutoring page.
 * @return array{ok:bool, error?:string, redirect?:string, message?:string}
 */
function etutor_join(array $user, string $code, string $learnerId, int $months = 1): array
{
    $link = etutor_link_by_code($code);
    $problem = etutor_link_problem($link);
    if ($problem !== null || $link['educator_status'] !== 'active') {
        return ['ok' => false, 'error' => t('etutor.link_' . ($problem ?? 'off'))];
    }
    if ($link['educator_user_id'] === $user['id']) {
        return ['ok' => false, 'error' => t('etutor.err_own_link')];
    }
    $rel = authz_relation($user, $learnerId);
    if (!in_array($rel, ['self', 'guardian'], true)) {
        return ['ok' => false, 'error' => t('billing.not_your_child')];
    }
    $isNew = db_tx(function () use ($user, $link, $learnerId): bool {
        $was = db_one('SELECT status FROM en_etutor_students WHERE educator_user_id = ? AND learner_id = ?', [$link['educator_user_id'], $learnerId]);
        db_exec("INSERT INTO en_etutor_students (educator_user_id, learner_id, link_id, joined_by_user_id) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE status = 'active', link_id = VALUES(link_id), joined_by_user_id = VALUES(joined_by_user_id)",
            [$link['educator_user_id'], $learnerId, $link['id'], $user['id']]);
        if ($was === null) {
            db_exec('UPDATE en_etutor_links SET uses = uses + 1 WHERE id = ?', [$link['id']]);
        }
        return $was === null || $was['status'] !== 'active';
    });
    etutor_note_referral($user['id'], $link);
    class_default_sync($learnerId);   // taught by this educator now, so out of the IQSkool Academy class
    if ($isNew) {
        audit('etutor.joined', 'user', $user['id'], 'learner', $learnerId, ['educator' => $link['educator_user_id'], 'link' => $link['id']]);
        notify_in_app('user', $link['educator_user_id'], 'tutoring', t('etutor.n_joined_title'), t('etutor.n_joined_body', ['name' => billing_learner_name($learnerId)]), '/teach/etutor');
    }
    $canPay = billing_can_pay_for($user, $learnerId);
    if ($link['offer_id'] !== null) {
        $sub = etutor_subscribe($user, (string) $link['offer_id'], $learnerId, $months);
        if (!$sub['ok']) {
            return ['ok' => true, 'redirect' => $canPay ? '/parent/etutoring' : '/learn/etutoring', 'message' => $sub['error']];
        }
        return $canPay ? ['ok' => true, 'redirect' => '/checkout?type=etutoring&booking=' . rawurlencode($sub['id'])]
                       : ['ok' => true, 'redirect' => '/learn/etutoring', 'message' => t('etutor.ask_parent_class')];
    }
    if ($link['plan_code'] !== null) {
        return $canPay ? ['ok' => true, 'redirect' => '/checkout?' . http_build_query(['type' => 'plan', 'code' => $link['plan_code'], 'months' => 3, 'learner' => [$learnerId]])]
                       : ['ok' => true, 'redirect' => '/learn/etutoring', 'message' => t('etutor.ask_parent_plan')];
    }
    return ['ok' => true, 'redirect' => $rel === 'self' ? '/learn/etutoring' : '/parent/etutoring', 'message' => t('etutor.joined', ['name' => $link['educator_name']])];
}

/** Learners who joined an educator, with their plan and how many eTutoring lessons they attended. */
function etutor_students(string $educatorId): array
{
    $rows = db_all("SELECT s.*, p.display_name, p.band, l.label AS link_label,
                           (SELECT COUNT(*) FROM en_etutor_attendance a JOIN en_etutor_lessons x ON x.id = a.lesson_id
                             WHERE a.learner_id = s.learner_id AND x.educator_user_id = s.educator_user_id AND a.status IN ('present','late')) AS attended,
                           (SELECT COUNT(*) FROM sm_topic_progress t WHERE t.learner_id = s.learner_id AND t.mastered_at IS NOT NULL) AS mastered
                    FROM en_etutor_students s JOIN prf_learner_profiles p ON p.id = s.learner_id
                    LEFT JOIN en_etutor_links l ON l.id = s.link_id
                    WHERE s.educator_user_id = ? AND s.status = 'active' ORDER BY s.joined_at DESC", [$educatorId]);
    foreach ($rows as &$r) {
        $r['plan'] = learner_plan($r['learner_id'])['name'];
    }
    return $rows;
}

/** The educators a learner joined. */
function etutor_educators_for(string $learnerId): array
{
    return db_all("SELECT s.educator_user_id, s.joined_at, u.display_name AS educator_name FROM en_etutor_students s JOIN acc_users u ON u.id = s.educator_user_id
                   WHERE s.learner_id = ? AND s.status = 'active' ORDER BY s.joined_at", [$learnerId]);
}

/** The educator, or the learner's family, ends the link. Paid eTutoring places stay until their term ends. */
function etutor_student_remove(array $user, string $educatorId, string $learnerId): bool
{
    $isEducator = $user['id'] === $educatorId;
    if (!$isEducator && !in_array(authz_relation($user, $learnerId), ['self', 'guardian'], true)) {
        return false;
    }
    $n = db_exec("UPDATE en_etutor_students SET status = 'removed' WHERE educator_user_id = ? AND learner_id = ? AND status = 'active'", [$educatorId, $learnerId]);
    if ($n > 0) {
        class_default_sync($learnerId);   // back to the IQSkool Academy class when no one else teaches them
        audit('etutor.student_removed', 'user', $user['id'], 'learner', $learnerId, ['educator' => $educatorId, 'by' => $isEducator ? 'educator' : 'family']);
    }
    return $n > 0;
}

/* --- direct eTutoring classes -------------------------------------------------------------------------------------- */

function etutor_offer(string $id): ?array
{
    return db_one('SELECT o.*, u.display_name AS educator_name FROM en_etutor_offers o JOIN acc_users u ON u.id = o.educator_user_id WHERE o.id = ?', [$id]);
}

/** An educator's classes with their active and waiting subscribers. */
function etutor_offers(string $educatorId): array
{
    return db_all("SELECT o.*,
                          (SELECT COUNT(*) FROM en_etutor_subscriptions s WHERE s.offer_id = o.id AND s.status = 'active') AS active_students,
                          (SELECT COUNT(*) FROM en_etutor_subscriptions s WHERE s.offer_id = o.id AND s.status = 'pending_payment') AS waiting
                   FROM en_etutor_offers o WHERE o.educator_user_id = ? ORDER BY FIELD(o.status, 'open', 'draft', 'closed'), o.created_at DESC", [$educatorId]);
}

/**
 * Create or update a class. action: save (keeps the status), open, close.
 * @return array{ok:bool, errors?:array, id?:string}
 */
function etutor_offer_save(array $user, array $input): array
{
    $id = (string) ($input['id'] ?? '');
    $existing = $id !== '' ? etutor_offer($id) : null;
    if ($id !== '' && ($existing === null || $existing['educator_user_id'] !== $user['id'])) {
        return ['ok' => false, 'errors' => ['title' => t('etutor.err_offer')]];
    }
    [$clean, $errors] = validate($input, ['title' => 'required|min:3|max:120', 'subject' => 'required|min:2|max:60', 'description' => 'max:1000']);
    $band = (string) ($input['price_band'] ?? '');
    if (!isset(ETUTOR_BANDS[$band])) {
        $errors['price_band'] = t('etutor.err_level');
    }
    $kind = (string) ($input['class_kind'] ?? 'cohort');
    if (!in_array($kind, ETUTOR_KINDS, true)) {
        $errors['class_kind'] = t('etutor.err_kind');
    }
    $level = ETUTOR_BANDS[$band] ?? 'elementary';
    $lessons = (int) ($input['lessons_per_month'] ?? 0);
    if ($lessons < 1 || $lessons > ETUTOR_MAX_LESSONS_PER_MONTH) {
        $errors['lessons_per_month'] = t('etutor.err_lessons', ['max' => ETUTOR_MAX_LESSONS_PER_MONTH]);
    }
    $minutes = (int) ($input['lesson_minutes'] ?? 0);
    if (!in_array($minutes, TUTORING_MINUTES, true)) {
        $errors['lesson_minutes'] = t('etutor.err_minutes');
    }
    // IQSkool sets the price (en_etutor_prices); a cohort is capped by the educator's tier, a private class takes one.
    [$price] = isset(ETUTOR_BANDS[$band]) && in_array($kind, ETUTOR_KINDS, true) ? etutor_band_price($band, $kind) : [0, 0];
    $cap = etutor_class_cap($user['id'], $kind);
    $seats = $kind === 'cohort' ? (int) ($input['max_students'] ?? 0) : 1;
    if ($seats < 1 || $seats > $cap) {
        $errors['max_students'] = t('etutor.err_seats', ['max' => $cap]);
    }
    if (!isset($errors['price_band']) && $price <= 0) {
        $errors['price_band'] = t('etutor.err_no_price');
    }
    $room = trim((string) ($input['room_url'] ?? ''));
    if ($room !== '' && (!filter_var($room, FILTER_VALIDATE_URL) || !str_starts_with($room, 'https://') || mb_strlen($room) > 255)) {
        $errors['room_url'] = t('etutor.err_room');
    }
    $action = (string) ($input['action'] ?? 'save');
    if ($action === 'open' && !etutor_can_teach_live($user['id'])) {
        $errors['title'] = t('etutor.err_safeguarding');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $status = match ($action) {
        'open' => 'open',
        'close' => 'closed',
        default => $existing['status'] ?? 'draft',
    };
    $row = [$clean['title'], $clean['subject'], $level, $kind, $band, ($clean['description'] ?? '') ?: null, $lessons, $minutes, $price, $seats, $room ?: null, $status];
    if ($existing === null) {
        $id = uuid7();
        db_exec('INSERT INTO en_etutor_offers (title, subject, level_code, class_kind, price_band, description, lessons_per_month, lesson_minutes, monthly_price_minor, max_students, room_url, status, id, educator_user_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$row, $id, $user['id']]);
    } else {
        // Paid places keep the price and lessons they bought (copied onto each subscription).
        db_exec('UPDATE en_etutor_offers SET title = ?, subject = ?, level_code = ?, class_kind = ?, price_band = ?, description = ?, lessons_per_month = ?, lesson_minutes = ?, monthly_price_minor = ?, max_students = ?, room_url = ?, status = ?
                 WHERE id = ? AND educator_user_id = ?', [...$row, $id, $user['id']]);
    }
    audit('etutor.offer_saved', 'user', $user['id'], 'etutor_offer', $id, ['status' => $status]);
    return ['ok' => true, 'id' => $id];
}

/** Has the educator completed the courses a live class needs (Safeguarding Essentials, SG-12)? */
function etutor_can_teach_live(string $userId): bool
{
    $done = array_column(db_all("SELECT c.slug FROM en_cpd_enrollments e JOIN en_cpd_courses c ON c.id = e.course_id WHERE e.educator_id = ? AND e.status = 'completed'", [$userId]), 'slug');
    return array_diff(ETUTOR_REQUIRED_COURSES, $done) === [];
}

/** Places taken in a class: active subscribers, plus places waiting for payment in the last day. */
function etutor_places_taken(string $offerId): int
{
    return (int) db_one("SELECT COUNT(*) AS n FROM en_etutor_subscriptions WHERE offer_id = ?
                         AND (status = 'active' OR (status = 'pending_payment' AND created_at > DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 1 DAY)))", [$offerId])['n'];
}

/**
 * Ask for a place in a class for a learner (waiting for payment). The payer is the user if they may pay for the
 * learner, else the learner's primary guardian (a student aged 13–17 asks; their parent pays).
 * @return array{ok:bool, error?:string, id?:string}
 */
function etutor_subscribe(array $user, string $offerId, string $learnerId, int $months): array
{
    $offer = etutor_offer($offerId);
    if ($offer === null || $offer['status'] !== 'open') {
        return ['ok' => false, 'error' => t('etutor.class_closed')];
    }
    if (!in_array($months, (array) config('payments.etutor_months'), true)) {
        return ['ok' => false, 'error' => t('billing.bad_term')];
    }
    $rel = authz_relation($user, $learnerId);
    if (!in_array($rel, ['self', 'guardian'], true)) {
        return ['ok' => false, 'error' => t('billing.not_your_child')];
    }
    $joined = db_one("SELECT 1 AS x FROM en_etutor_students WHERE educator_user_id = ? AND learner_id = ? AND status = 'active'", [$offer['educator_user_id'], $learnerId]) !== null;
    if (!$joined && $offer['price_band'] === null) {   // classes outside the IQSkool catalogue: through the educator's link only
        return ['ok' => false, 'error' => t('etutor.join_first')];
    }
    if (db_one("SELECT 1 AS x FROM en_etutor_subscriptions WHERE offer_id = ? AND learner_id = ? AND status = 'active'", [$offerId, $learnerId]) !== null) {
        return ['ok' => false, 'error' => t('etutor.already_in_class')];
    }
    $payer = billing_can_pay_for($user, $learnerId) ? $user['id']
        : (db_one('SELECT guardian_user_id FROM prf_guardian_links WHERE learner_id = ? ORDER BY is_primary DESC, created_at LIMIT 1', [$learnerId])['guardian_user_id'] ?? null);
    if ($payer === null) {
        return ['ok' => false, 'error' => t('billing.ask_parent')];
    }
    $pending = db_one("SELECT id FROM en_etutor_subscriptions WHERE offer_id = ? AND learner_id = ? AND status = 'pending_payment'", [$offerId, $learnerId]);
    if ($pending === null && etutor_places_taken($offerId) >= (int) $offer['max_students']) {
        return ['ok' => false, 'error' => t('etutor.class_full')];
    }
    if (!$joined) {   // IQSkool places the learner in this class: they are an assigned student of the educator
        db_exec("INSERT INTO en_etutor_students (educator_user_id, learner_id, link_id, joined_by_user_id) VALUES (?, ?, NULL, ?) ON DUPLICATE KEY UPDATE status = 'active'",
            [$offer['educator_user_id'], $learnerId, $user['id']]);
    }
    // Priced classes: the IQSkool price now (+ the special-needs charge) and the educator's share by tier and origin,
    // fixed for this place. Older classes keep their own price and the flat platform fee.
    $special = 0;
    $monthly = (int) $offer['monthly_price_minor'];
    $terms = [null, null, null, null, 0];
    $fee = (int) config('payments.etutor_fee_bps');
    if ($offer['price_band'] !== null) {
        [$monthly, $special] = etutor_band_price($offer['price_band'], $offer['class_kind']);
        $terms = etutor_share_terms($offer['educator_user_id'], $learnerId, $payer);
        $fee = 10000 - (int) $terms[2];
    }
    $total = $monthly * $months;
    $org = db_one('SELECT org_id FROM prf_learner_profiles WHERE id = ?', [$learnerId])['org_id'] ?? null;
    if ($pending !== null) {   // asking again updates the term, price and terms of the waiting place
        db_exec('UPDATE en_etutor_subscriptions SET months = ?, lessons_per_month = ?, monthly_price_minor = ?, total_minor = ?, payer_user_id = ?, platform_fee_bps = ?,
                 origin = ?, tutor_tier = ?, teacher_share_bps = ?, referrer_user_id = ?, referrer_bps = ?, special_minor = ? WHERE id = ?',
            [$months, $offer['lessons_per_month'], $monthly, $total, $payer, $fee, ...$terms, $special, $pending['id']]);
        return ['ok' => true, 'id' => $pending['id']];
    }
    $id = uuid7();
    db_exec('INSERT INTO en_etutor_subscriptions (id, offer_id, educator_user_id, learner_id, payer_user_id, org_id, months, lessons_per_month, monthly_price_minor, total_minor, platform_fee_bps,
             origin, tutor_tier, teacher_share_bps, referrer_user_id, referrer_bps, special_minor)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $offerId, $offer['educator_user_id'], $learnerId, $payer, $org, $months, $offer['lessons_per_month'], $monthly, $total, $fee, ...$terms, $special]);
    audit('etutor.place_requested', 'user', $user['id'], 'etutor_subscription', $id, ['offer' => $offerId, 'months' => $months], $org);
    if ($payer !== $user['id']) {
        notify_in_app('user', $payer, 'tutoring', t('etutor.n_pay_title'), t('etutor.n_pay_body', ['name' => billing_learner_name($learnerId), 'class' => $offer['title']]), '/parent/etutoring');
    }
    return ['ok' => true, 'id' => $id];
}

/** The invoice line for a waiting place (checkout type "etutoring"), or null if the user can't pay for it. */
function etutor_quote_line(array $user, string $subscriptionId): ?array
{
    $s = db_one("SELECT s.*, o.title, u.display_name AS educator_name FROM en_etutor_subscriptions s JOIN en_etutor_offers o ON o.id = s.offer_id
                 JOIN acc_users u ON u.id = s.educator_user_id WHERE s.id = ? AND s.status = 'pending_payment' AND s.payer_user_id = ?", [$subscriptionId, $user['id']]);
    if ($s === null || !billing_can_pay_for($user, $s['learner_id'])) {
        return null;
    }
    return ['description' => t('etutor.line', ['class' => $s['title'], 'educator' => $s['educator_name'], 'months' => $s['months']]) . ' — ' . billing_learner_name($s['learner_id']),
            'price_id' => null, 'quantity' => 1, 'unit' => (int) $s['total_minor'], 'item_type' => 'etutoring', 'item_ref' => $s['id'],
            'learner_id' => $s['learner_id'], 'term_months' => (int) $s['months']];
}

/**
 * Payment confirmed: start the place. The whole payment is held in escrow and released month by month for the lessons
 * delivered (etutor_run_payouts()); lessons not delivered go back to the family. Returns [platform, educator, held].
 */
function etutor_activate_subscription(string $id, array $invoice): array
{
    $s = db_one('SELECT * FROM en_etutor_subscriptions WHERE id = ?', [$id]);
    if ($s === null || $s['status'] !== 'pending_payment') {
        return [0, 0];
    }
    $fee = intdiv((int) $s['total_minor'] * (int) $s['platform_fee_bps'], 10000);
    $start = etutor_today();
    db_exec("UPDATE en_etutor_subscriptions SET status = 'active', invoice_id = ?, starts_on = ?, ends_on = ? WHERE id = ?",
        [$invoice['id'], $start, etutor_add_months($start, (int) $s['months']), $id]);
    emit_event('etutoring.activated', 'etutor_subscription', $id, ['months' => (int) $s['months']], $s['org_id']);
    escrow_hold_create('etutoring', $id, $invoice, $s['educator_user_id'], $s['payer_user_id'], $s['learner_id'], $s['org_id'], (int) $s['total_minor'],
        (int) $s['platform_fee_bps'], 'lesson', max(1, (int) $s['lessons_per_month']) * max(1, (int) $s['months']), etutor_add_months($start, (int) $s['months']));
    $offer = etutor_offer($s['offer_id']);
    notify_in_app('user', $s['educator_user_id'], 'tutoring', t('etutor.n_paid_title'), t('etutor.n_paid_body', ['name' => billing_learner_name($s['learner_id']), 'class' => $offer['title'] ?? '']), '/teach/etutor/classroom');
    return [0, 0, (int) $s['total_minor']];   // held in escrow; released month by month for the lessons delivered
}

/** A family cancels a place that is still waiting for payment. */
function etutor_subscription_cancel(array $user, string $id): bool
{
    $n = db_exec("UPDATE en_etutor_subscriptions SET status = 'cancelled' WHERE id = ? AND payer_user_id = ? AND status = 'pending_payment'", [$id, $user['id']]);
    if ($n > 0) {
        audit('etutor.place_cancelled', 'user', $user['id'], 'etutor_subscription', $id);
    }
    return $n > 0;
}

const ETUTOR_SUB_SELECT = 'SELECT s.*, o.title, o.subject, o.lesson_minutes, u.display_name AS educator_name, p.display_name AS learner_name
    FROM en_etutor_subscriptions s JOIN en_etutor_offers o ON o.id = s.offer_id JOIN acc_users u ON u.id = s.educator_user_id
    JOIN prf_learner_profiles p ON p.id = s.learner_id';
const ETUTOR_SUB_ORDER = " AND s.status <> 'cancelled' ORDER BY FIELD(s.status, 'pending_payment', 'active', 'ended'), s.created_at DESC";

/** Places a user pays for, or that belong to their children (parent view). */
function etutor_subscriptions_for_payer(string $userId): array
{
    return db_all(ETUTOR_SUB_SELECT . ' WHERE (s.payer_user_id = ? OR s.learner_id IN (SELECT learner_id FROM prf_guardian_links WHERE guardian_user_id = ?))' . ETUTOR_SUB_ORDER, [$userId, $userId]);
}

/** One learner's places. */
function etutor_subscriptions_for_learner(string $learnerId): array
{
    return db_all(ETUTOR_SUB_SELECT . ' WHERE s.learner_id = ?' . ETUTOR_SUB_ORDER, [$learnerId]);
}

/* --- months and the live classroom --------------------------------------------------------------------------------- */

function etutor_tz(): DateTimeZone
{
    return new DateTimeZone((string) config('app.timezone', 'Africa/Lagos'));
}

function etutor_today(): string
{
    return (new DateTimeImmutable('now', etutor_tz()))->format('Y-m-d');
}

function etutor_add_months(string $date, int $months): string
{
    return (new DateTimeImmutable($date, etutor_tz()))->modify("+$months months")->format('Y-m-d');
}

/** This local month ("YYYY-MM"), or the one asked for when valid. */
function etutor_period(?string $p = null): string
{
    return $p !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p) ? $p : (new DateTimeImmutable('now', etutor_tz()))->format('Y-m');
}

function etutor_period_shift(string $period, int $months): string
{
    return (new DateTimeImmutable($period . '-01', etutor_tz()))->modify("$months months")->format('Y-m');
}

/** A local month as a UTC range [start, end). */
function etutor_period_range(string $period): array
{
    $start = new DateTimeImmutable($period . '-01 00:00:00', etutor_tz());
    $utc = new DateTimeZone('UTC');
    return [$start->setTimezone($utc)->format('Y-m-d H:i:s'), $start->modify('+1 month')->setTimezone($utc)->format('Y-m-d H:i:s')];
}

/** Lessons of a class that count against a month: every lesson that is not cancelled. */
function etutor_lessons_counted(string $offerId, string $period): int
{
    [$a, $b] = etutor_period_range($period);
    return (int) db_one("SELECT COUNT(*) AS n FROM en_etutor_lessons WHERE offer_id = ? AND status <> 'cancelled' AND starts_at >= ? AND starts_at < ?", [$offerId, $a, $b])['n'];
}

function etutor_lessons_delivered(string $offerId, string $period): int
{
    [$a, $b] = etutor_period_range($period);
    return (int) db_one("SELECT COUNT(*) AS n FROM en_etutor_lessons WHERE offer_id = ? AND status = 'completed' AND starts_at >= ? AND starts_at < ?", [$offerId, $a, $b])['n'];
}

/**
 * Schedule a lesson. A class never has more lessons in a month than it promises (cancelled lessons free the slot).
 * @return array{ok:bool, errors?:array, id?:string}
 */
function etutor_lesson_schedule(array $user, array $input): array
{
    $offer = etutor_offer((string) ($input['offer_id'] ?? ''));
    if ($offer === null || $offer['educator_user_id'] !== $user['id'] || $offer['status'] === 'closed') {
        return ['ok' => false, 'errors' => ['offer_id' => t('etutor.err_offer')]];
    }
    $errors = [];
    $at = tutoring_local_to_utc((string) ($input['date'] ?? ''), (string) ($input['time'] ?? ''));
    if ($at === null) {
        $errors['date'] = t('etutor.err_when');
    } elseif (strtotime($at . ' UTC') < time()) {
        $errors['date'] = t('etutor.err_past');
    }
    $topic = trim((string) ($input['topic'] ?? ''));
    if (mb_strlen($topic) < 2 || mb_strlen($topic) > 160) {
        $errors['topic'] = t('etutor.err_topic');
    }
    $minutes = (int) ($input['minutes'] ?? $offer['lesson_minutes']);
    if (!in_array($minutes, TUTORING_MINUTES, true)) {
        $errors['minutes'] = t('etutor.err_minutes');
    }
    $room = trim((string) ($input['room_url'] ?? '')) ?: (string) $offer['room_url'];
    if ($room !== '' && (!filter_var($room, FILTER_VALIDATE_URL) || !str_starts_with($room, 'https://'))) {
        $errors['room_url'] = t('etutor.err_room');
    } elseif ($room === '') {
        $errors['room_url'] = t('etutor.err_room_needed');
    }
    if ($errors === []) {
        $period = (new DateTimeImmutable($at, new DateTimeZone('UTC')))->setTimezone(etutor_tz())->format('Y-m');
        if (etutor_lessons_counted($offer['id'], $period) >= (int) $offer['lessons_per_month']) {
            $errors['date'] = t('etutor.err_month_full', ['n' => $offer['lessons_per_month']]);
        }
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    db_exec('INSERT INTO en_etutor_lessons (id, offer_id, educator_user_id, starts_at, minutes, topic, room_url) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$id, $offer['id'], $user['id'], $at, $minutes, $topic, $room]);
    foreach (etutor_class_learners($offer['id']) as $l) {
        notify_in_app('user', $l['payer_user_id'], 'tutoring', t('etutor.n_lesson_title', ['class' => $offer['title']]),
            t('etutor.n_lesson_body', ['topic' => $topic, 'when' => tutoring_local($at)]), '/parent/etutoring', 'etl:' . $id . ':' . $l['learner_id']);
    }
    audit('etutor.lesson_scheduled', 'user', $user['id'], 'etutor_lesson', $id, ['offer' => $offer['id']]);
    return ['ok' => true, 'id' => $id];
}

/** Learners with an active place in a class. */
function etutor_class_learners(string $offerId): array
{
    return db_all("SELECT s.learner_id, s.payer_user_id, p.display_name FROM en_etutor_subscriptions s JOIN prf_learner_profiles p ON p.id = s.learner_id
                   WHERE s.offer_id = ? AND s.status = 'active' ORDER BY p.display_name", [$offerId]);
}

function etutor_lesson(string $id): ?array
{
    return db_one('SELECT l.*, o.title AS class_title, o.subject, o.lessons_per_month FROM en_etutor_lessons l JOIN en_etutor_offers o ON o.id = l.offer_id WHERE l.id = ?', [$id]);
}

/** A lesson with its class roster and attendance, for the educator who teaches it. */
function etutor_lesson_for_educator(string $educatorId, string $id): ?array
{
    $l = etutor_lesson($id);
    if ($l === null || $l['educator_user_id'] !== $educatorId) {
        return null;
    }
    $marks = array_column(db_all('SELECT learner_id, status, joined_at FROM en_etutor_attendance WHERE lesson_id = ?', [$id]), null, 'learner_id');
    $l['roster'] = array_map(fn ($r) => $r + ['attendance' => $marks[$r['learner_id']]['status'] ?? null, 'joined_at' => $marks[$r['learner_id']]['joined_at'] ?? null],
        etutor_class_learners($l['offer_id']));
    return $l;
}

/**
 * Move a lesson along: start (scheduled → live), complete (live or started → completed, with notes, homework and
 * attendance), cancel (scheduled → cancelled, with a reason). Attendance can be saved on a live or completed lesson.
 * @return array{ok:bool, error?:string}
 */
function etutor_lesson_update(array $user, string $id, string $action, array $input = []): array
{
    $l = etutor_lesson_for_educator($user['id'], $id);
    if ($l === null) {
        return ['ok' => false, 'error' => t('etutor.err_lesson')];
    }
    $allowed = match ($action) {
        'start' => $l['status'] === 'scheduled' && strtotime($l['starts_at'] . ' UTC') - time() <= 3600,
        'attendance' => in_array($l['status'], ['live', 'completed'], true),
        'complete' => $l['status'] === 'live',
        'cancel' => $l['status'] === 'scheduled',
        default => false,
    };
    if (!$allowed) {
        return ['ok' => false, 'error' => t('etutor.err_lesson_state')];
    }
    if ($action === 'cancel') {
        $reason = trim((string) ($input['reason'] ?? ''));
        if (mb_strlen($reason) < 3) {
            return ['ok' => false, 'error' => t('etutor.err_reason')];
        }
        db_exec("UPDATE en_etutor_lessons SET status = 'cancelled', cancel_reason = ? WHERE id = ?", [mb_substr($reason, 0, 255), $id]);
        foreach ($l['roster'] as $r) {
            notify_in_app('user', $r['payer_user_id'], 'tutoring', t('etutor.n_cancel_title', ['class' => $l['class_title']]), t('etutor.n_cancel_body', ['topic' => $l['topic'], 'reason' => $reason]), '/parent/etutoring');
        }
        audit('etutor.lesson_cancelled', 'user', $user['id'], 'etutor_lesson', $id);
        return ['ok' => true];
    }
    db_tx(function () use ($l, $id, $action, $input): void {
        if ($action === 'start') {
            db_exec("UPDATE en_etutor_lessons SET status = 'live', started_at = UTC_TIMESTAMP(3) WHERE id = ?", [$id]);
        }
        $marks = (array) ($input['attendance'] ?? []);
        foreach ($l['roster'] as $r) {
            $mark = (string) ($marks[$r['learner_id']] ?? '');
            $status = in_array($mark, ETUTOR_ATTENDANCE, true) ? $mark : ($action === 'complete' ? ($r['attendance'] ?? ($r['joined_at'] ? 'present' : 'absent')) : $r['attendance']);
            db_exec('INSERT INTO en_etutor_attendance (lesson_id, learner_id, status) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)', [$id, $r['learner_id'], $status]);
        }
        if ($action === 'complete') {
            db_exec("UPDATE en_etutor_lessons SET status = 'completed', ended_at = UTC_TIMESTAMP(3), notes = ?, homework = ? WHERE id = ?",
                [mb_substr(trim((string) ($input['notes'] ?? '')), 0, 4000) ?: null, mb_substr(trim((string) ($input['homework'] ?? '')), 0, 2000) ?: null, $id]);
        }
    });
    if ($action === 'complete') {
        foreach (db_all('SELECT a.learner_id, a.status FROM en_etutor_attendance a WHERE a.lesson_id = ?', [$id]) as $a) {
            $profile = db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [$a['learner_id']]);
            if ($profile !== null && in_array($a['status'], ['present', 'late'], true)) {
                learning_event($profile, 'ednet', 'completed', 'etutor_lesson', $id, true, null, (int) $l['minutes'] * 60000, ['subject' => $l['subject'], 'title' => $l['topic']]);
            }
        }
        foreach ($l['roster'] as $r) {
            notify_in_app('user', $r['payer_user_id'], 'tutoring', t('etutor.n_done_title', ['class' => $l['class_title']]),
                t('etutor.n_done_body', ['topic' => $l['topic'], 'homework' => trim((string) ($input['homework'] ?? '')) ?: t('etutor.no_homework')]), '/parent/etutoring', 'etd:' . $id . ':' . $r['learner_id']);
        }
    }
    audit('etutor.lesson_' . $action, 'user', $user['id'], 'etutor_lesson', $id);
    return ['ok' => true];
}

/** Can this learner open the lesson room now? (an active place in the class and the lesson is live) */
function etutor_can_join(string $learnerId, array $lesson): bool
{
    return $lesson['status'] === 'live' && strtotime($lesson['starts_at'] . ' UTC') - time() <= ETUTOR_JOIN_EARLY_MINUTES * 60
        && db_one("SELECT 1 AS x FROM en_etutor_subscriptions WHERE offer_id = ? AND learner_id = ? AND status = 'active'", [$lesson['offer_id'], $learnerId]) !== null;
}

/** A learner opens the room: record the join time and return the room address, or null. */
function etutor_join_lesson(array $user, string $learnerId, string $lessonId): ?string
{
    $l = etutor_lesson($lessonId);
    $rel = authz_relation($user, $learnerId);
    if ($l === null || !in_array($rel, ['self', 'guardian'], true) || !etutor_can_join($learnerId, $l)) {
        return null;
    }
    $p = authz_profile($learnerId);
    if ($rel === 'self' && $p !== null && learner_age($p) < 13) {
        return null;   // same rule as tutoring sessions: under-13s open the room with a parent (SG-05)
    }
    db_exec('INSERT INTO en_etutor_attendance (lesson_id, learner_id, joined_at) VALUES (?, ?, UTC_TIMESTAMP(3)) ON DUPLICATE KEY UPDATE joined_at = COALESCE(joined_at, VALUES(joined_at))', [$lessonId, $learnerId]);
    return (string) $l['room_url'];
}

/** An educator's lessons in a month, oldest first. */
function etutor_month_lessons(string $educatorId, string $period): array
{
    [$a, $b] = etutor_period_range($period);
    return db_all("SELECT l.*, o.title AS class_title,
                          (SELECT COUNT(*) FROM en_etutor_attendance x WHERE x.lesson_id = l.id AND x.status IN ('present','late')) AS present
                   FROM en_etutor_lessons l JOIN en_etutor_offers o ON o.id = l.offer_id
                   WHERE l.educator_user_id = ? AND l.starts_at >= ? AND l.starts_at < ? ORDER BY l.starts_at", [$educatorId, $a, $b]);
}

/** Per class for a month: lessons promised, scheduled (not cancelled), delivered, still to schedule, and paid places. */
function etutor_month_summary(string $educatorId, string $period): array
{
    $out = [];
    foreach (etutor_offers($educatorId) as $o) {
        if ($o['status'] === 'draft' && (int) $o['active_students'] === 0) {
            continue;
        }
        $counted = etutor_lessons_counted($o['id'], $period);
        $out[] = $o + ['counted' => $counted, 'delivered' => etutor_lessons_delivered($o['id'], $period), 'to_schedule' => max(0, (int) $o['lessons_per_month'] - $counted)];
    }
    return $out;
}

/** A learner's lessons (upcoming and this month's past ones) across their classes. */
function etutor_lessons_for_learner(string $learnerId, string $period): array
{
    [$a, $b] = etutor_period_range($period);
    return db_all("SELECT l.*, o.title AS class_title, u.display_name AS educator_name, x.status AS attendance
                   FROM en_etutor_lessons l JOIN en_etutor_offers o ON o.id = l.offer_id JOIN acc_users u ON u.id = l.educator_user_id
                   JOIN en_etutor_subscriptions s ON s.offer_id = l.offer_id AND s.learner_id = ? AND s.status IN ('active','ended')
                   LEFT JOIN en_etutor_attendance x ON x.lesson_id = l.id AND x.learner_id = s.learner_id
                   WHERE (l.starts_at >= ? AND l.starts_at < ?) OR (l.starts_at >= UTC_TIMESTAMP(3) AND l.status IN ('scheduled','live'))
                   GROUP BY l.id ORDER BY l.starts_at", [$learnerId, $a, $b]);
}

/* --- money: referral shares and monthly payouts -------------------------------------------------------------------- */

/**
 * The registering educator's share of a paid plan line (their tier's register plan rate, on the learner's first paid
 * months only; docs/etutor-payouts.md §5). Books a pending payout and returns the share (0 when there is none).
 */
function etutor_referral_share(array $invoice, array $line): int
{
    return etutor_plan_register_share($invoice, $line);   // tier register rate, first paid months only (etutor_pay_functions.php)
}

/**
 * Monthly payouts for direct eTutoring (run on the 1st for the month before; safe to re-run). For every place whose
 * term covers the month, the educator earns their monthly share × lessons delivered ÷ lessons promised (at most the
 * full share; the share is the place's teacher_share_bps by tier and origin, docs/etutor-payouts.md). A registering
 * educator earns their add-on share for the first months, and every fifth month may add a bonus (etutor_bonus_run()). Lessons not delivered are owed back to the family (billing.refund_due, for finance). Places past their
 * end date are marked ended.
 * @return array{places:int, paid_minor:int, owed_back_minor:int, registered_minor:int, bonuses:int, bonus_minor:int}
 */
function etutor_run_payouts(string $period): array
{
    $period = etutor_period($period);
    $monthStart = $period . '-01';
    $monthEnd = etutor_period_shift($period, 1) . '-01';
    $places = 0;
    $paid = 0;
    $owed = 0;
    $registered = 0;
    $delivered = [];
    foreach (db_all("SELECT * FROM en_etutor_subscriptions WHERE status IN ('active','ended') AND starts_on < ? AND ends_on > ?", [$monthEnd, $monthStart]) as $s) {
        $delivered[$s['offer_id']] ??= etutor_lessons_delivered($s['offer_id'], $period);
        $share = intdiv((int) $s['total_minor'] - intdiv((int) $s['total_minor'] * (int) $s['platform_fee_bps'], 10000), max(1, (int) $s['months']));
        $promised = max(1, (int) $s['lessons_per_month']);
        $earned = intdiv($share * min($promised, $delivered[$s['offer_id']]), $promised);
        $hold = escrow_hold_for('etutoring', $s['id']);
        if ($hold !== null) {
            // Escrow: release this month's delivered lessons now (the month is over) and give the rest back to the family.
            if (db_one("SELECT 1 AS x FROM bil_escrow_entries WHERE hold_id = ? AND ref_type = 'period' AND ref_id = ?", [$hold['id'], $period]) !== null) {
                continue;   // already run for this place and month
            }
            $done = min($promised, $delivered[$s['offer_id']]);
            $entry = $done > 0 ? escrow_release('etutoring', $s['id'], 'period', $period, $done, 0) : null;
            if ($entry !== null) {
                db_tx(fn () => escrow_settle(db_one('SELECT * FROM bil_escrow_entries WHERE id = ?', [$entry]), ['etutoring', $s['id'], $period]));
                $row = db_one('SELECT tutor_minor, gross_minor FROM bil_escrow_entries WHERE id = ?', [$entry]);
                $earned = (int) $row['tutor_minor'];
                // The educator whose link registered the family (if another) earns their add-on share in the first months.
                $registered += db_tx(fn () => etutor_addon_register_share($s, $period, (int) $row['gross_minor']));
            } else {
                $earned = 0;
            }
            $short = $promised - $done;
            if ($short > 0) {
                $refundEntry = escrow_refund($hold['id'], 'period', $period, $short, t('escrow.reason_lessons', ['n' => $short, 'period' => $period]));
                $owed += $refundEntry !== null ? (int) db_one('SELECT gross_minor FROM bil_escrow_entries WHERE id = ?', [$refundEntry])['gross_minor'] : 0;
            }
            $places++;
            $paid += $earned;
            continue;
        }
        // Places paid before escrow (no hold): the share was booked as owed to the educator when it was paid.
        $n = db_exec("INSERT IGNORE INTO en_payouts (id, tutor_user_id, source_type, source_id, period, amount_minor, status) VALUES (?, ?, 'etutoring', ?, ?, ?, 'pending')",
            [uuid7(), $s['educator_user_id'], $s['id'], $period, $earned]);
        if ($n === 0) {
            continue;   // already run for this place and month
        }
        $places++;
        $paid += $earned;
        if ($share > $earned) {
            $owed += $share - $earned;
            audit('billing.refund_due', 'system', null, 'etutor_subscription', $s['id'],
                ['amount' => $share - $earned, 'period' => $period, 'delivered' => $delivered[$s['offer_id']], 'promised' => $promised], $s['org_id']);
        }
    }
    db_exec("UPDATE en_etutor_subscriptions SET status = 'ended' WHERE status = 'active' AND ends_on <= ?", [etutor_today()]);
    [$bonuses, $bonusMinor] = etutor_bonus_run($period);   // every fifth month, for well-rated educators
    return ['places' => $places, 'paid_minor' => $paid, 'owed_back_minor' => $owed, 'registered_minor' => $registered, 'bonuses' => $bonuses, 'bonus_minor' => $bonusMinor];
}

/** An educator's eTutor earnings: totals by source and status, and the latest payouts. */
function etutor_earnings(string $educatorId): array
{
    $rows = db_all("SELECT source_type, status, SUM(amount_minor) AS total FROM en_payouts WHERE tutor_user_id = ? AND source_type IN ('etutoring','referral','bonus') GROUP BY source_type, status", [$educatorId]);
    $out = ['etutoring' => 0, 'referral' => 0, 'bonus' => 0, 'pending' => 0, 'paid' => 0];
    foreach ($rows as $r) {
        $out[$r['source_type']] += (int) $r['total'];
        $out[$r['status'] === 'paid' ? 'paid' : 'pending'] += (int) $r['total'];
    }
    return $out;
}

/* --- PL-086: numbers for the eTutoring header band ------------------------------------------------------------------- */

/**
 * Figures for partials/etutor-head.php. For learners and families ($learnerIds): educators joined, active classes,
 * lessons this month (not cancelled) and upcoming lessons. For educators ($educatorId): students, open classes, lessons
 * this month and lessons delivered this month.
 */
function etutor_head_stats(?string $educatorId, array $learnerIds = []): array
{
    $period = etutor_period();
    if ($educatorId !== null) {
        $lessons = etutor_month_lessons($educatorId, $period);
        return ['students' => count(etutor_students($educatorId)),
                'classes' => count(array_filter(etutor_offers($educatorId), fn ($o) => $o['status'] === 'open')),
                'lessons' => count(array_filter($lessons, fn ($l) => $l['status'] !== 'cancelled')),
                'delivered' => count(array_filter($lessons, fn ($l) => $l['status'] === 'completed'))];
    }
    $eds = [];
    $classes = 0;
    $month = 0;
    $upcoming = 0;
    $now = gmdate('Y-m-d H:i:s');
    [$a, $b] = etutor_period_range($period);
    foreach ($learnerIds as $id) {
        foreach (etutor_educators_for($id) as $ed) {
            $eds[$ed['educator_user_id']] = true;
        }
        $classes += count(array_filter(etutor_subscriptions_for_learner($id), fn ($s) => $s['status'] === 'active'));
        foreach (etutor_lessons_for_learner($id, $period) as $l) {
            if ($l['status'] === 'cancelled') {
                continue;
            }
            $month += (int) ($l['starts_at'] >= $a && $l['starts_at'] < $b);
            $upcoming += (int) ($l['starts_at'] >= $now && in_array($l['status'], ['scheduled', 'live'], true));
        }
    }
    return ['educators' => count($eds), 'classes' => $classes, 'lessons' => $month, 'upcoming' => $upcoming];
}
