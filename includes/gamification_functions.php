<?php
/**
 * IQSkool — rewards for learners: XP from learning activity, levels and badges (step 1.4).
 * XP is worked out from an_learning_events: gm_sync_xp() writes one gm_xp_ledger row per new event (the event ID is
 * unique), so awards are idempotent and past activity counts too. Badges (gm_badges, seeded) are earned once when a
 * metric reaches its threshold. Coins, leagues and streak freezes come with MindGames leagues (step 2.2).
 * Spec: docs/DATABASE.md §5.12 · docs/safeguarding-and-child-safety.md SG-05 (no public leaderboards for young bands)
 */
declare(strict_types=1);

/** XP per learning event: "module.verb.object" => XP. Attempted items earn XP only when right. */
const GM_XP_RULES = [
    'studymate.completed.lesson' => 10, 'studymate.attempted.item' => 2, 'studymate.mastered.topic' => 50, 'studymate.mastered.skill' => 50,
    'studymate.completed.review' => 15, 'studymate.completed.diagnostic' => 20,
    'techkids.passed.module' => 30, 'techkids.completed.course' => 150, 'techkids.completed.lab' => 15, 'techkids.completed.project' => 60,
    'examprep.completed.mock' => 40, 'examprep.completed.tutoring' => 20, 'mindgames.solved.puzzle' => 5, 'mindgames.completed.quest' => 10,
    'mindgames.finished.game' => 10, 'studymate.completed.assignment' => 25, 'techkids.completed.assignment' => 25,
];
/** XP needed to reach each level (level 1 starts at 0). */
const GM_LEVELS = [0, 100, 250, 500, 850, 1300, 1900, 2650, 3600, 4800, 6300, 8100, 10200, 12600, 15400];

/** XP for one event (0 when the rule gives none or an item was answered wrong). */
function gm_xp_for(string $module, string $verb, string $object, ?bool $success): int
{
    $xp = GM_XP_RULES["$module.$verb.$object"] ?? 0;
    return $verb === 'attempted' && $success !== true ? 0 : $xp;
}

/** Level, XP into the level and XP for the next one. */
function gm_level(int $xp): array
{
    $level = 1;
    foreach (GM_LEVELS as $i => $need) {
        if ($xp >= $need) {
            $level = $i + 1;
        }
    }
    $from = GM_LEVELS[$level - 1];
    $to = GM_LEVELS[$level] ?? null;
    return ['level' => $level, 'xp' => $xp, 'from' => $from, 'to' => $to, 'pct' => $to === null ? 100 : (int) floor(100 * ($xp - $from) / ($to - $from))];
}

