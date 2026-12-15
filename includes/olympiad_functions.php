<?php
/**
 * IQSkool — Olympiad (step 3.1): results and certificates; the daily challenge; contests for the learner's age group
 * with registration and secure mode (one attempt, server timer, answers marked on the server and revealed only after
 * the learner finishes), ranks, awards and certificate codes. Still to build: teams, appeals, judges, integrity review.
 * Spec: docs/ARCHITECTURE.md §8.4 · docs/DATABASE.md §5.9
 */
declare(strict_types=1);

/** Longest written answer kept (characters). */
const OL_WRITTEN_MAX = 4000;
/** A finish in under this share of the allowed time with 80%+ is flagged for a judge to look at. */
const OL_FAST_SHARE = 0.15;
/** Days after a contest ends during which parents may appeal a published result. */
const OL_APPEAL_DAYS = 14;

/** Olympiad subject names. */
/**
 * Which part of the Olympiad a contest belongs to: 'annual' (the season's qualifier rounds and national final),
 * 'special' (one-off special competitions) or 'practice' (daily, weekly and monthly rounds).
 */
function ol_group(string $kind): string
{
    return match ($kind) {
        'qualifier', 'final' => 'annual',
        'special' => 'special',
        default => 'practice',
    };
}

/** The learner's contests split into the annual Olympiad, special competitions and practice rounds (each keeps start order). */
function ol_contests_grouped(array $contests): array
{
    $groups = ['annual' => [], 'special' => [], 'practice' => []];
    foreach ($contests as $c) {
        $groups[ol_group((string) $c['kind'])][] = $c;
    }
    return $groups;
}

function olympiad_subjects(): array
{
    return ['MATH' => 'Mathematics', 'SCIENCE' => 'Science', 'INFORMATICS' => 'Informatics', 'LANGUAGE' => 'Language', 'CHESS' => 'Chess', 'GENERAL' => 'General knowledge'];
}

