<?php
/**
 * IQSkool — live tutoring sessions inside an active booking (en_bookings → en_tutor_sessions).
 * Tutors schedule sessions (date, time, length, topic, meeting link), complete them with notes and homework for the
 * family, or cancel them; guardians can cancel an upcoming session and rate a completed one (1–5) with a short review.
 * Learners and guardians see upcoming sessions; tutors see a week schedule, their learners' progress and reviews.
 * Times are entered and shown in Africa/Lagos (config app.timezone) and stored in UTC.
 * Spec: docs/billing.md §6 · docs/DATABASE.md §5.11
 */
declare(strict_types=1);

const TUTORING_MINUTES = [30, 45, 60, 90];

/** Local "Y-m-d" + "H:i" (Africa/Lagos) to a UTC "Y-m-d H:i:s", or null if invalid. */
function tutoring_local_to_utc(string $date, string $time): ?string
{
    $tz = new DateTimeZone((string) config('app.timezone', 'Africa/Lagos'));
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', trim($date) . ' ' . trim($time), $tz);
    if ($dt === false || $dt->format('Y-m-d H:i') !== trim($date) . ' ' . trim($time)) {
        return null;
    }
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

/** UTC "Y-m-d H:i:s" shown in the app time zone. */
function tutoring_local(string $utc, string $format = 'D j M, g:i a'): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone((string) config('app.timezone', 'Africa/Lagos')))->format($format);
}

function tutoring_booking_for_tutor(string $tutorId, string $bookingId): ?array
{
    return db_one("SELECT * FROM en_bookings WHERE id = ? AND tutor_user_id = ? AND status = 'active'", [$bookingId, $tutorId]);
}

