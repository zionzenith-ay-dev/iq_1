<?php
/**
 * IQSkool — progress reports: study (StudyMate, TechKids, ExamPrep), MindGames and Olympiad, plus read-only share
 * links a guardian (or an adult learner) can send to a teacher, tutor or relative.
 *
 * Reports are computed from an_learning_events (pseudonymous), mg_* and ol_* tables. Shared reports show the child's
 * first name and age band only — never surname, school, email or photo — expire (7–90 days) and can be revoked.
 * Spec: docs/ARCHITECTURE.md §8 · docs/safeguarding-and-child-safety.md · docs/tracking-plan.md
 */
declare(strict_types=1);

const REPORT_TYPES = ['study', 'mindgames', 'olympiad'];
const REPORT_PERIODS = [7, 30, 90, 365];

function report_subject_name(string $code): string
{
    return ucwords(str_replace(['-', '_'], ' ', $code));
}

/** Who may see a learner's reports: the learner, linked guardians, and a tutor with an active booking (authz learner.view). */
function report_can_view(array $user, string $learnerId): bool
{
    return can($user, 'learner.view', ['learner' => $learnerId]);
}

/** Who may create share links: guardians, or a learner who is 18. Children never share their own reports. */
function report_can_share(array $user, array $profile): bool
{
    return can($user, 'report.share', ['learner' => (string) $profile['id']]);
}

function report_since(int $days): string
{
    return gmdate('Y-m-d H:i:s', time() - $days * 86400);
}

/** Build one report. $profile = prf_learner_profiles row. */
function report_build(string $type, array $profile, int $days): array
{
    $days = in_array($days, REPORT_PERIODS, true) ? $days : 30;
    $data = match ($type) {
        'mindgames' => report_mindgames($profile, $days),
        'olympiad' => report_olympiad($profile, $days),
        default => report_study($profile, $days),
    };
    return ['type' => in_array($type, REPORT_TYPES, true) ? $type : 'study', 'days' => $days,
            'learner' => ['name' => strtok((string) $profile['display_name'], ' '), 'band' => (string) config("bands.{$profile['band']}.name"),
                          'age' => auth_age((int) $profile['birth_year'], (int) $profile['birth_month'])],
            'generated_at' => gmdate('Y-m-d H:i:s'), 'data' => $data];
}

/** StudyMate, TechKids and ExamPrep activity. */
function report_study(array $profile, int $days): array
{
    $rows = db_all("SELECT event_time, module, verb, object_type, object_id, success, score, duration_ms,
                           JSON_VALUE(props, '$.subject') AS subject, JSON_VALUE(props, '$.exam') AS exam, JSON_VALUE(props, '$.title') AS title
                    FROM an_learning_events
                    WHERE subject_pseudo_id = ? AND event_time >= ? AND module IN ('studymate','techkids','examprep')
                    ORDER BY event_time", [$profile['pseudo_id'], report_since($days)]);
    $minutesByDay = [];
    $subjects = [];
    $t = ['minutes' => 0, 'questions' => 0, 'correct' => 0, 'lessons' => 0, 'mastered' => 0, 'projects' => 0];
    $mocks = [];
    $techkids = [];
    foreach ($rows as $r) {
        $day = substr($r['event_time'], 0, 10);
        $min = (int) $r['duration_ms'] / 60000;
        $minutesByDay[$day] = ($minutesByDay[$day] ?? 0) + $min;
        $t['minutes'] += $min;
        if ($r['verb'] === 'attempted' && $r['object_type'] === 'item') {
            $t['questions']++;
            $t['correct'] += (int) $r['success'];
            $s = $r['subject'] ?: 'general';
            $subjects[$s] ??= ['attempts' => 0, 'correct' => 0];
            $subjects[$s]['attempts']++;
            $subjects[$s]['correct'] += (int) $r['success'];
        } elseif ($r['verb'] === 'completed' && $r['object_type'] === 'lesson') {
            $t['lessons']++;
        } elseif ($r['verb'] === 'mastered') {
            $t['mastered']++;
        } elseif ($r['module'] === 'techkids' && $r['verb'] === 'completed') {
            $t['projects']++;
            $techkids[] = ['title' => $r['title'] ?: report_subject_name((string) $r['object_id']), 'kind' => $r['object_type'], 'date' => $day];
        } elseif ($r['module'] === 'examprep' && $r['verb'] === 'completed' && $r['object_type'] === 'mock') {
            $mocks[] = ['exam' => strtoupper((string) ($r['exam'] ?: $r['object_id'])), 'date' => $day, 'score' => round((float) $r['score'])];
        }
    }
    // Daily (≤31 days) or weekly series of minutes.
    $series = [];
    if ($days <= 31) {
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = gmdate('Y-m-d', time() - $i * 86400);
            $series[] = [gmdate('j M', strtotime($d)), (int) round($minutesByDay[$d] ?? 0)];
        }
    } else {
        for ($w = (int) ceil($days / 7) - 1; $w >= 0; $w--) {
            $sum = 0;
            for ($i = 0; $i < 7; $i++) {
                $sum += $minutesByDay[gmdate('Y-m-d', time() - ($w * 7 + $i) * 86400)] ?? 0;
            }
            $series[] = [gmdate('j M', time() - $w * 7 * 86400), (int) round($sum)];
        }
    }
    // Streak: consecutive active days ending today or yesterday.
    $streak = 0;
    for ($i = 0; $i < 400; $i++) {
        $d = gmdate('Y-m-d', time() - $i * 86400);
        if (isset($minutesByDay[$d])) {
            $streak++;
        } elseif ($i > 0 || $streak > 0) {
            break;
        }
    }
    $subjectRows = [];
    foreach ($subjects as $code => $s) {
        $subjectRows[] = ['subject' => report_subject_name($code), 'attempts' => $s['attempts'], 'pct' => (int) round(100 * $s['correct'] / max(1, $s['attempts']))];
    }
    usort($subjectRows, fn ($a, $b) => $b['pct'] <=> $a['pct']);
    $ranked = array_values(array_filter($subjectRows, fn ($s) => $s['attempts'] >= 5));
    return [
        'totals' => ['minutes' => (int) round($t['minutes']), 'active_days' => count($minutesByDay), 'streak' => $streak,
                     'questions' => $t['questions'], 'accuracy' => $t['questions'] ? (int) round(100 * $t['correct'] / $t['questions']) : null,
                     'lessons' => $t['lessons'], 'mastered' => $t['mastered'], 'projects' => $t['projects'], 'mocks' => count($mocks)],
        'series' => $series, 'subjects' => $subjectRows,
        'strengths' => array_slice(array_column($ranked, 'subject'), 0, 2),
        'focus' => array_slice(array_reverse(array_column(array_filter($ranked, fn ($s) => $s['pct'] < 70), 'subject')), 0, 2),
        'mocks' => array_reverse($mocks), 'techkids' => array_reverse($techkids),
    ];
}