/** Write XP for the learner's events that have none yet. Returns the XP added. */
function gm_sync_xp(array $profile): int
{
    $added = 0;
    $rows = db_all('SELECT e.id, e.module, e.verb, e.object_type, e.success FROM an_learning_events e LEFT JOIN gm_xp_ledger x ON x.source_event_id = e.id
                    WHERE e.subject_pseudo_id = ? AND x.id IS NULL ORDER BY e.event_time LIMIT 5000', [$profile['pseudo_id']]);
    foreach ($rows as $r) {
        $xp = gm_xp_for($r['module'], $r['verb'], $r['object_type'], $r['success'] === null ? null : (bool) $r['success']);
        if ($xp <= 0) {
            continue;
        }
        $added += db_exec('INSERT IGNORE INTO gm_xp_ledger (id, org_id, learner_id, amount, reason, source_event_id) VALUES (?, ?, ?, ?, ?, ?)',
            [uuid7(), $profile['org_id'], $profile['id'], $xp, substr($r['module'] . '.' . $r['verb'] . '.' . $r['object_type'], 0, 40), $r['id']]) > 0 ? $xp : 0;
    }
    return $added;
}

function gm_total_xp(string $learnerId): int
{
    return (int) (db_one('SELECT COALESCE(SUM(amount), 0) AS n FROM gm_xp_ledger WHERE learner_id = ?', [$learnerId])['n'] ?? 0);
}

/** XP earned in the last 7 days and by reason (for the rewards page). */
function gm_xp_breakdown(string $learnerId): array
{
    return db_all('SELECT reason, SUM(amount) AS xp, COUNT(*) AS n FROM gm_xp_ledger WHERE learner_id = ? GROUP BY reason ORDER BY xp DESC', [$learnerId]);
}

function gm_xp_week(string $learnerId): int
{
    return (int) (db_one('SELECT COALESCE(SUM(amount), 0) AS n FROM gm_xp_ledger WHERE learner_id = ? AND created_at >= DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 7 DAY)', [$learnerId])['n'] ?? 0);
}

/** The numbers badges are measured on. */
function gm_metrics(array $profile): array
{
    $count = fn (string $module, string $verb, string $object): int => (int) (db_one('SELECT COUNT(DISTINCT object_id) AS n FROM an_learning_events WHERE subject_pseudo_id = ? AND module = ? AND verb = ? AND object_type = ?',
        [$profile['pseudo_id'], $module, $verb, $object])['n'] ?? 0);
    $events = fn (string $module, string $verb, string $object): int => (int) (db_one('SELECT COUNT(*) AS n FROM an_learning_events WHERE subject_pseudo_id = ? AND module = ? AND verb = ? AND object_type = ?',
        [$profile['pseudo_id'], $module, $verb, $object])['n'] ?? 0);
    return [
        'lessons' => $count('studymate', 'completed', 'lesson'),
        'mastered' => $count('studymate', 'mastered', 'topic') + $count('studymate', 'mastered', 'skill'),
        'reviews' => $events('studymate', 'completed', 'review'),
        'diagnostics' => $events('studymate', 'completed', 'diagnostic'),
        'modules' => $count('techkids', 'passed', 'module'),
        'courses' => $count('techkids', 'completed', 'course'),
        'streak' => (int) report_study($profile, 60)['totals']['streak'],
        'xp' => gm_total_xp($profile['id']),
        'assignments' => (int) (db_one('SELECT COUNT(*) AS n FROM cls_assignment_results WHERE learner_id = ? AND completed_at IS NOT NULL', [$profile['id']])['n'] ?? 0),
    ];
}

/**
 * Sync XP, award any badges now reached, and return the learner's rewards.
 * @return array{level:array, week:int, badges:list<array>, earned:int, new:list<string>, breakdown:list<array>}
 */
function gm_rewards(array $profile): array
{
    gm_sync_xp($profile);
    $m = gm_metrics($profile);
    $have = array_column(db_all('SELECT badge_code, awarded_at FROM gm_learner_badges WHERE learner_id = ?', [$profile['id']]), 'awarded_at', 'badge_code');
    $badges = [];
    $new = [];
    foreach (db_all('SELECT * FROM gm_badges WHERE active = 1 ORDER BY sort_order') as $b) {
        $value = $m[$b['metric']] ?? 0;
        if (!isset($have[$b['code']]) && $value >= (int) $b['threshold']) {
            db_exec('INSERT IGNORE INTO gm_learner_badges (learner_id, badge_code, org_id) VALUES (?, ?, ?)', [$profile['id'], $b['code'], $profile['org_id']]);
            $have[$b['code']] = gmdate('Y-m-d H:i:s');
            $new[] = $b['name'];
            notify_in_app('learner', (string) $profile['id'], 'rewards', t('account.n_badge', ['badge' => $b['name']]), '', '/learn/rewards', 'badge:' . $b['code']);
        }
        $badges[] = $b + ['earned_at' => $have[$b['code']] ?? null, 'value' => min($value, (int) $b['threshold'])];
    }
    return ['level' => gm_level($m['xp']), 'week' => gm_xp_week($profile['id']), 'badges' => $badges,
            'earned' => count(array_filter($badges, fn ($b) => $b['earned_at'] !== null)), 'new' => $new, 'breakdown' => gm_xp_breakdown($profile['id'])];
}

// --- weekly leagues (SG-05: 5–7 private, 8–11 class only, 12+ leagues) ---------------------------------------------

const GM_LEAGUE_SIZE = 30;
const GM_LEAGUE_TIERS = [1 => 'Bronze', 2 => 'Silver', 3 => 'Gold', 4 => 'Diamond'];
const GM_LEAGUE_MOVE = 5;   // how many move up or down at most when a week closes

/** ISO week code for a time, e.g. 2026-W47. */
function gm_week(?int $ts = null): string
{
    return gmdate('o-\WW', $ts ?? time());
}

/** [start, end) of an ISO week in UTC 'Y-m-d H:i:s'. */
function gm_week_bounds(string $week): array
{
    [$y, $w] = [(int) substr($week, 0, 4), (int) substr($week, 6, 2)];
    $start = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->setISODate($y, $w, 1)->setTime(0, 0);
    return [$start->format('Y-m-d H:i:s'), $start->modify('+7 days')->format('Y-m-d H:i:s')];
}

/** What a learner sees on the leagues page for their band: private, class or league. */
function gm_league_mode(?string $band): string
{
    return match ($band) {
        'teen', 'senior' => 'league', 'junior' => 'class', default => 'private'
    };
}

function gm_xp_in(string $learnerId, string $week): int
{
    [$a, $b] = gm_week_bounds($week);
    return (int) (db_one('SELECT COALESCE(SUM(amount), 0) AS n FROM gm_xp_ledger WHERE learner_id = ? AND created_at >= ? AND created_at < ?', [$learnerId, $a, $b])['n'] ?? 0);
}

/** The tier a learner plays in this week: from their last league's outcome (Bronze to start). */
function gm_league_tier(string $learnerId): int
{
    $last = db_one('SELECT l.tier, m.outcome FROM gm_league_members m JOIN gm_leagues l ON l.id = m.league_id WHERE m.learner_id = ? AND l.closed_at IS NOT NULL ORDER BY m.week DESC LIMIT 1', [$learnerId]);
    if ($last === null) {
        return 1;
    }
    return max(1, min(4, (int) $last['tier'] + match ($last['outcome']) {
        'promoted' => 1, 'relegated' => -1, default => 0
    }));
}

/** Settle every league from past weeks: final XP and rank, then promotion and relegation. Returns leagues closed. */
function gm_league_close_due(): int
{
    $n = 0;
    foreach (db_all('SELECT id, week, tier FROM gm_leagues WHERE closed_at IS NULL AND week < ?', [gm_week()]) as $l) {
        $members = db_all('SELECT learner_id FROM gm_league_members WHERE league_id = ?', [$l['id']]);
        $rows = array_map(fn ($m) => ['id' => $m['learner_id'], 'xp' => gm_xp_in((string) $m['learner_id'], (string) $l['week'])], $members);
        usort($rows, fn ($a, $b) => $b['xp'] <=> $a['xp']);
        $count = count($rows);
        $move = min(GM_LEAGUE_MOVE, intdiv($count, 5));
        db_tx(function () use ($rows, $l, $count, $move): void {
            foreach ($rows as $i => $r) {
                $outcome = 'stayed';
                if ($i < $move && (int) $l['tier'] < 4 && $r['xp'] > 0) {
                    $outcome = 'promoted';
                } elseif ($i >= $count - $move && (int) $l['tier'] > 1) {
                    $outcome = 'relegated';
                }
                db_exec('UPDATE gm_league_members SET final_xp = ?, final_rank = ?, outcome = ? WHERE league_id = ? AND learner_id = ?', [$r['xp'], $i + 1, $outcome, $l['id'], $r['id']]);
            }
            db_exec('UPDATE gm_leagues SET closed_at = UTC_TIMESTAMP(3) WHERE id = ?', [$l['id']]);
        });
        $n++;
    }
    return $n;
}

/** Put a 12+ learner in this week's league (same band and tier, up to 30 per league). Returns the league ID or null. */
function gm_league_join(array $profile): ?string
{
    if (gm_league_mode($profile['band'] ?? null) !== 'league') {
        return null;
    }
    $week = gm_week();
    $have = db_one('SELECT league_id FROM gm_league_members WHERE learner_id = ? AND week = ?', [$profile['id'], $week]);
    if ($have !== null) {
        return (string) $have['league_id'];
    }
    gm_league_close_due();
    $tier = gm_league_tier((string) $profile['id']);
    return db_tx(function () use ($profile, $week, $tier): string {
        $open = db_one('SELECT l.id FROM gm_leagues l WHERE l.week = ? AND l.band = ? AND l.tier = ? AND (SELECT COUNT(*) FROM gm_league_members m WHERE m.league_id = l.id) < ? ORDER BY l.created_at LIMIT 1 FOR UPDATE',
            [$week, $profile['band'], $tier, GM_LEAGUE_SIZE]);
        $id = $open['id'] ?? null;
        if ($id === null) {
            $id = uuid7();
            db_exec('INSERT INTO gm_leagues (id, week, band, tier) VALUES (?, ?, ?, ?)', [$id, $week, $profile['band'], $tier]);
        }
        db_exec('INSERT IGNORE INTO gm_league_members (league_id, learner_id, week, org_id) VALUES (?, ?, ?, ?)', [$id, $profile['id'], $week, $profile['org_id']]);
        return (string) $id;
    });
}

/**
 * The leagues page for a learner. league: their league table this week (first names only), with promotion and
 * relegation zones; class: their classmates this week; private: their own weekly XP for the last four weeks.
 */
function gm_league_view(array $profile): array
{
    $mode = gm_league_mode($profile['band'] ?? null);
    $week = gm_week();
    if ($mode === 'league') {
        $leagueId = gm_league_join($profile);
        $league = db_one('SELECT * FROM gm_leagues WHERE id = ?', [$leagueId]);
        $rows = [];
        foreach (db_all('SELECT m.learner_id, p.display_name FROM gm_league_members m JOIN prf_learner_profiles p ON p.id = m.learner_id WHERE m.league_id = ?', [$leagueId]) as $m) {
            $rows[] = ['name' => $m['display_name'], 'xp' => gm_xp_in((string) $m['learner_id'], $week), 'me' => $m['learner_id'] === $profile['id']];
        }
        usort($rows, fn ($a, $b) => $b['xp'] <=> $a['xp'] ?: strcmp($a['name'], $b['name']));
        $move = min(GM_LEAGUE_MOVE, intdiv(count($rows), 5));
        $last = db_one('SELECT m.final_rank, m.outcome, l.tier FROM gm_league_members m JOIN gm_leagues l ON l.id = m.league_id WHERE m.learner_id = ? AND l.closed_at IS NOT NULL ORDER BY m.week DESC LIMIT 1', [$profile['id']]);
        return ['mode' => 'league', 'week' => $week, 'tier' => (int) $league['tier'], 'rows' => $rows, 'promote' => (int) $league['tier'] < 4 ? $move : 0,
                'relegate' => (int) $league['tier'] > 1 ? $move : 0, 'last' => $last, 'ends' => gm_week_bounds($week)[1]];
    }
    if ($mode === 'class') {
        $class = db_one("SELECT c.id, c.name FROM cls_class_members m JOIN cls_classes c ON c.id = m.class_id WHERE m.member_type = 'learner' AND m.member_id = ? AND c.status = 'active' ORDER BY c.created_at LIMIT 1", [$profile['id']]);
        if ($class !== null) {
            $rows = [];
            foreach (db_all("SELECT p.id, p.display_name FROM cls_class_members m JOIN prf_learner_profiles p ON p.id = m.member_id WHERE m.class_id = ? AND m.member_type = 'learner'", [$class['id']]) as $p) {
                $rows[] = ['name' => $p['display_name'], 'xp' => gm_xp_in((string) $p['id'], $week), 'me' => $p['id'] === $profile['id']];
            }
            usort($rows, fn ($a, $b) => $b['xp'] <=> $a['xp'] ?: strcmp($a['name'], $b['name']));
            return ['mode' => 'class', 'week' => $week, 'class' => $class['name'], 'rows' => $rows, 'ends' => gm_week_bounds($week)[1]];
        }
    }
    $weeks = [];
    for ($i = 0; $i < 4; $i++) {
        $w = gm_week(time() - $i * 7 * 86400);
        $weeks[] = ['week' => $w, 'xp' => gm_xp_in((string) $profile['id'], $w)];
    }
    return ['mode' => 'private', 'week' => $week, 'weeks' => $weeks, 'ends' => gm_week_bounds($week)[1]];
}
