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