/** Published results for a learner since $since (UTC), newest first. */
function olympiad_results(string $learnerId, string $since): array
{
    return db_all("SELECT c.id AS contest_id, c.name, c.kind, c.subject, c.division, c.region_scope, c.starts_at, c.max_score,
                          r.score, r.rank_position, r.participants, r.award, r.rating_after, r.certificate_code
                   FROM ol_results r JOIN ol_contests c ON c.id = r.contest_id
                   WHERE r.learner_id = ? AND c.status = 'published' AND c.starts_at >= ? ORDER BY c.starts_at DESC", [$learnerId, $since]);
}

/** Look up a contest certificate by its public code (for /verify-certificate). */
function olympiad_certificate(string $code): ?array
{
    return db_one("SELECT r.certificate_code, r.score, r.rank_position, r.participants, r.award, c.name, c.subject, c.starts_at, c.max_score,
                          p.display_name
                   FROM ol_results r JOIN ol_contests c ON c.id = r.contest_id JOIN prf_learner_profiles p ON p.id = r.learner_id
                   WHERE r.certificate_code = ? AND c.status IN ('live', 'marking', 'published')", [$code]);
}

// --- daily challenge ------------------------------------------------------------------------------------------------

/** Today's challenge for a level: one practice question picked by date from subjects with content (same for everyone). */
function ol_daily_question(string $level, string $date): ?array
{
    $pool = [];
    foreach (db_all('SELECT code FROM cur_subjects WHERE level_code = ? AND active = 1 ORDER BY code', [$level]) as $s) {
        $subj = sm_subject($level, (string) $s['code']);
        foreach ((array) ($subj['topics'] ?? []) as $t) {
            foreach ((array) ($t['practice'] ?? []) as $i => $q) {
                if (isset($q['options'], $q['answer'])) {
                    $pool[] = $q + ['ref' => "{$s['code']}:{$t['code']}:$i", 'subject' => $subj['title'], 'topic' => $t['title']];
                }
            }
        }
    }
    return $pool === [] ? null : $pool[hexdec(substr(hash('sha256', "daily:$level:$date"), 0, 8)) % count($pool)];
}

/** Has the learner answered today's challenge? Returns the event (with success) or null. */
function ol_daily_answered(array $profile, string $date): ?array
{
    return db_one("SELECT success FROM an_learning_events WHERE subject_pseudo_id = ? AND module = 'olympiad' AND object_type = 'daily_challenge' AND object_id = ? LIMIT 1",
        [$profile['pseudo_id'], $date]);
}

/** Answer today's challenge once. @return array{ok:bool, correct?:bool, explain?:string, answer?:string} */
function ol_daily_submit(array $profile, int $choice): array
{
    $date = gmdate('Y-m-d');
    $q = ol_daily_question(sm_level_for_band((string) $profile['band']), $date);
    if ($q === null || ol_daily_answered($profile, $date) !== null) {
        return ['ok' => false];
    }
    $ok = $choice === (int) $q['answer'];
    learning_event($profile, 'olympiad', 'answered', 'daily_challenge', $date, $ok, $ok ? 1.0 : 0.0, 0, ['ref' => $q['ref']]);
    return ['ok' => true, 'correct' => $ok, 'explain' => (string) ($q['explain'] ?? ''), 'answer' => (string) $q['options'][(int) $q['answer']]];
}

/** Days in a row (up to today or yesterday) with a correct daily answer. */
function ol_daily_streak(array $profile): int
{
    $days = array_column(db_all("SELECT object_id FROM an_learning_events WHERE subject_pseudo_id = ? AND module = 'olympiad' AND object_type = 'daily_challenge' AND success = 1
                                 AND event_time > UTC_TIMESTAMP() - INTERVAL 60 DAY", [$profile['pseudo_id']]), 'object_id');
    $set = array_flip($days);
    $streak = 0;
    $d = isset($set[gmdate('Y-m-d')]) ? time() : time() - 86400;
    while (isset($set[gmdate('Y-m-d', $d)])) {
        $streak++;
        $d -= 86400;
    }
    return $streak;
}

// --- contests -------------------------------------------------------------------------------------------------------

/** Contests for the learner's division (band) that are open now or coming soon, with their registration. */
function ol_contests_for(array $profile): array
{
    return db_all("SELECT c.*, r.status AS reg_status, r.started_at, r.finished_at, (SELECT COUNT(*) FROM ol_contest_problems p WHERE p.contest_id = c.id) AS problems
                   FROM ol_contests c LEFT JOIN ol_registrations r ON r.contest_id = c.id AND r.learner_id = ?
                   WHERE c.division = ? AND c.status IN ('scheduled', 'live') AND c.ends_at > UTC_TIMESTAMP() ORDER BY c.starts_at LIMIT 20", [$profile['id'], $profile['band']]);
}

function ol_contest(string $id): ?array
{
    $c = db_one('SELECT * FROM ol_contests WHERE id = ?', [$id]);
    if ($c !== null) {
        $c['rules_data'] = json_decode((string) $c['rules'], true) ?: [];
        $c['minutes'] = (int) ($c['rules_data']['minutes'] ?? 30);
    }
    return $c;
}

function ol_registration(array $profile, string $contestId): ?array
{
    return db_one('SELECT * FROM ol_registrations WHERE contest_id = ? AND learner_id = ?', [$contestId, $profile['id']]);
}

/** Register for a contest in the learner's division that hasn't ended. Free contests only for now (entry fees with step 3.1 payments). */
function ol_register(array $profile, string $contestId): bool
{
    $c = ol_contest($contestId);
    if ($c === null || $c['division'] !== $profile['band'] || !in_array($c['status'], ['scheduled', 'live'], true) || $c['ends_at'] <= gmdate('Y-m-d H:i:s') || (int) $c['entry_fee_minor'] > 0) {
        return false;
    }
    db_exec("INSERT IGNORE INTO ol_registrations (contest_id, learner_id, org_id, status) VALUES (?, ?, ?, 'registered')", [$contestId, $profile['id'], $profile['org_id']]);
    return true;
}

/**
 * Seconds left for this learner (null when not started; 0 when time is up). The clock is the contest's minutes from
 * the moment they started, but never past the contest's end.
 */
function ol_seconds_left(array $c, array $reg): ?int
{
    if ($reg['started_at'] === null) {
        return null;
    }
    $end = min(strtotime($reg['started_at'] . ' UTC') + $c['minutes'] * 60, strtotime($c['ends_at'] . ' UTC'));
    return max(0, $end - time());
}

/** Start a contest (secure mode: once). Needs registration and the contest to be open now. */
function ol_start(array $profile, array $c): bool
{
    $now = gmdate('Y-m-d H:i:s');
    if ($c['starts_at'] > $now || $c['ends_at'] <= $now || $c['division'] !== $profile['band']) {
        return false;
    }
    return db_exec("UPDATE ol_registrations SET started_at = UTC_TIMESTAMP(3) WHERE contest_id = ? AND learner_id = ? AND status = 'registered' AND started_at IS NULL", [$c['id'], $profile['id']]) > 0
        || (($r = ol_registration($profile, (string) $c['id'])) !== null && $r['started_at'] !== null && $r['finished_at'] === null);
}

/** The contest's problems for the runner: answers and explanations removed. */
function ol_problems(string $contestId, bool $withAnswers = false): array
{
    return array_map(function ($p) use ($withAnswers) {
        $b = json_decode((string) $p['body'], true) ?: [];
        $out = ['position' => (int) $p['position'], 'kind' => $p['kind'], 'q' => (string) ($b['q'] ?? ''), 'options' => (array) ($b['options'] ?? []), 'points' => (int) $p['points']];
        return $withAnswers ? $out + ['answer' => $b['answer'] ?? null, 'explain' => (string) ($b['explain'] ?? '')] : $out;
    }, db_all('SELECT position, kind, body, points FROM ol_contest_problems WHERE contest_id = ? ORDER BY position', [$contestId]));
}

/**
 * Save answers while time remains (each answer replaces the last). With $finish, mark everything, write the result
 * (score, rank among finishers, award, certificate code) and close the attempt.
 * @return array{ok:bool, error?:string, finished?:bool, score?:int}
 */
function ol_save(array $profile, array $c, array $answers, bool $finish): array
{
    $reg = ol_registration($profile, (string) $c['id']);
    if ($reg === null || $reg['started_at'] === null || $reg['finished_at'] !== null) {
        return ['ok' => false, 'error' => 'closed'];
    }
    $left = ol_seconds_left($c, $reg);
    if ($left > 0) {
        foreach (ol_problems((string) $c['id'], true) as $p) {
            $a = trim((string) ($answers[$p['position']] ?? ''));
            if ($a === '') {
                continue;
            }
            // Written answers are kept for the judges (marked later, 0 points until then).
            $correct = $p['kind'] === 'mcq' ? ctype_digit($a) && (int) $a === (int) $p['answer']
                : ($p['kind'] === 'numeric' ? is_numeric(str_replace(',', '.', $a)) && abs((float) str_replace(',', '.', $a) - (float) $p['answer']) < 0.001 : false);
            db_exec('INSERT INTO ol_submissions (contest_id, learner_id, position, answer, correct, points) VALUES (?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE answer = VALUES(answer), correct = VALUES(correct), points = VALUES(points), submitted_at = UTC_TIMESTAMP(3)',
                [$c['id'], $profile['id'], $p['position'], mb_substr($a, 0, $p['kind'] === 'written' ? OL_WRITTEN_MAX : 200), $correct ? 1 : 0, $correct ? $p['points'] : 0]);
        }
    }
    if (!$finish && $left > 0) {
        return ['ok' => true, 'finished' => false];
    }
    $score = (int) (db_one('SELECT COALESCE(SUM(points), 0) AS n FROM ol_submissions WHERE contest_id = ? AND learner_id = ?', [$c['id'], $profile['id']])['n'] ?? 0);
    $secs = max(0, min(time(), strtotime($reg['started_at'] . ' UTC') + $c['minutes'] * 60) - strtotime($reg['started_at'] . ' UTC'));
    $max = max(1, (int) (db_one('SELECT COALESCE(SUM(points), 0) AS n FROM ol_contest_problems WHERE contest_id = ?', [$c['id']])['n'] ?? 1));
    $pct = $score / $max;
    $written = ol_has_written((string) $c['id']);
    $award = $written ? null : ol_award($pct);   // contests with written answers get awards when the judges publish
    db_tx(function () use ($profile, $c, $score, $secs, $award): void {
        db_exec("UPDATE ol_registrations SET finished_at = UTC_TIMESTAMP(3), status = 'completed' WHERE contest_id = ? AND learner_id = ?", [$c['id'], $profile['id']]);
        db_exec('INSERT INTO ol_results (contest_id, learner_id, score, penalty_sec, award, certificate_code) VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE score = VALUES(score), penalty_sec = VALUES(penalty_sec), award = VALUES(award)',
            [$c['id'], $profile['id'], $score, $secs, $award, $award !== null ? 'OL-' . strtoupper(bin2hex(random_bytes(5))) : null]);
        $all = db_all('SELECT learner_id FROM ol_results WHERE contest_id = ? ORDER BY score DESC, penalty_sec', [$c['id']]);
        foreach ($all as $i => $r) {
            db_exec('UPDATE ol_results SET rank_position = ?, participants = ? WHERE contest_id = ? AND learner_id = ?', [$i + 1, count($all), $c['id'], $r['learner_id']]);
        }
    });
    if ($secs < $c['minutes'] * 60 * OL_FAST_SHARE && $pct >= 0.8) {
        db_exec("INSERT INTO ol_integrity_flags (id, contest_id, learner_id, `signal`, severity, details) VALUES (?, ?, ?, 'timing', 2, ?)",
            [uuid7(), $c['id'], $profile['id'], json_encode(['seconds' => $secs, 'allowed' => $c['minutes'] * 60, 'pct' => round($pct * 100)])]);
    }
    learning_event($profile, 'olympiad', 'completed', 'contest', (string) $c['id'], $award !== null, $pct, $secs * 1000, ['award' => $award]);
    return ['ok' => true, 'finished' => true, 'score' => $score];
}

/** The learner's result in a contest with the marked answers (after they finished). */
function ol_my_result(array $profile, string $contestId): ?array
{
    $r = db_one('SELECT * FROM ol_results WHERE contest_id = ? AND learner_id = ?', [$contestId, $profile['id']]);
    if ($r !== null) {
        $r['answers'] = array_column(db_all('SELECT position, answer, correct, points FROM ol_submissions WHERE contest_id = ? AND learner_id = ?', [$contestId, $profile['id']]), null, 'position');
    }
    return $r;
}

/** Results for the learner across contests (any status), newest first. */
function ol_my_results(array $profile): array
{
    return db_all('SELECT c.id AS contest_id, c.name, c.subject, c.starts_at, r.score, r.rank_position, r.participants, r.award, r.certificate_code
                   FROM ol_results r JOIN ol_contests c ON c.id = r.contest_id WHERE r.learner_id = ? ORDER BY c.starts_at DESC LIMIT 20', [$profile['id']]);
}


/** The learner's saved answers in a running contest (position, answer) — never whether they are right. */
function db_one_ol_answers(array $profile, string $contestId): array
{
    return db_all('SELECT position, answer FROM ol_submissions WHERE contest_id = ? AND learner_id = ?', [$contestId, $profile['id']]);
}


/** Award from the share of points: gold 90%+, silver 75%+, bronze 50%+, merit 30%+. */
function ol_award(float $pct): ?string
{
    return $pct >= 0.9 ? 'gold' : ($pct >= 0.75 ? 'silver' : ($pct >= 0.5 ? 'bronze' : ($pct >= 0.3 ? 'merit' : null)));
}

function ol_has_written(string $contestId): bool
{
    return db_one("SELECT 1 AS x FROM ol_contest_problems WHERE contest_id = ? AND kind = 'written' LIMIT 1", [$contestId]) !== null;
}

/* ------------------------------------------------------------------------------------------------------------------
 * Judging (step 3.1). Judges are assigned to contests (ol_judges). They see papers by code only, mark written answers
 * against the problem's rubric (several judges' marks are averaged), review integrity flags, and the head judge
 * publishes results (final scores, ranks, awards, certificates) and decides appeals.
 * ---------------------------------------------------------------------------------------------------------------- */

/** The judge's role in a contest (head | judge) or null when not assigned. */
function ol_judge_role(array $user, string $contestId): ?string
{
    return db_one('SELECT role FROM ol_judges WHERE contest_id = ? AND user_id = ?', [$contestId, $user['id']])['role'] ?? null;
}

/** A paper's code for judges: stable per contest and learner, says nothing about who it is. */
function ol_paper_code(string $contestId, string $learnerId): string
{
    return 'P-' . strtoupper(substr(hash_hmac('sha256', $contestId . '|' . $learnerId, auth_secret_key() . '|ol-papers'), 0, 8));
}

/** Contests the user judges, with what is waiting: papers, written answers still unmarked by anyone, open flags and appeals. */
function ol_judge_contests(array $user): array
{
    return db_all("SELECT c.id, c.name, c.slug, c.subject, c.division, c.starts_at, c.ends_at, c.status, j.role,
                   (SELECT COUNT(*) FROM ol_registrations r WHERE r.contest_id = c.id AND r.finished_at IS NOT NULL AND r.status <> 'disqualified') AS papers,
                   (SELECT COUNT(*) FROM ol_submissions s JOIN ol_contest_problems p ON p.contest_id = s.contest_id AND p.position = s.position AND p.kind = 'written'
                     WHERE s.contest_id = c.id AND NOT EXISTS (SELECT 1 FROM ol_marks m WHERE m.contest_id = s.contest_id AND m.learner_id = s.learner_id AND m.position = s.position)) AS unmarked,
                   (SELECT COUNT(*) FROM ol_integrity_flags f WHERE f.contest_id = c.id AND f.outcome IS NULL) AS open_flags,
                   (SELECT COUNT(*) FROM ol_appeals a WHERE a.contest_id = c.id AND a.status = 'open') AS open_appeals
                   FROM ol_judges j JOIN ol_contests c ON c.id = j.contest_id WHERE j.user_id = ? ORDER BY c.status = 'published', c.ends_at", [$user['id']]);
}

/** Finished papers in a contest for its judges: code, written answers marked by me / by anyone, flags. Null if not a judge. */
function ol_papers(array $user, string $contestId): ?array
{
    if (ol_judge_role($user, $contestId) === null) {
        return null;
    }
    $rows = db_all("SELECT r.learner_id, r.finished_at, r.status,
                    (SELECT COUNT(*) FROM ol_submissions s JOIN ol_contest_problems p ON p.contest_id = s.contest_id AND p.position = s.position AND p.kind = 'written'
                      WHERE s.contest_id = r.contest_id AND s.learner_id = r.learner_id) AS written,
                    (SELECT COUNT(DISTINCT m.position) FROM ol_marks m WHERE m.contest_id = r.contest_id AND m.learner_id = r.learner_id) AS marked,
                    (SELECT COUNT(DISTINCT m.position) FROM ol_marks m WHERE m.contest_id = r.contest_id AND m.learner_id = r.learner_id AND m.judge_id = ?) AS marked_by_me,
                    (SELECT COUNT(*) FROM ol_integrity_flags f WHERE f.contest_id = r.contest_id AND f.learner_id = r.learner_id AND f.outcome IS NULL) AS flags
                    FROM ol_registrations r WHERE r.contest_id = ? AND r.finished_at IS NOT NULL ORDER BY r.finished_at", [$user['id'], $contestId]);
    foreach ($rows as &$r) {
        $r['code'] = ol_paper_code($contestId, (string) $r['learner_id']);
        unset($r['learner_id']);
    }
    unset($r);
    return $rows;
}

/** The learner behind a paper code in a contest (for internal use only). */
function ol_paper_learner(string $contestId, string $code): ?string
{
    foreach (db_all('SELECT learner_id FROM ol_registrations WHERE contest_id = ? AND finished_at IS NOT NULL', [$contestId]) as $r) {
        if (hash_equals(ol_paper_code($contestId, (string) $r['learner_id']), $code)) {
            return (string) $r['learner_id'];
        }
    }
    return null;
}

/** One paper for marking: every problem with the answer given, the right answer or rubric, and marks so far. */
function ol_paper(array $user, string $contestId, string $code): ?array
{
    $learner = ol_judge_role($user, $contestId) !== null ? ol_paper_learner($contestId, $code) : null;
    if ($learner === null) {
        return null;
    }
    $answers = array_column(db_all('SELECT position, answer, correct, points FROM ol_submissions WHERE contest_id = ? AND learner_id = ?', [$contestId, $learner]), null, 'position');
    $marks = [];
    foreach (db_all('SELECT m.position, m.points, m.comment, m.judge_id, u.display_name FROM ol_marks m JOIN acc_users u ON u.id = m.judge_id WHERE m.contest_id = ? AND m.learner_id = ?', [$contestId, $learner]) as $m) {
        $marks[(int) $m['position']][] = $m;
    }
    $problems = [];
    foreach (db_all('SELECT position, kind, body, points FROM ol_contest_problems WHERE contest_id = ? ORDER BY position', [$contestId]) as $p) {
        $b = json_decode((string) $p['body'], true) ?: [];
        $problems[] = ['position' => (int) $p['position'], 'kind' => $p['kind'], 'q' => (string) ($b['q'] ?? ''), 'options' => (array) ($b['options'] ?? []),
                       'answer' => $b['answer'] ?? null, 'rubric' => (string) ($b['rubric'] ?? ''), 'points' => (int) $p['points'],
                       'given' => $answers[(int) $p['position']] ?? null, 'marks' => $marks[(int) $p['position']] ?? []];
    }
    $flags = db_all('SELECT id, `signal`, severity, details, outcome FROM ol_integrity_flags WHERE contest_id = ? AND learner_id = ? ORDER BY created_at', [$contestId, $learner]);
    return ['code' => $code, 'contest' => ol_contest($contestId), 'problems' => $problems, 'flags' => $flags, 'role' => ol_judge_role($user, $contestId)];
}

/** Mark a written answer (0 to the problem's points, halves allowed). @return array{ok:bool, error?:string} */
function ol_mark_save(array $user, string $contestId, string $code, int $position, float $points, string $comment): array
{
    $c = ol_contest($contestId);
    $learner = $c && ol_judge_role($user, $contestId) !== null ? ol_paper_learner($contestId, $code) : null;
    if ($learner === null || $c['status'] === 'published' || $c['status'] === 'cancelled') {
        return ['ok' => false, 'error' => t('olympiad.jd_err_paper')];
    }
    $p = db_one("SELECT points FROM ol_contest_problems WHERE contest_id = ? AND position = ? AND kind = 'written'", [$contestId, $position]);
    if ($p === null || db_one('SELECT 1 AS x FROM ol_submissions WHERE contest_id = ? AND learner_id = ? AND position = ?', [$contestId, $learner, $position]) === null) {
        return ['ok' => false, 'error' => t('olympiad.jd_err_paper')];
    }
    if ($points < 0 || $points > (int) $p['points'] || fmod($points * 2, 1.0) !== 0.0) {
        return ['ok' => false, 'error' => t('olympiad.jd_err_points', ['max' => $p['points']])];
    }
    db_exec('INSERT INTO ol_marks (id, contest_id, learner_id, position, judge_id, points, comment) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE points = VALUES(points), comment = VALUES(comment)',
        [uuid7(), $contestId, $learner, $position, $user['id'], $points, mb_substr(trim($comment), 0, 500) ?: null]);
    if ($c['status'] === 'live' && $c['ends_at'] <= gmdate('Y-m-d H:i:s')) {
        db_exec("UPDATE ol_contests SET status = 'marking' WHERE id = ? AND status = 'live'", [$contestId]);
    }
    return ['ok' => true];
}

/** Review an integrity flag (a judge of the contest, or the game manager). Disqualifying withdraws the result. */
function ol_flag_review(array $user, string $flagId, string $outcome): bool
{
    $f = db_one('SELECT * FROM ol_integrity_flags WHERE id = ?', [$flagId]);
    if ($f === null || !in_array($outcome, ['cleared', 'warning', 'disqualified'], true)
        || (ol_judge_role($user, (string) $f['contest_id']) === null && !in_array('game-manager', auth_user_roles((string) $user['id']), true))) {
        return false;
    }
    db_tx(function () use ($f, $outcome, $user): void {
        db_exec('UPDATE ol_integrity_flags SET outcome = ?, reviewed_by = ? WHERE id = ?', [$outcome, $user['id'], $f['id']]);
        if ($outcome === 'disqualified') {
            db_exec("UPDATE ol_registrations SET status = 'disqualified' WHERE contest_id = ? AND learner_id = ?", [$f['contest_id'], $f['learner_id']]);
            db_exec('DELETE FROM ol_results WHERE contest_id = ? AND learner_id = ?', [$f['contest_id'], $f['learner_id']]);
            ol_rerank((string) $f['contest_id']);
        }
    });
    audit('olympiad.flag_reviewed', 'staff', $user['id'], 'contest', (string) $f['contest_id'], ['outcome' => $outcome]);
    return true;
}

/** Re-number ranks by score (then time) after a change. */
function ol_rerank(string $contestId): void
{
    $all = db_all('SELECT learner_id FROM ol_results WHERE contest_id = ? ORDER BY score DESC, penalty_sec', [$contestId]);
    foreach ($all as $i => $r) {
        db_exec('UPDATE ol_results SET rank_position = ?, participants = ? WHERE contest_id = ? AND learner_id = ?', [$i + 1, count($all), $contestId, $r['learner_id']]);
    }
}

/** Recompute one learner's score from their submissions, and set the award and certificate code. */
function ol_rescore(string $contestId, string $learnerId): void
{
    $score = (float) (db_one('SELECT COALESCE(SUM(points), 0) AS n FROM ol_submissions WHERE contest_id = ? AND learner_id = ?', [$contestId, $learnerId])['n'] ?? 0);
    $max = max(1, (int) (db_one('SELECT COALESCE(SUM(points), 0) AS n FROM ol_contest_problems WHERE contest_id = ?', [$contestId])['n'] ?? 1));
    $award = ol_award($score / $max);
    db_exec('UPDATE ol_results SET score = ?, award = ?, certificate_code = CASE WHEN ? IS NULL THEN NULL ELSE COALESCE(certificate_code, ?) END WHERE contest_id = ? AND learner_id = ?',
        [$score, $award, $award, 'OL-' . strtoupper(bin2hex(random_bytes(5))), $contestId, $learnerId]);
}

/**
 * Publish a contest's results (head judge): needs every written answer marked and every flag reviewed. Written
 * answers score the average of their marks; then scores, awards, certificates and ranks are final.
 * @return array{ok:bool, error?:string}
 */
function ol_publish(array $user, string $contestId): array
{
    $c = ol_contest($contestId);
    if ($c === null || ol_judge_role($user, $contestId) !== 'head') {
        return ['ok' => false, 'error' => t('olympiad.jd_err_head')];
    }
    if ($c['ends_at'] > gmdate('Y-m-d H:i:s') || $c['status'] === 'published') {
        return ['ok' => false, 'error' => t('olympiad.jd_err_not_ready')];
    }
    $unmarked = (int) (db_one("SELECT COUNT(*) AS n FROM ol_submissions s JOIN ol_contest_problems p ON p.contest_id = s.contest_id AND p.position = s.position AND p.kind = 'written'
                               JOIN ol_registrations r ON r.contest_id = s.contest_id AND r.learner_id = s.learner_id AND r.status <> 'disqualified'
                               WHERE s.contest_id = ? AND NOT EXISTS (SELECT 1 FROM ol_marks m WHERE m.contest_id = s.contest_id AND m.learner_id = s.learner_id AND m.position = s.position)", [$contestId])['n'] ?? 0);
    $flags = (int) (db_one('SELECT COUNT(*) AS n FROM ol_integrity_flags WHERE contest_id = ? AND outcome IS NULL', [$contestId])['n'] ?? 0);
    if ($unmarked > 0 || $flags > 0) {
        return ['ok' => false, 'error' => t('olympiad.jd_err_waiting', ['unmarked' => $unmarked, 'flags' => $flags])];
    }
    db_tx(function () use ($contestId): void {
        db_exec("UPDATE ol_submissions s JOIN ol_contest_problems p ON p.contest_id = s.contest_id AND p.position = s.position AND p.kind = 'written'
                 SET s.points = (SELECT ROUND(AVG(m.points)) FROM ol_marks m WHERE m.contest_id = s.contest_id AND m.learner_id = s.learner_id AND m.position = s.position),
                     s.correct = (SELECT AVG(m.points) >= p.points / 2 FROM ol_marks m WHERE m.contest_id = s.contest_id AND m.learner_id = s.learner_id AND m.position = s.position)
                 WHERE s.contest_id = ?", [$contestId]);
        foreach (db_all('SELECT learner_id FROM ol_results WHERE contest_id = ?', [$contestId]) as $r) {
            ol_rescore($contestId, (string) $r['learner_id']);
        }
        ol_rerank($contestId);
        db_exec("UPDATE ol_contests SET status = 'published' WHERE id = ?", [$contestId]);
    });
    audit('olympiad.results_published', 'staff', $user['id'], 'contest', $contestId);
    emit_event('olympiad.results_published', 'contest', $contestId, []);
    return ['ok' => true];
}

/**
 * A parent appeals their child's published result (within OL_APPEAL_DAYS of the contest's end; one open appeal per
 * child and contest). @return array{ok:bool, error?:string, id?:string}
 */
function ol_appeal_submit(array $guardian, string $learnerId, string $contestId, ?int $position, string $reason): array
{
    $child = parent_child($guardian, $learnerId);
    $c = ol_contest($contestId);
    $reason = trim($reason);
    if ($child === null || $c === null || db_one('SELECT 1 AS x FROM ol_results WHERE contest_id = ? AND learner_id = ?', [$contestId, $learnerId]) === null) {
        return ['ok' => false, 'error' => t('olympiad.ap_err_result')];
    }
    if ($c['status'] !== 'published' && ol_has_written($contestId)) {
        return ['ok' => false, 'error' => t('olympiad.ap_err_not_published')];
    }
    if (strtotime($c['ends_at'] . ' UTC') + OL_APPEAL_DAYS * 86400 < time()) {
        return ['ok' => false, 'error' => t('olympiad.ap_err_late', ['days' => OL_APPEAL_DAYS])];
    }
    if (mb_strlen($reason) < 20 || mb_strlen($reason) > 2000) {
        return ['ok' => false, 'error' => t('olympiad.ap_err_reason')];
    }
    if ($position !== null && db_one('SELECT 1 AS x FROM ol_contest_problems WHERE contest_id = ? AND position = ?', [$contestId, $position]) === null) {
        $position = null;
    }
    if (db_one("SELECT id FROM ol_appeals WHERE contest_id = ? AND learner_id = ? AND status = 'open'", [$contestId, $learnerId]) !== null) {
        return ['ok' => false, 'error' => t('olympiad.ap_err_open')];
    }
    $id = uuid7();
    db_exec('INSERT INTO ol_appeals (id, contest_id, learner_id, guardian_user_id, position, reason) VALUES (?, ?, ?, ?, ?, ?)', [$id, $contestId, $learnerId, $guardian['id'], $position, $reason]);
    audit('olympiad.appeal_submitted', 'user', $guardian['id'], 'contest', $contestId, ['appeal' => $id]);
    return ['ok' => true, 'id' => $id];
}

/** A guardian's appeals for their children (newest first) with decisions. */
function ol_appeals_for_guardian(array $guardian): array
{
    return db_all('SELECT a.*, c.name AS contest, p.display_name AS child FROM ol_appeals a JOIN ol_contests c ON c.id = a.contest_id
                   JOIN prf_learner_profiles p ON p.id = a.learner_id WHERE a.guardian_user_id = ? ORDER BY a.created_at DESC', [$guardian['id']]);
}

/** Appeals in the contests a judge works on, by paper code (never names), open first. */
function ol_appeals_for_judge(array $user): array
{
    $rows = db_all("SELECT a.id, a.contest_id, a.learner_id, a.position, a.reason, a.status, a.decision_note, a.created_at, c.name AS contest, j.role
                    FROM ol_appeals a JOIN ol_judges j ON j.contest_id = a.contest_id AND j.user_id = ? JOIN ol_contests c ON c.id = a.contest_id
                    ORDER BY a.status = 'open' DESC, a.created_at", [$user['id']]);
    foreach ($rows as &$r) {
        $r['code'] = ol_paper_code((string) $r['contest_id'], (string) $r['learner_id']);
        unset($r['learner_id']);
    }
    unset($r);
    return $rows;
}

/**
 * Decide an appeal (head judge). Upholding may set new points for the appealed problem; the score, award and ranks
 * are recomputed. A note is required either way. @return array{ok:bool, error?:string}
 */
function ol_appeal_decide(array $user, string $appealId, bool $uphold, string $note, ?float $newPoints = null): array
{
    $a = db_one("SELECT * FROM ol_appeals WHERE id = ? AND status = 'open'", [$appealId]);
    if ($a === null || ol_judge_role($user, (string) $a['contest_id']) !== 'head') {
        return ['ok' => false, 'error' => t('olympiad.jd_err_head')];
    }
    $note = trim($note);
    if (mb_strlen($note) < 10 || mb_strlen($note) > 1000) {
        return ['ok' => false, 'error' => t('olympiad.ap_err_note')];
    }
    if ($uphold && $a['position'] !== null && $newPoints !== null) {
        $max = (int) (db_one('SELECT points FROM ol_contest_problems WHERE contest_id = ? AND position = ?', [$a['contest_id'], $a['position']])['points'] ?? 0);
        if ($newPoints < 0 || $newPoints > $max) {
            return ['ok' => false, 'error' => t('olympiad.jd_err_points', ['max' => $max])];
        }
    }
    db_tx(function () use ($a, $uphold, $note, $newPoints, $user): void {
        db_exec('UPDATE ol_appeals SET status = ?, decided_by = ?, decision_note = ? WHERE id = ?', [$uphold ? 'upheld' : 'rejected', $user['id'], $note, $a['id']]);
        if ($uphold && $a['position'] !== null && $newPoints !== null) {
            db_exec('UPDATE ol_submissions SET points = ?, correct = ? WHERE contest_id = ? AND learner_id = ? AND position = ?',
                [(int) round($newPoints), $newPoints > 0 ? 1 : 0, $a['contest_id'], $a['learner_id'], $a['position']]);
            ol_rescore((string) $a['contest_id'], (string) $a['learner_id']);
            ol_rerank((string) $a['contest_id']);
        }
    });
    audit('olympiad.appeal_decided', 'staff', $user['id'], 'contest', (string) $a['contest_id'], ['appeal' => $a['id'], 'upheld' => $uphold]);
    notify_in_app('user', (string) $a['guardian_user_id'], 'olympiad', t($uphold ? 'olympiad.ap_n_upheld' : 'olympiad.ap_n_rejected'), $note, '/parent/child?id=' . $a['learner_id'], 'appeal:' . $a['id']);
    return ['ok' => true];
}

/* ------------------------------------------------------------------------------------------------------------------
 * Public pages (step 3.1): event pages by slug, leaderboards (first names only, never schools or surnames) once
 * results are final, and approved sponsors (names; links only on pages adults see).
 * ---------------------------------------------------------------------------------------------------------------- */

/** Are this contest's results final for the public? (Published, or ended with no written answers to mark.) */
function ol_results_final(array $c): bool
{
    return $c['status'] === 'published' || ($c['ends_at'] <= gmdate('Y-m-d H:i:s') && $c['status'] !== 'cancelled' && !ol_has_written((string) $c['id']));
}

/** A first name for public lists: the first word of the display name, at most 20 characters. */
function ol_public_name(string $displayName): string
{
    return mb_substr((string) (preg_split('/\s+/', trim($displayName))[0] ?? ''), 0, 20) ?: '—';
}

/** Top results of a contest for the public (rank, first name, score, award), or [] while not final. */
function ol_leaderboard(array $c, int $limit = 20): array
{
    if (!ol_results_final($c)) {
        return [];
    }
    return array_map(fn ($r) => ['rank' => (int) $r['rank_position'], 'name' => ol_public_name((string) $r['display_name']), 'score' => (float) $r['score'], 'award' => $r['award']],
        db_all('SELECT r.rank_position, r.score, r.award, p.display_name FROM ol_results r JOIN prf_learner_profiles p ON p.id = r.learner_id
                WHERE r.contest_id = ? AND r.rank_position IS NOT NULL ORDER BY r.rank_position LIMIT ' . max(1, min(100, $limit)), [$c['id']]));
}

/** Contests for public pages: upcoming and live, and the 10 most recent with final results. */
function ol_public_contests(): array
{
    $upcoming = db_all("SELECT * FROM ol_contests WHERE status IN ('scheduled', 'live') AND ends_at > UTC_TIMESTAMP() AND kind <> 'daily' AND slug IS NOT NULL ORDER BY starts_at LIMIT 20");
    $recent = array_values(array_filter(db_all("SELECT * FROM ol_contests WHERE ends_at <= UTC_TIMESTAMP() AND status <> 'cancelled' AND kind <> 'daily' AND slug IS NOT NULL ORDER BY ends_at DESC LIMIT 30"),
        fn ($c) => ol_results_final($c)));
    return ['upcoming' => $upcoming, 'recent' => array_slice($recent, 0, 10)];
}

/** One contest by slug for its public page, with its problems count, sponsors and leaderboard. */
function ol_public_contest(string $slug): ?array
{
    $c = preg_match('/^[a-z0-9-]{3,100}$/', $slug) ? db_one("SELECT * FROM ol_contests WHERE slug = ? AND status <> 'cancelled'", [$slug]) : null;
    if ($c === null) {
        return null;
    }
    $c['rules_data'] = json_decode((string) $c['rules'], true) ?: [];
    $c['problems'] = (int) (db_one('SELECT COUNT(*) AS n FROM ol_contest_problems WHERE contest_id = ?', [$c['id']])['n'] ?? 0);
    $c['registered'] = (int) (db_one("SELECT COUNT(*) AS n FROM ol_registrations WHERE contest_id = ? AND status <> 'withdrawn'", [$c['id']])['n'] ?? 0);
    $c['sponsors'] = db_all('SELECT name, website, tier FROM ol_sponsors WHERE approved_at IS NOT NULL AND (contest_id = ? OR (season_id IS NOT NULL AND season_id = ?)) ORDER BY FIELD(tier, \'title\', \'gold\', \'partner\'), name',
        [$c['id'], $c['season_id']]);
    $c['leaderboard'] = ol_leaderboard($c);
    $c['final'] = ol_results_final($c);
    return $c;
}

/* ------------------------------------------------------------------------------------------------------------------
 * School teams (step 3.1): a school administrator enters a team of the school's learners in a contest for their
 * division; members are registered with the team and the school. Team score = sum of members' scores.
 * ---------------------------------------------------------------------------------------------------------------- */

/** Contests a school can enter now (scheduled or live, not ended, no entry fee), with the school's teams in each. */
function ol_school_contests(string $orgId): array
{
    $rows = db_all("SELECT c.* FROM ol_contests c WHERE c.status IN ('scheduled', 'live') AND c.ends_at > UTC_TIMESTAMP() AND c.kind <> 'daily' AND c.entry_fee_minor = 0 ORDER BY c.starts_at LIMIT 30");
    foreach ($rows as &$c) {
        $c['teams'] = ol_school_teams($orgId, (string) $c['id']);
    }
    unset($c);
    return $rows;
}

/** The school's teams in a contest with members (first names) and the team score so far. */
function ol_school_teams(string $orgId, string $contestId): array
{
    $teams = db_all('SELECT t.id, t.name, u.display_name AS coach FROM ol_teams t JOIN acc_users u ON u.id = t.coach_user_id WHERE t.school_org_id = ? AND t.contest_id = ? ORDER BY t.name', [$orgId, $contestId]);
    foreach ($teams as &$t) {
        $t['members'] = db_all('SELECT p.display_name, r.status, res.score, res.award FROM ol_registrations r JOIN prf_learner_profiles p ON p.id = r.learner_id
                                LEFT JOIN ol_results res ON res.contest_id = r.contest_id AND res.learner_id = r.learner_id WHERE r.team_id = ? ORDER BY p.display_name', [$t['id']]);
        $t['score'] = array_sum(array_map(fn ($m) => (float) ($m['score'] ?? 0), $t['members']));
    }
    unset($t);
    return $teams;
}

/**
 * Enter a team: learners from the school's classes in the contest's division (2 to 6 of them, not already in another
 * team for this contest). @return array{ok:bool, error?:string, id?:string}
 */
function ol_team_create(array $user, string $orgId, string $contestId, string $name, array $learnerIds): array
{
    if (school_for_admin($user, $orgId) === null) {
        return ['ok' => false, 'error' => t('school.no_org')];
    }
    $c = ol_contest($contestId);
    $name = trim($name);
    if ($c === null || !in_array($c['status'], ['scheduled', 'live'], true) || $c['ends_at'] <= gmdate('Y-m-d H:i:s') || (int) $c['entry_fee_minor'] > 0) {
        return ['ok' => false, 'error' => t('olympiad.tm_err_contest')];
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        return ['ok' => false, 'error' => t('olympiad.tm_err_name')];
    }
    $inSchool = array_flip(school_learner_ids($orgId));
    $learnerIds = array_values(array_unique(array_filter($learnerIds, fn ($id) => is_string($id) && isset($inSchool[$id]))));
    if (count($learnerIds) < 2 || count($learnerIds) > 6) {
        return ['ok' => false, 'error' => t('olympiad.tm_err_size')];
    }
    $in = implode(',', array_fill(0, count($learnerIds), '?'));
    // sql: fixed fragment ($in is only "?" placeholders)
    $profiles = db_all("SELECT id, org_id, band FROM prf_learner_profiles WHERE id IN ($in)", $learnerIds);
    foreach ($profiles as $p) {
        if ($p['band'] !== $c['division']) {
            return ['ok' => false, 'error' => t('olympiad.tm_err_division')];
        }
        if (db_one('SELECT team_id FROM ol_registrations WHERE contest_id = ? AND learner_id = ? AND team_id IS NOT NULL', [$contestId, $p['id']]) !== null) {
            return ['ok' => false, 'error' => t('olympiad.tm_err_taken')];
        }
    }
    if (db_one('SELECT id FROM ol_teams WHERE contest_id = ? AND school_org_id = ? AND name = ?', [$contestId, $orgId, $name]) !== null) {
        return ['ok' => false, 'error' => t('olympiad.tm_err_name_taken')];
    }
    $id = uuid7();
    db_tx(function () use ($id, $contestId, $orgId, $name, $user, $profiles): void {
        db_exec('INSERT INTO ol_teams (id, contest_id, school_org_id, name, coach_user_id) VALUES (?, ?, ?, ?, ?)', [$id, $contestId, $orgId, $name, $user['id']]);
        foreach ($profiles as $p) {
            db_exec("INSERT INTO ol_registrations (contest_id, learner_id, org_id, team_id, school_org_id, status) VALUES (?, ?, ?, ?, ?, 'registered')
                     ON DUPLICATE KEY UPDATE team_id = VALUES(team_id), school_org_id = VALUES(school_org_id)", [$contestId, $p['id'], $p['org_id'], $id, $orgId]);
        }
    });
    audit('olympiad.team_entered', 'user', $user['id'], 'contest', $contestId, ['team' => $id, 'members' => count($profiles)], $orgId);
    return ['ok' => true, 'id' => $id];
}
