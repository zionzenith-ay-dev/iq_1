<?php
/**
 * IQSkool — Olympiad (step 3.1): results and certificates; the daily challenge; contests for the learner's age group
 * with registration and secure mode (one attempt, server timer, answers marked on the server and revealed only after
 * the learner finishes), ranks, awards and certificate codes. Still to build: teams, appeals, judges, integrity review.
 * Spec: docs/ARCHITECTURE.md §8.4 · docs/DATABASE.md §5.9
 */
declare(strict_types=1);

/** Olympiad subject names. */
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
            $correct = $p['kind'] === 'mcq' ? ctype_digit($a) && (int) $a === (int) $p['answer']
                                             : is_numeric(str_replace(',', '.', $a)) && abs((float) str_replace(',', '.', $a) - (float) $p['answer']) < 0.001;
            db_exec('INSERT INTO ol_submissions (contest_id, learner_id, position, answer, correct, points) VALUES (?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE answer = VALUES(answer), correct = VALUES(correct), points = VALUES(points), submitted_at = UTC_TIMESTAMP(3)',
                [$c['id'], $profile['id'], $p['position'], mb_substr($a, 0, 200), $correct ? 1 : 0, $correct ? $p['points'] : 0]);
        }
    }
    if (!$finish && $left > 0) {
        return ['ok' => true, 'finished' => false];
    }
    $score = (int) (db_one('SELECT COALESCE(SUM(points), 0) AS n FROM ol_submissions WHERE contest_id = ? AND learner_id = ?', [$c['id'], $profile['id']])['n'] ?? 0);
    $secs = max(0, min(time(), strtotime($reg['started_at'] . ' UTC') + $c['minutes'] * 60) - strtotime($reg['started_at'] . ' UTC'));
    $max = max(1, (int) (db_one('SELECT COALESCE(SUM(points), 0) AS n FROM ol_contest_problems WHERE contest_id = ?', [$c['id']])['n'] ?? 1));
    $pct = $score / $max;
    $award = $pct >= 0.9 ? 'gold' : ($pct >= 0.75 ? 'silver' : ($pct >= 0.5 ? 'bronze' : ($pct >= 0.3 ? 'merit' : null)));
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
    learning_event($profile, 'olympiad', 'completed', 'contest', (string) $c['id'], $award !== null, $pct, $secs * 1000, ['award' => $award]);
    return ['ok' => true, 'finished' => true, 'score' => $score];
}

/** The learner's result in a contest with the marked answers (after they finished). */
function ol_my_result(array $profile, string $contestId): ?array
{
    $r = db_one('SELECT * FROM ol_results WHERE contest_id = ? AND learner_id = ?', [$contestId, $profile['id']]);
    if ($r !== null) {
        $r['answers'] = array_column(db_all('SELECT position, answer, correct FROM ol_submissions WHERE contest_id = ? AND learner_id = ?', [$contestId, $profile['id']]), null, 'position');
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
