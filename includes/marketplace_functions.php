<?php
/**
 * IQSkool — tutor marketplace (step 4.x, brought forward): only the best-appraised tutors who have completed the
 * required EdNet courses can (a) publish their own StudyMate subjects and earn royalties, and (b) be matched with
 * learners for live tutoring for any exam, booked for 3 or 6 months.
 *
 * Eligibility: a signed-off appraisal by someone else (not a self-appraisal) + completed required courses. Educators
 * are ranked by their appraiser's average rating; the top 3% are Platinum, top 10% Gold, top 20% Silver; others are
 * not eligible yet. Tier sets the royalty share, the tutoring platform fee and how many learners a tutor may take.
 * Safeguarding: tutors must hold the safeguarding course; bookings are made by a guardian; sessions stay on platform.
 * Spec: docs/ARCHITECTURE.md §8.6 (Ed-Connect marketplace) · docs/billing.md §9c · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

const MARKET_REQUIRED_COURSES = ['safeguarding-essentials', 'assessment-and-marking', 'lesson-planning-that-works'];
const MARKET_TIERS = ['platinum' => 0.03, 'gold' => 0.10, 'silver' => 0.20];
const MARKET_MAX_STUDENTS = ['platinum' => 30, 'gold' => 20, 'silver' => 10];

/** Latest signed-off, non-self appraisal score (appraiser's average of all indicators) per educator. */
function market_scores(): array
{
    $rows = db_all("SELECT a.educator_id, a.ratings, a.signed_off_at FROM en_appraisals a JOIN en_appraisal_cycles c ON c.id = a.cycle_id
                    WHERE a.status = 'signed_off' AND c.kind = 'school' AND a.appraiser_id <> a.educator_id ORDER BY a.signed_off_at DESC");
    $scores = [];
    foreach ($rows as $r) {
        if (isset($scores[$r['educator_id']])) {
            continue;   // keep the latest
        }
        $m = (json_decode((string) $r['ratings'], true) ?: [])['manager'] ?? [];
        if ($m !== []) {
            $scores[$r['educator_id']] = round(array_sum($m) / count($m), 2);
        }
    }
    arsort($scores);
    return $scores;
}

/**
 * Where a user stands: score, rank, percentile, tier, completed/required courses and whether they can use the marketplace.
 * @return array{eligible:bool, tier:?string, score:?float, rank:?int, total:int, percentile:?float, courses_done:list<string>, courses_missing:list<string>, reasons:list<string>}
 */
function market_eligibility(string $userId): array
{
    $scores = market_scores();
    $total = count($scores);
    $score = $scores[$userId] ?? null;
    $rank = null;
    if ($score !== null) {
        $rank = 1 + count(array_filter($scores, fn ($s) => $s > $score));   // ties share the best rank
    }
    $tier = null;
    if ($rank !== null) {
        foreach (MARKET_TIERS as $name => $share) {
            if ($rank <= max(1, (int) ceil($total * $share))) {
                $tier = $name;
                break;
            }
        }
    }
    $done = array_column(db_all("SELECT c.slug FROM en_cpd_enrollments e JOIN en_cpd_courses c ON c.id = e.course_id WHERE e.educator_id = ? AND e.status = 'completed'", [$userId]), 'slug');
    $missing = array_values(array_diff(MARKET_REQUIRED_COURSES, $done));
    $reasons = [];
    if ($score === null) {
        $reasons[] = 'no_appraisal';
    } elseif ($tier === null) {
        $reasons[] = 'not_top';
    }
    if ($missing !== []) {
        $reasons[] = 'courses';
    }
    return ['eligible' => $reasons === [], 'tier' => $tier, 'score' => $score, 'rank' => $rank, 'total' => $total,
            'percentile' => $rank !== null && $total > 0 ? round(100 * $rank / $total, 1) : null,
            'courses_done' => array_values(array_intersect(MARKET_REQUIRED_COURSES, $done)), 'courses_missing' => $missing, 'reasons' => $reasons];
}

/** Recalculate and store tiers for every listed tutor (also run nightly). Ineligible tutors are paused. */
function market_refresh_tutor(string $userId): array
{
    $e = market_eligibility($userId);
    db_exec("INSERT INTO en_tutors (user_id, tier, score, percentile, eligibility_checked_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP(3))
             ON DUPLICATE KEY UPDATE tier = VALUES(tier), score = VALUES(score), percentile = VALUES(percentile), eligibility_checked_at = VALUES(eligibility_checked_at),
             status = IF(VALUES(tier) IS NULL AND status = 'active', 'paused', status)",
        [$userId, $e['eligible'] ? $e['tier'] : null, $e['score'], $e['percentile']]);
    return $e;
}

function market_tutor(string $userId): ?array
{
    $t = db_one('SELECT t.*, u.display_name FROM en_tutors t JOIN acc_users u ON u.id = t.user_id WHERE t.user_id = ?', [$userId]);
    if ($t !== null) {
        $t['exams'] = json_decode((string) $t['exams'], true) ?: [];
        $t['subjects'] = json_decode((string) $t['subjects'], true) ?: [];
    }
    return $t;
}

/** Save the tutoring listing (only eligible tutors can switch it on). */
function market_listing_save(array $user, array $input): array
{
    $e = market_refresh_tutor($user['id']);
    $exams = array_values(array_intersect((array) ($input['exams'] ?? []), array_column(examprep_exams(), 'code')));
    $subjects = array_values(array_filter(array_map(fn ($s) => mb_substr(trim((string) $s), 0, 40), explode(',', (string) ($input['subjects'] ?? '')))));
    $rate = (int) round(((float) ($input['rate'] ?? 0)) * 100);
    [$clean, $errors] = validate($input, ['headline' => 'required|min:10|max:160', 'bio' => 'required|min:40|max:3000', 'sessions_per_week' => 'required|int']);
    if ($exams === []) {
        $errors['exams'] = t('market.choose_exams');
    }
    if ($rate < (int) config('payments.tutoring_rate_min_minor') || $rate > (int) config('payments.tutoring_rate_max_minor')) {
        $errors['rate'] = t('market.rate_range', ['min' => format_money((int) config('payments.tutoring_rate_min_minor')), 'max' => format_money((int) config('payments.tutoring_rate_max_minor'))]);
    }
    $activate = ($input['action'] ?? '') === 'activate';
    if ($activate && !$e['eligible']) {
        $errors['headline'] = t('market.not_eligible_yet');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $max = min((int) ($input['max_students'] ?? 10), MARKET_MAX_STUDENTS[$e['tier'] ?? 'silver']);
    db_exec('UPDATE en_tutors SET headline = ?, bio = ?, exams = ?, subjects = ?, monthly_rate_minor = ?, sessions_per_week = ?, max_students = ?, status = ? WHERE user_id = ?',
        [$clean['headline'], $clean['bio'], json_encode($exams), json_encode($subjects), $rate, max(1, min(5, (int) $clean['sessions_per_week'])), max(1, $max),
         $activate ? 'active' : (($input['action'] ?? '') === 'pause' ? 'paused' : (market_tutor($user['id'])['status'] ?? 'draft')), $user['id']]);
    audit('market.listing_saved', 'user', $user['id'], 'tutor', $user['id'], ['status' => $activate ? 'active' : 'saved']);
    return ['ok' => true];
}

/** Active learners a tutor is teaching. */
function market_active_bookings(string $tutorId): array
{
    return db_all("SELECT b.*, p.display_name AS learner_name, u.display_name AS guardian_name FROM en_bookings b
                   JOIN prf_learner_profiles p ON p.id = b.learner_id JOIN acc_users u ON u.id = b.guardian_user_id
                   WHERE b.tutor_user_id = ? AND b.status = 'active' ORDER BY b.starts_on DESC", [$tutorId]);
}

// --- matching and booking --------------------------------------------------------------------------------------------

/**
 * Tutors who can take a learner for an exam: active, still eligible, teach that exam, have capacity.
 * Ranked by tier, then appraisal score, then fewest current learners.
 */
function market_match(string $examCode, ?string $subject = null): array
{
    $rows = db_all("SELECT t.*, u.display_name,
                           (SELECT COUNT(*) FROM en_bookings b WHERE b.tutor_user_id = t.user_id AND b.status = 'active') AS active_learners
                    FROM en_tutors t JOIN acc_users u ON u.id = t.user_id
                    WHERE t.status = 'active' AND t.tier IS NOT NULL AND JSON_CONTAINS(t.exams, JSON_QUOTE(?))", [$examCode]);
    $order = ['platinum' => 0, 'gold' => 1, 'silver' => 2];
    $out = [];
    foreach ($rows as $r) {
        if ((int) $r['active_learners'] >= (int) $r['max_students']) {
            continue;
        }
        $r['subjects'] = json_decode((string) $r['subjects'], true) ?: [];
        $r['subject_match'] = $subject !== null && $subject !== '' && in_array(mb_strtolower($subject), array_map('mb_strtolower', $r['subjects']), true);
        $out[] = $r;
    }
    usort($out, fn ($a, $b) => [$b['subject_match'], -$order[$a['tier']], (float) $b['score'], -(int) $a['active_learners']]
                              <=> [$a['subject_match'], -$order[$b['tier']], (float) $a['score'], -(int) $b['active_learners']]);
    return $out;
}

/** A guardian requests a tutor; creates a booking waiting for payment. */
function market_booking_create(array $user, array $input): array
{
    $learner = (string) ($input['learner'] ?? '');
    $tutorId = (string) ($input['tutor'] ?? '');
    $months = (int) ($input['months'] ?? 3);
    $exam = (string) ($input['exam'] ?? '');
    if (!billing_can_pay_for($user, $learner) || !in_array($months, [3, 6], true)) {
        return ['ok' => false, 'error' => t('billing.not_your_child')];
    }
    $match = array_values(array_filter(market_match($exam), fn ($t) => $t['user_id'] === $tutorId));
    if ($match === []) {
        return ['ok' => false, 'error' => t('market.tutor_unavailable')];
    }
    $t = $match[0];
    $plan = learner_plan($learner);
    $rate = (int) $t['monthly_rate_minor'];
    $total = $rate * $months;
    $discount = (int) (db_one("SELECT JSON_VALUE(features, '$.tutoring_discount_bps') AS d FROM cat_products WHERE code = ?", [$plan['product']])['d'] ?? 0);
    $total -= intdiv($total * $discount, 10000);
    $org = db_one('SELECT org_id FROM prf_learner_profiles WHERE id = ?', [$learner])['org_id'];
    $id = uuid7();
    db_exec("INSERT INTO en_bookings (id, tutor_user_id, learner_id, guardian_user_id, org_id, exam_code, subject, tenure_months, sessions_per_week, monthly_rate_minor, total_minor, platform_fee_bps, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$id, $tutorId, $learner, $user['id'], $org, $exam, mb_substr(trim((string) ($input['subject'] ?? '')), 0, 60) ?: null, $months, (int) $t['sessions_per_week'], $rate, $total,
         (int) config('payments.tutoring_fee_bps.' . $t['tier']), mb_substr(trim((string) ($input['notes'] ?? '')), 0, 500) ?: null]);
    audit('market.booking_requested', 'user', $user['id'], 'booking', $id, ['months' => $months, 'exam' => $exam], $org);
    return ['ok' => true, 'booking' => $id];
}

/** Payment confirmed: start the booking and schedule the tutor's monthly payouts. Returns [platform, tutor] amounts. */
function marketplace_activate_booking(string $bookingId, array $invoice): array
{
    $b = db_one('SELECT * FROM en_bookings WHERE id = ?', [$bookingId]);
    if ($b === null || $b['status'] !== 'pending_payment') {
        return [0, 0];
    }
    $fee = intdiv((int) $b['total_minor'] * (int) $b['platform_fee_bps'], 10000);
    $tutorShare = (int) $b['total_minor'] - $fee;
    $start = gmdate('Y-m-d');
    db_exec("UPDATE en_bookings SET status = 'active', invoice_id = ?, starts_on = ?, ends_on = ? WHERE id = ?",
        [$invoice['id'], $start, substr(billing_add_months($start . ' 00:00:00', (int) $b['tenure_months']), 0, 10), $bookingId]);
    $perMonth = intdiv($tutorShare, (int) $b['tenure_months']);
    for ($m = 0; $m < (int) $b['tenure_months']; $m++) {
        $amount = $m === (int) $b['tenure_months'] - 1 ? $tutorShare - $perMonth * $m : $perMonth;
        db_exec("INSERT IGNORE INTO en_payouts (id, tutor_user_id, source_type, source_id, period, amount_minor, status) VALUES (?, ?, 'booking', ?, ?, ?, 'pending')",
            [uuid7(), $b['tutor_user_id'], $bookingId, substr(billing_add_months($start . ' 00:00:00', $m), 0, 7), $amount]);
    }
    emit_event('booking.activated', 'booking', $bookingId, ['months' => (int) $b['tenure_months']], $b['org_id']);
    $tutor = auth_find_user($b['tutor_user_id']);
    if ($tutor) {
        mail_send_template((string) $tutor['email'], 'tutoring-booked', ['name' => $tutor['display_name'], 'learner' => billing_learner_name($b['learner_id']),
            'exam' => strtoupper((string) $b['exam_code']), 'months' => $b['tenure_months'], 'url' => url('/tutor/students')]);
    }
    return [$fee, $tutorShare];
}

/** Bookings a guardian made. */
function market_bookings_for_guardian(string $guardianId): array
{
    return db_all("SELECT b.*, p.display_name AS learner_name, u.display_name AS tutor_name FROM en_bookings b
                   JOIN prf_learner_profiles p ON p.id = b.learner_id JOIN acc_users u ON u.id = b.tutor_user_id
                   WHERE b.guardian_user_id = ? ORDER BY b.created_at DESC", [$guardianId]);
}

// --- tutor-created StudyMate subjects and royalties ------------------------------------------------------------------

function market_subjects_for_tutor(string $tutorId): array
{
    return db_all('SELECT * FROM en_tutor_subjects WHERE tutor_user_id = ? ORDER BY created_at DESC', [$tutorId]);
}

/** Save a subject draft (and optionally submit it for review). Only eligible tutors can submit. */
function market_subject_save(array $user, array $input): array
{
    $e = market_eligibility($user['id']);
    [$clean, $errors] = validate($input, ['title' => 'required|min:5|max:160', 'level_code' => 'required|in:' . implode(',', array_column(curriculum_levels(), 'code')),
                                         'summary' => 'required|min:30|max:500', 'exam_code' => 'max:30']);
    $units = [];
    foreach (preg_split('/\R/', (string) ($input['units'] ?? '')) ?: [] as $line) {
        $line = trim($line);
        if ($line !== '') {
            $units[] = ['title' => mb_substr($line, 0, 120), 'minutes' => 20];
        }
    }
    if (count($units) < 3) {
        $errors['units'] = t('market.units_min');
    }
    $submit = ($input['action'] ?? '') === 'submit';
    if ($submit && !$e['eligible']) {
        $errors['title'] = t('market.not_eligible_yet');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = (string) ($input['id'] ?? '');
    $existing = $id !== '' ? db_one("SELECT * FROM en_tutor_subjects WHERE id = ? AND tutor_user_id = ? AND status IN ('draft','rejected')", [$id, $user['id']]) : null;
    $status = $submit ? 'review' : 'draft';
    $exam = in_array($clean['exam_code'], array_column(examprep_exams(), 'code'), true) ? $clean['exam_code'] : null;
    if ($existing) {
        db_exec('UPDATE en_tutor_subjects SET title = ?, level_code = ?, exam_code = ?, summary = ?, units = ?, status = ?, review_note = NULL WHERE id = ?',
            [$clean['title'], $clean['level_code'], $exam, $clean['summary'], json_encode($units), $status, $id]);
    } else {
        $id = uuid7();
        $code = 'tutor-' . substr(preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($clean['title'])) ?? 'subject', 0, 50) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        db_exec('INSERT INTO en_tutor_subjects (id, tutor_user_id, code, title, level_code, exam_code, summary, units, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $user['id'], trim($code, '-'), $clean['title'], $clean['level_code'], $exam, $clean['summary'], json_encode($units), $status]);
    }
    audit($submit ? 'market.subject_submitted' : 'market.subject_saved', 'user', $user['id'], 'tutor_subject', $id);
    return ['ok' => true, 'id' => $id];
}

/** Content review (author or admin): publish or send back with a note. */
function market_subject_review(array $user, string $id, bool $approve, string $note): bool
{
    $n = db_exec("UPDATE en_tutor_subjects SET status = ?, review_note = ?, reviewed_by = ?, published_at = IF(? = 'published', CURRENT_TIMESTAMP(3), published_at)
                  WHERE id = ? AND status = 'review'", [$approve ? 'published' : 'rejected', mb_substr(trim($note), 0, 500) ?: null, $user['id'], $approve ? 'published' : 'rejected', $id]);
    if ($n > 0) {
        audit($approve ? 'market.subject_published' : 'market.subject_rejected', 'user', $user['id'], 'tutor_subject', $id);
    }
    return $n > 0;
}

function market_subjects_in_review(): array
{
    return db_all("SELECT s.*, u.display_name AS tutor_name FROM en_tutor_subjects s JOIN acc_users u ON u.id = s.tutor_user_id WHERE s.status = 'review' ORDER BY s.updated_at");
}

/** Published tutor subjects (for learners with a plan that includes them). */
function market_published_subjects(?string $level = null): array
{
    $rows = db_all("SELECT s.*, u.display_name AS tutor_name, t.tier FROM en_tutor_subjects s JOIN acc_users u ON u.id = s.tutor_user_id LEFT JOIN en_tutors t ON t.user_id = s.tutor_user_id
                    WHERE s.status = 'published'" . ($level ? ' AND s.level_code = ?' : '') . ' ORDER BY s.published_at DESC', $level ? [$level] : []);
    foreach ($rows as &$r) {
        $r['units'] = json_decode((string) $r['units'], true) ?: [];
    }
    return $rows;
}

/** A learner completes a unit of a tutor subject: logs a learning event (used for progress and royalties). */
function market_unit_complete(array $profile, string $subjectCode, int $unit): bool
{
    $s = db_one("SELECT * FROM en_tutor_subjects WHERE code = ? AND status = 'published'", [$subjectCode]);
    $units = $s ? (json_decode((string) $s['units'], true) ?: []) : [];
    if (!isset($units[$unit])) {
        return false;
    }
    db_exec("INSERT INTO an_learning_events (id, event_time, org_id, subject_pseudo_id, band, country, module, verb, object_type, object_id, success, duration_ms, props)
             VALUES (?, CURRENT_TIMESTAMP(3), ?, ?, ?, 'NG', 'studymate', 'completed', 'lesson', ?, 1, ?, ?)",
        [uuid7(), $profile['org_id'], $profile['pseudo_id'], $profile['band'], $subjectCode . ':' . $unit, (int) $units[$unit]['minutes'] * 60000,
         json_encode(['subject' => $subjectCode, 'tutor_subject' => true, 'title' => $units[$unit]['title']])]);
    return true;
}

/**
 * Monthly royalties: for each learner with an active plan, the share of their StudyMate minutes spent in a tutor's
 * subject × that learner's monthly plan revenue × the tutor's tier share. Idempotent per (period, subject).
 * @return array{lines:int, total_minor:int}
 */
function market_run_royalties(string $period): array
{
    $from = $period . '-01 00:00:00';
    $to = billing_add_months($from, 1);
    $subjects = array_column(db_all("SELECT s.id, s.code, s.tutor_user_id, t.tier FROM en_tutor_subjects s LEFT JOIN en_tutors t ON t.user_id = s.tutor_user_id WHERE s.status IN ('published','retired')"), null, 'code');
    if ($subjects === []) {
        return ['lines' => 0, 'total_minor' => 0];
    }
    $rows = db_all("SELECT p.id AS learner_id, e.subject_pseudo_id, JSON_VALUE(e.props, '$.subject') AS subject, SUM(e.duration_ms) AS ms
                    FROM an_learning_events e JOIN prf_learner_profiles p ON p.pseudo_id = e.subject_pseudo_id
                    WHERE e.module = 'studymate' AND e.event_time >= ? AND e.event_time < ? GROUP BY p.id, e.subject_pseudo_id, subject", [$from, $to]);
    $byLearner = [];
    foreach ($rows as $r) {
        $byLearner[$r['learner_id']][(string) $r['subject']] = (int) $r['ms'];
    }
    $acc = [];
    foreach ($byLearner as $learnerId => $subjMs) {
        $total = array_sum($subjMs);
        $rev = (int) (db_one("SELECT MAX(JSON_VALUE(limits, '$.monthly_revenue_minor')) AS r FROM bil_entitlements WHERE learner_id = ? AND feature = 'plan' AND starts_at < ? AND expires_at > ?",
            [$learnerId, $to, $from])['r'] ?? 0);
        if ($total <= 0 || $rev <= 0) {
            continue;
        }
        foreach ($subjMs as $code => $ms) {
            if (!isset($subjects[$code])) {
                continue;
            }
            $acc[$code] ??= ['learners' => 0, 'minutes' => 0, 'base' => 0];
            $acc[$code]['learners']++;
            $acc[$code]['minutes'] += intdiv($ms, 60000);
            $acc[$code]['base'] += intdiv($rev * $ms, $total);
        }
    }
    $sum = 0;
    foreach ($acc as $code => $a) {
        $s = $subjects[$code];
        $bps = (int) config('payments.royalty_share_bps.' . ($s['tier'] ?? 'silver'));
        $amount = intdiv($a['base'] * $bps, 10000);
        $lineId = db_one('SELECT id FROM en_royalty_lines WHERE period = ? AND subject_id = ?', [$period, $s['id']])['id'] ?? uuid7();
        db_exec('INSERT INTO en_royalty_lines (id, period, subject_id, tutor_user_id, learners, learner_minutes, revenue_base_minor, share_bps, amount_minor) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE learners = VALUES(learners), learner_minutes = VALUES(learner_minutes), revenue_base_minor = VALUES(revenue_base_minor), share_bps = VALUES(share_bps), amount_minor = VALUES(amount_minor)',
            [$lineId, $period, $s['id'], $s['tutor_user_id'], $a['learners'], $a['minutes'], $a['base'], $bps, $amount]);
        db_exec("INSERT INTO en_payouts (id, tutor_user_id, source_type, source_id, period, amount_minor, status) VALUES (?, ?, 'royalty', ?, ?, ?, 'pending')
                 ON DUPLICATE KEY UPDATE amount_minor = IF(status = 'pending', VALUES(amount_minor), amount_minor)", [uuid7(), $s['tutor_user_id'], $lineId, $period, $amount]);
        $sum += $amount;
    }
    return ['lines' => count($acc), 'total_minor' => $sum];
}

/** A tutor's earnings: payouts (booking and royalty) newest first, plus royalty detail. */
function market_earnings(string $tutorId): array
{
    return ['payouts' => db_all('SELECT * FROM en_payouts WHERE tutor_user_id = ? ORDER BY period DESC, source_type', [$tutorId]),
            'royalties' => db_all('SELECT r.*, s.title FROM en_royalty_lines r JOIN en_tutor_subjects s ON s.id = r.subject_id WHERE r.tutor_user_id = ? ORDER BY r.period DESC', [$tutorId])];
}

/** Tutor home figures: payouts not yet paid, and published subjects. */
function market_tutor_totals(string $tutorId): array
{
    return [
        'pending_minor' => (int) (db_one("SELECT COALESCE(SUM(amount_minor), 0) AS s FROM en_payouts WHERE tutor_user_id = ? AND status IN ('pending','approved')", [$tutorId])['s'] ?? 0),
        'published' => (int) (db_one("SELECT COUNT(*) AS n FROM en_tutor_subjects WHERE tutor_user_id = ? AND status = 'published'", [$tutorId])['n'] ?? 0),
    ];
}

/** A tutor's own subject that can still be edited (draft or rejected). */
function market_subject_editable(string $tutorId, string $id): ?array
{
    return db_one("SELECT * FROM en_tutor_subjects WHERE id = ? AND tutor_user_id = ? AND status IN ('draft','rejected')", [$id, $tutorId]);
}

/** Units of tutor subjects a learner has completed, as "code:unit" => true. */
function market_units_done(array $profile): array
{
    $done = [];
    foreach (db_all("SELECT object_id FROM an_learning_events WHERE subject_pseudo_id = ? AND JSON_VALUE(props, '$.tutor_subject') = 'true'", [$profile['pseudo_id']]) as $r) {
        $done[$r['object_id']] = true;
    }
    return $done;
}

/** All tutor payouts for Finance (newest period first). */
function market_all_payouts(int $limit = 200): array
{
    return db_all('SELECT p.*, u.display_name AS tutor_name FROM en_payouts p JOIN acc_users u ON u.id = p.tutor_user_id ORDER BY p.period DESC, u.display_name LIMIT ' . max(1, $limit));
}