/** @return array{ok:bool, errors?:array, id?:string} */
function tutoring_session_schedule(array $tutor, array $input): array
{
    $errors = [];
    $b = tutoring_booking_for_tutor($tutor['id'], (string) ($input['booking_id'] ?? ''));
    if ($b === null) {
        $errors['booking_id'] = t('tutoring.err_booking');
    }
    $startsAt = tutoring_local_to_utc((string) ($input['date'] ?? ''), (string) ($input['time'] ?? ''));
    if ($startsAt === null) {
        $errors['date'] = t('tutoring.err_date');
    } elseif (strtotime($startsAt . ' UTC') < time() + 600) {
        $errors['date'] = t('tutoring.err_past');
    } elseif ($b !== null && $b['ends_on'] !== null && substr($startsAt, 0, 10) > $b['ends_on']) {
        $errors['date'] = t('tutoring.err_after_booking', ['date' => format_date($b['ends_on'])]);
    }
    $minutes = (int) ($input['minutes'] ?? 0);
    if (!in_array($minutes, TUTORING_MINUTES, true)) {
        $errors['minutes'] = t('tutoring.err_minutes');
    }
    $topic = trim((string) ($input['topic'] ?? ''));
    if (mb_strlen($topic) < 3 || mb_strlen($topic) > 160) {
        $errors['topic'] = t('tutoring.err_topic');
    }
    $link = trim((string) ($input['meeting_link'] ?? ''));
    if ($link !== '' && (!filter_var($link, FILTER_VALIDATE_URL) || !str_starts_with($link, 'https://') || strlen($link) > 300)) {
        $errors['meeting_link'] = t('tutoring.err_link');
    }
    if ($errors === [] && db_one("SELECT id FROM en_tutor_sessions WHERE tutor_user_id = ? AND status = 'scheduled'
                                  AND starts_at < DATE_ADD(?, INTERVAL ? MINUTE) AND DATE_ADD(starts_at, INTERVAL minutes MINUTE) > ?",
        [$tutor['id'], $startsAt, $minutes, $startsAt]) !== null) {
        $errors['time'] = t('tutoring.err_overlap');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    db_exec('INSERT INTO en_tutor_sessions (id, booking_id, tutor_user_id, learner_id, starts_at, minutes, topic, meeting_link) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $b['id'], $tutor['id'], $b['learner_id'], $startsAt, $minutes, $topic, $link ?: null]);
    audit('tutoring.session_scheduled', 'user', $tutor['id'], 'tutor_session', $id, ['booking' => $b['id'], 'starts_at' => $startsAt]);
    emit_event('tutoring.session_scheduled', 'tutor_session', $id, ['booking' => $b['id'], 'starts_at' => $startsAt], $b['org_id']);
    return ['ok' => true, 'id' => $id];
}

/** Complete a session that has started, with notes and homework for the family. */
function tutoring_session_complete(array $tutor, string $id, string $notes, string $homework): array
{
    $s = db_one('SELECT * FROM en_tutor_sessions WHERE id = ? AND tutor_user_id = ?', [$id, $tutor['id']]);
    $notes = trim($notes);
    if ($s === null || $s['status'] !== 'scheduled') {
        return ['ok' => false, 'error' => t('tutoring.err_not_found')];
    }
    if (strtotime($s['starts_at'] . ' UTC') > time()) {
        return ['ok' => false, 'error' => t('tutoring.err_not_started')];
    }
    if (mb_strlen($notes) < 10) {
        return ['ok' => false, 'error' => t('tutoring.err_notes')];
    }
    db_exec("UPDATE en_tutor_sessions SET status = 'completed', tutor_notes = ?, homework = ?, completed_at = CURRENT_TIMESTAMP(3) WHERE id = ?",
        [mb_substr($notes, 0, 1000), mb_substr(trim($homework), 0, 500) ?: null, $id]);
    audit('tutoring.session_completed', 'user', $tutor['id'], 'tutor_session', $id);
    escrow_release('booking', $s['booking_id'], 'tutor_session', $id, 1);   // paid to the tutor after the family's dispute window
    $profile = db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [$s['learner_id']]);
    if ($profile) {
        learning_event($profile, 'examprep', 'completed', 'tutoring', $id, true, null, (int) $s['minutes'] * 60000, ['subject' => 'tutoring', 'title' => $s['topic']]);
    }
    return ['ok' => true];
}

/** Cancel an upcoming session (the tutor, or a guardian of the learner). */
function tutoring_session_cancel(array $user, string $id, string $reason): array
{
    $s = db_one('SELECT s.*, b.guardian_user_id FROM en_tutor_sessions s JOIN en_bookings b ON b.id = s.booking_id WHERE s.id = ?', [$id]);
    if ($s === null || $s['status'] !== 'scheduled' || ($s['tutor_user_id'] !== $user['id'] && $s['guardian_user_id'] !== $user['id'])) {
        return ['ok' => false, 'error' => t('tutoring.err_not_found')];
    }
    if (strtotime($s['starts_at'] . ' UTC') < time()) {
        return ['ok' => false, 'error' => t('tutoring.err_started')];
    }
    db_exec("UPDATE en_tutor_sessions SET status = 'cancelled', cancelled_by = ?, cancel_reason = ? WHERE id = ?", [$user['id'], mb_substr(trim($reason), 0, 300) ?: null, $id]);
    audit('tutoring.session_cancelled', 'user', $user['id'], 'tutor_session', $id, ['by' => $s['tutor_user_id'] === $user['id'] ? 'tutor' : 'guardian']);
    return ['ok' => true];
}

/** A guardian rates a completed session once (1–5, optional review). */
function tutoring_session_rate(array $user, string $id, int $rating, string $review): array
{
    $s = db_one('SELECT s.* FROM en_tutor_sessions s JOIN en_bookings b ON b.id = s.booking_id WHERE s.id = ? AND b.guardian_user_id = ?', [$id, $user['id']]);
    if ($s === null || $s['status'] !== 'completed') {
        return ['ok' => false, 'error' => t('tutoring.err_not_found')];
    }
    if ($s['rating'] !== null) {
        return ['ok' => false, 'error' => t('tutoring.err_rated')];
    }
    if ($rating < 1 || $rating > 5) {
        return ['ok' => false, 'error' => t('tutoring.err_rating')];
    }
    db_exec('UPDATE en_tutor_sessions SET rating = ?, review = ?, rated_by = ?, rated_at = CURRENT_TIMESTAMP(3) WHERE id = ?', [$rating, mb_substr(trim($review), 0, 500) ?: null, $user['id'], $id]);
    audit('tutoring.session_rated', 'user', $user['id'], 'tutor_session', $id, ['rating' => $rating]);
    return ['ok' => true];
}

/** Sessions with learner and guardian names. $where is a fixed SQL fragment chosen by the callers below. */
function tutoring_sessions(string $where, array $params, string $order = 's.starts_at'): array
{
    return db_all("SELECT s.*, p.display_name AS learner_name, b.exam_code, b.subject, b.guardian_user_id, u.display_name AS tutor_name
                   FROM en_tutor_sessions s JOIN en_bookings b ON b.id = s.booking_id JOIN prf_learner_profiles p ON p.id = s.learner_id
                   JOIN acc_users u ON u.id = s.tutor_user_id WHERE $where ORDER BY $order", $params);   // sql: fixed fragment
}

function tutoring_upcoming_for_tutor(string $tutorId, int $limit = 50): array
{
    return array_slice(tutoring_sessions("s.tutor_user_id = ? AND s.status = 'scheduled'", [$tutorId]), 0, $limit);
}

function tutoring_past_for_tutor(string $tutorId, int $limit = 30): array
{
    return array_slice(tutoring_sessions("s.tutor_user_id = ? AND s.status <> 'scheduled'", [$tutorId], 's.starts_at DESC'), 0, $limit);
}

/** A tutor's sessions in one week (Monday $weekStart local) grouped by local date. */
function tutoring_week(string $tutorId, DateTimeImmutable $monday): array
{
    $tz = new DateTimeZone((string) config('app.timezone', 'Africa/Lagos'));
    $from = $monday->setTimezone($tz)->setTime(0, 0);
    $to = $from->modify('+7 days');
    $days = [];
    for ($i = 0; $i < 7; $i++) {
        $days[$from->modify("+$i days")->format('Y-m-d')] = [];
    }
    foreach (tutoring_sessions("s.tutor_user_id = ? AND s.status <> 'cancelled' AND s.starts_at >= ? AND s.starts_at < ?",
        [$tutorId, $from->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'), $to->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')]) as $s) {
        $days[tutoring_local($s['starts_at'], 'Y-m-d')][] = $s;
    }
    return $days;
}

function tutoring_for_learner(string $learnerId, bool $upcomingOnly = true): array
{
    return $upcomingOnly
        ? tutoring_sessions("s.learner_id = ? AND s.status = 'scheduled' AND s.starts_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 HOUR)", [$learnerId])
        : tutoring_sessions('s.learner_id = ?', [$learnerId], 's.starts_at DESC');
}

function tutoring_for_guardian(string $guardianId): array
{
    return tutoring_sessions("b.guardian_user_id = ? AND s.status <> 'cancelled'", [$guardianId], "s.status = 'scheduled' DESC, s.starts_at DESC");
}

/** Reviews and the average rating for a tutor. */
function tutoring_reviews(string $tutorId): array
{
    $rows = tutoring_sessions('s.tutor_user_id = ? AND s.rating IS NOT NULL', [$tutorId], 's.rated_at DESC');
    $avg = $rows ? round(array_sum(array_column($rows, 'rating')) / count($rows), 1) : null;
    $dist = array_fill(1, 5, 0);
    foreach ($rows as $r) {
        $dist[(int) $r['rating']]++;
    }
    $done = (int) (db_one("SELECT COUNT(*) AS n FROM en_tutor_sessions WHERE tutor_user_id = ? AND status = 'completed'", [$tutorId])['n'] ?? 0);
    return ['average' => $avg, 'count' => count($rows), 'distribution' => $dist, 'completed' => $done, 'reviews' => $rows];
}

/** Is the tutor currently teaching this learner (active booking)? Used for progress views. */
function tutoring_teaches(string $tutorId, string $learnerId): bool
{
    return db_one("SELECT 1 AS ok FROM en_bookings WHERE tutor_user_id = ? AND learner_id = ? AND status = 'active'", [$tutorId, $learnerId]) !== null;
}