/** MindGames: games, results by title, ratings and rating trend. */
function report_mindgames(array $profile, int $days): array
{
    $games = mindgames_history($profile['id'], report_since($days));
    $titles = [];
    foreach ($games as $g) {
        $titles[$g['title']] ??= ['played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0];
        $titles[$g['title']]['played']++;
        $titles[$g['title']][(float) $g['score'] >= 1 ? 'won' : ((float) $g['score'] > 0 ? 'drawn' : 'lost')]++;
    }
    $ratings = mindgames_ratings($profile['id']);
    // Chess rating trend: walk back from the current rating through the period's rated games.
    $trend = [];
    $chess = array_values(array_filter($ratings, fn ($r) => str_starts_with($r['pool'], 'chess')));
    if ($chess !== []) {
        $rated = array_values(array_filter($games, fn ($g) => $g['title'] === 'chess' && $g['rating_delta'] !== null));
        $r = (float) $chess[0]['rating'];
        $trend[] = ['Now', round($r)];
        foreach ($rated as $g) {
            $r -= (float) $g['rating_delta'];
            $trend[] = [gmdate('j M', strtotime($g['started_at'])), round($r)];
        }
        $trend = array_reverse($trend);
    }
    $puzzles = db_one("SELECT COUNT(*) AS n, SUM(success) AS ok FROM an_learning_events WHERE subject_pseudo_id = ? AND event_time >= ?
                       AND module = 'mindgames' AND verb = 'solved'", [$profile['pseudo_id'], report_since($days)]);
    $won = array_sum(array_column($titles, 'won'));
    return ['totals' => ['games' => count($games), 'won' => $won, 'win_rate' => $games ? (int) round(100 * $won / count($games)) : null,
                         'puzzles' => (int) ($puzzles['ok'] ?? 0), 'best_rating' => $ratings ? (int) round(max(array_column($ratings, 'peak_rating'))) : null],
            'titles' => $titles, 'ratings' => $ratings, 'trend' => $trend, 'recent' => array_slice($games, 0, 8)];
}

/** Olympiad: contests, scores, ranks, awards, certificates. */
function report_olympiad(array $profile, int $days): array
{
    $results = olympiad_results($profile['id'], report_since($days));
    $pcts = [];
    foreach ($results as &$r) {
        $r['percentile'] = $r['participants'] ? (int) round(100 * (1 - ((int) $r['rank_position'] - 1) / max(1, (int) $r['participants']))) : null;
        $r['score_pct'] = (int) round(100 * (float) $r['score'] / max(1, (float) $r['max_score']));
        if ($r['percentile'] !== null) {
            $pcts[] = $r['percentile'];
        }
    }
    unset($r);
    $awardOrder = ['gold' => 5, 'silver' => 4, 'bronze' => 3, 'merit' => 2, 'participation' => 1];
    $best = null;
    foreach ($results as $r) {
        if ($r['award'] && ($best === null || $awardOrder[$r['award']] > $awardOrder[$best])) {
            $best = $r['award'];
        }
    }
    return ['totals' => ['contests' => count($results), 'best_award' => $best, 'avg_percentile' => $pcts ? (int) round(array_sum($pcts) / count($pcts)) : null,
                         'certificates' => count(array_filter(array_column($results, 'certificate_code'))),
                         'rating' => $results && $results[0]['rating_after'] !== null ? (int) round((float) $results[0]['rating_after']) : null],
            'results' => $results,
            'trend' => array_reverse(array_map(fn ($r) => [gmdate('j M', strtotime($r['starts_at'])), $r['score_pct']], $results))];
}

// --- share links ---------------------------------------------------------------------------------------------------

/** Create a read-only share link. Returns the raw token (only its hash is stored). */
function report_share_create(array $user, array $profile, string $type, int $days, int $expiresDays, string $note): string
{
    $token = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
    $expiresDays = in_array($expiresDays, [7, 30, 90], true) ? $expiresDays : 30;
    $id = uuid7();
    db_exec('INSERT INTO rpt_share_links (id, org_id, learner_id, report_type, period_days, token_hash, created_by, audience_note, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, DATE_ADD(CURRENT_TIMESTAMP(3), INTERVAL ? DAY))',
        [$id, $profile['org_id'], $profile['id'], in_array($type, REPORT_TYPES, true) ? $type : 'study',
         in_array($days, REPORT_PERIODS, true) ? $days : 30, hash('sha256', $token, true), $user['id'], mb_substr(trim($note), 0, 120) ?: null, $expiresDays]);
    audit('report.shared', 'user', $user['id'], 'learner', $profile['id'], ['type' => $type, 'expires_days' => $expiresDays], $profile['org_id']);
    return $token;
}

/** A valid share link for a token (and count the view), or null. */
function report_share_open(string $token): ?array
{
    if (!preg_match('/^[A-Za-z0-9_-]{32}$/', $token)) {
        return null;
    }
    $share = db_one('SELECT * FROM rpt_share_links WHERE token_hash = ? AND revoked_at IS NULL AND expires_at > CURRENT_TIMESTAMP(3)', [hash('sha256', $token, true)]);
    if ($share !== null) {
        db_exec('UPDATE rpt_share_links SET view_count = view_count + 1, last_viewed_at = CURRENT_TIMESTAMP(3) WHERE id = ?', [$share['id']]);
    }
    return $share;
}

/** Active share links for a learner. */
function report_shares_for(string $learnerId): array
{
    return db_all('SELECT id, report_type, period_days, audience_note, expires_at, view_count, last_viewed_at, created_at
                   FROM rpt_share_links WHERE learner_id = ? AND revoked_at IS NULL AND expires_at > CURRENT_TIMESTAMP(3) ORDER BY created_at DESC', [$learnerId]);
}

function report_share_revoke(array $user, string $shareId): bool
{
    $share = db_one('SELECT s.*, p.user_id, p.birth_year, p.birth_month, p.id AS pid, p.org_id AS porg FROM rpt_share_links s
                     JOIN prf_learner_profiles p ON p.id = s.learner_id WHERE s.id = ?', [$shareId]);
    if ($share === null || !report_can_share($user, ['id' => $share['pid'], 'user_id' => $share['user_id'], 'birth_year' => $share['birth_year'], 'birth_month' => $share['birth_month']])) {
        return false;
    }
    db_exec('UPDATE rpt_share_links SET revoked_at = CURRENT_TIMESTAMP(3) WHERE id = ?', [$shareId]);
    audit('report.share_revoked', 'user', $user['id'], 'learner', $share['pid'], [], $share['porg']);
    return true;
}

/** The active learner profile behind an open share link. */
function report_share_profile(array $share): ?array
{
    return db_one("SELECT * FROM prf_learner_profiles WHERE id = ? AND status = 'active'", [$share['learner_id']]);
}

// --- Nightly summaries (scripts/analytics-nightly.php, step 1.4) ----------------------------------------------------

/**
 * Rebuild an_daily_learner_activity for Lagos dates $from..$to (inclusive, Y-m-d) from an_learning_events: minutes,
 * events, questions and correct answers per learner, day and module. Re-running a day replaces its rows. Returns rows written.
 */
function analytics_daily_build(string $from, string $to): int
{
    $tz = new DateTimeZone('Africa/Lagos');
    $start = (new DateTimeImmutable($from, $tz))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $end = (new DateTimeImmutable($to, $tz))->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    return db_tx(function () use ($from, $to, $start, $end): int {
        db_exec('DELETE FROM an_daily_learner_activity WHERE activity_date BETWEEN ? AND ?', [$from, $to]);
        return db_exec("INSERT INTO an_daily_learner_activity (activity_date, subject_pseudo_id, org_id, module, minutes, events, questions, correct)
                        SELECT DATE(CONVERT_TZ(event_time, '+00:00', '+01:00')), subject_pseudo_id, MIN(org_id), module,
                               ROUND(COALESCE(SUM(duration_ms), 0) / 60000), COUNT(*),
                               SUM(object_type = 'item'), SUM(object_type = 'item' AND success = 1)
                        FROM an_learning_events WHERE event_time >= ? AND event_time < ?
                        GROUP BY DATE(CONVERT_TZ(event_time, '+00:00', '+01:00')), subject_pseudo_id, module", [$start, $end]);
    });
}

/**
 * Rebuild an_item_stats from every StudyMate answer: attempts, share right, and the point-biserial discrimination
 * (does getting this question right go with doing well overall?). Questions answered 20+ times that almost everyone
 * gets right or wrong (outside 10–95%) or that discriminate negatively are flagged for review. Returns questions written.
 */
function analytics_item_stats(): int
{
    $rows = db_all('SELECT a.item_ref, COUNT(*) AS n, SUM(a.is_correct) AS c,
                           AVG(CASE WHEN a.is_correct = 1 THEN l.acc END) AS acc_right, AVG(CASE WHEN a.is_correct = 0 THEN l.acc END) AS acc_wrong,
                           STDDEV_POP(l.acc) AS sd
                    FROM sm_attempts a
                    JOIN (SELECT learner_id, AVG(is_correct) AS acc FROM sm_attempts GROUP BY learner_id) l ON l.learner_id = a.learner_id
                    GROUP BY a.item_ref');
    foreach ($rows as $r) {
        $n = (int) $r['n'];
        $p = $n ? (int) $r['c'] / $n : null;
        $disc = ($p !== null && $p > 0 && $p < 1 && (float) $r['sd'] > 0 && $r['acc_right'] !== null && $r['acc_wrong'] !== null)
            ? (((float) $r['acc_right'] - (float) $r['acc_wrong']) / (float) $r['sd']) * sqrt($p * (1 - $p)) : null;
        $flag = $n >= 20 && ($p < 0.10 || $p > 0.95 || ($disc !== null && $disc < 0));
        db_exec('INSERT INTO an_item_stats (item_ref, attempts, correct, p_correct, discrimination, flagged) VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE attempts = VALUES(attempts), correct = VALUES(correct), p_correct = VALUES(p_correct),
                 discrimination = VALUES(discrimination), flagged = VALUES(flagged)',
            [$r['item_ref'], $n, (int) $r['c'], $p === null ? null : round($p, 4), $disc === null ? null : round($disc, 4), (int) $flag]);
    }
    return count($rows);
}

/**
 * Update gm_streaks from the daily summary: consecutive Lagos days with any activity, ending today or yesterday,
 * and the longest run ever kept. Returns learners updated.
 */
function analytics_streaks(?string $today = null): int
{
    $today ??= (new DateTimeImmutable('now', new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
    $n = 0;
    foreach (db_all("SELECT p.id, p.pseudo_id, s.longest_days FROM prf_learner_profiles p LEFT JOIN gm_streaks s ON s.learner_id = p.id WHERE p.status = 'active'") as $p) {
        $days = array_column(db_all('SELECT DISTINCT activity_date FROM an_daily_learner_activity WHERE subject_pseudo_id = ? AND activity_date <= ?
                                     ORDER BY activity_date DESC LIMIT 400', [$p['pseudo_id'], $today]), 'activity_date');
        if ($days === [] && $p['longest_days'] === null) {
            continue;
        }
        $run = 0;
        $expect = new DateTimeImmutable($today);
        if ($days !== [] && $days[0] !== $today) {
            $expect = $expect->modify('-1 day');   // a streak survives until the end of the next day
        }
        foreach ($days as $d) {
            if ($d !== $expect->format('Y-m-d')) {
                break;
            }
            $run++;
            $expect = $expect->modify('-1 day');
        }
        db_exec('INSERT INTO gm_streaks (learner_id, current_days, longest_days, last_active_on) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE current_days = VALUES(current_days), longest_days = GREATEST(longest_days, VALUES(longest_days)), last_active_on = VALUES(last_active_on)',
            [$p['id'], $run, max($run, (int) $p['longest_days']), $days[0] ?? null]);
        $n++;
    }
    return $n;
}
