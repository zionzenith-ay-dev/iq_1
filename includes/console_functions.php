<?php
/**
 * IQSkool — staff consoles that read across modules (PL-071): the game manager (puzzles, quests, word lists, leagues,
 * tournaments, Olympiad seasons and contests, fair-play flags, ratings), the sponsor (funded seats, prizes, aggregated
 * impact) and safeguarding moderation (EdNet posts, AI tutor safety events). Learners only ever appear by their public
 * name (first name and initial) or as counts; sponsor impact shows aggregates and hides counts under 5.
 */
declare(strict_types=1);

const CONSOLE_MIN_COUNT = 5;   // sponsor impact: smaller counts show as "fewer than 5"

// --- Game manager --------------------------------------------------------------------------------------------------

/** Headline numbers for the game manager home. */
function gmc_overview(): array
{
    $one = fn (string $sql, array $p = []): int => (int) (db_one($sql, $p)['n'] ?? 0);
    return [
        'puzzles' => $one('SELECT COUNT(*) AS n FROM mg_puzzles WHERE active = 1'),
        'live' => $one("SELECT COUNT(*) AS n FROM ol_contests WHERE status = 'live'"),
        'flags' => $one('SELECT COUNT(*) AS n FROM ol_integrity_flags WHERE outcome IS NULL'),
        'players' => $one('SELECT COUNT(DISTINCT learner_id) AS n FROM mg_ratings'),
        'leagues' => $one('SELECT COUNT(*) AS n FROM gm_leagues WHERE closed_at IS NULL'),
        'games_week' => $one('SELECT COUNT(*) AS n FROM mg_games WHERE created_at >= ?', [gmdate('Y-m-d H:i:s', time() - 7 * 86400)]),
    ];
}

/** Puzzles with how many learners tried and solved each. */
function gmc_puzzles(): array
{
    return db_all('SELECT p.*, COUNT(a.learner_id) AS tried, SUM(a.solved_at IS NOT NULL) AS solved
                   FROM mg_puzzles p LEFT JOIN mg_puzzle_attempts a ON a.puzzle_code = p.code GROUP BY p.code ORDER BY p.sort_order, p.code');
}

/** Switch a puzzle on or off (game manager). */
function gmc_puzzle_toggle(array $user, string $code): bool
{
    $n = db_exec('UPDATE mg_puzzles SET active = 1 - active WHERE code = ?', [$code]);
    if ($n > 0) {
        audit('games.puzzle_toggled', 'staff', $user['id'], 'puzzle', $code);
    }
    return $n > 0;
}

/** Plays per quest level: level_code => [players, avg_stars, completed]. */
function gmc_quest_stats(): array
{
    $out = [];
    foreach (db_all('SELECT level_code, COUNT(*) AS players, AVG(stars) AS stars, SUM(completed_at IS NOT NULL) AS done FROM mg_quest_progress GROUP BY level_code') as $r) {
        $out[$r['level_code']] = ['players' => (int) $r['players'], 'stars' => round((float) $r['stars'], 1), 'done' => (int) $r['done']];
    }
    return $out;
}

/** The game word list: total, words by length, a sample per length, and reviewed per-band lists in the database. */
function gmc_words(): array
{
    $words = array_keys(wt_words());
    $byLen = [];
    foreach ($words as $w) {
        $byLen[strlen($w)][] = $w;
    }
    ksort($byLen);
    $bands = array_column(db_all('SELECT band, COUNT(*) AS n FROM mg_word_lists WHERE active = 1 GROUP BY band'), 'n', 'band');
    return ['total' => count($words), 'by_len' => array_map('count', $byLen), 'sample' => array_map(fn ($l) => array_slice($l, 0, 8), $byLen), 'bands' => $bands];
}

/** Weekly leagues, newest first, with members and promotions. */
function gmc_leagues(): array
{
    return db_all("SELECT l.*, COUNT(m.learner_id) AS members, SUM(m.outcome = 'promoted') AS promoted, SUM(m.outcome = 'relegated') AS relegated
                   FROM gm_leagues l LEFT JOIN gm_league_members m ON m.league_id = l.id GROUP BY l.id ORDER BY l.week DESC, l.band, l.tier LIMIT 60");
}

/** Tournaments, newest first, with entries and the best score. */
function gmc_tournaments(): array
{
    return db_all('SELECT t.*, COUNT(e.learner_id) AS entries, SUM(e.submitted_at IS NOT NULL) AS finished, MAX(e.score) AS best
                   FROM mg_tournaments t LEFT JOIN mg_tournament_entries e ON e.tournament_id = t.id GROUP BY t.id ORDER BY t.starts_at DESC LIMIT 60');
}

/** Olympiad seasons with their contests (calendar order). Contests without a season are listed under ''. */
function gmc_seasons(): array
{
    $seasons = db_all('SELECT * FROM ol_seasons ORDER BY starts_on DESC LIMIT 20');
    $contests = [];
    foreach (gmc_contests() as $c) {
        $contests[(string) $c['season_id']][] = $c;
    }
    return ['seasons' => $seasons, 'contests' => $contests];
}

/** Contests with registrations, judges and open flags. */
function gmc_contests(): array
{
    return db_all('SELECT c.id, c.season_id, c.name, c.slug, c.kind, c.subject, c.division, c.status, c.starts_at, c.ends_at, c.max_score,
                          (SELECT COUNT(*) FROM ol_registrations r WHERE r.contest_id = c.id) AS registered,
                          (SELECT COUNT(*) FROM ol_judges j WHERE j.contest_id = c.id) AS judges,
                          (SELECT COUNT(*) FROM ol_integrity_flags f WHERE f.contest_id = c.id AND f.outcome IS NULL) AS flags
                   FROM ol_contests c ORDER BY c.starts_at DESC LIMIT 100');
}

/** Fair-play flags: open first, then the latest decisions. Learners by public name only. */
function gmc_flags(string $view = 'open', int $limit = 50): array
{
    $where = $view === 'decided' ? 'f.outcome IS NOT NULL' : 'f.outcome IS NULL';
    return array_map(fn ($r) => $r + ['public_name' => ol_public_name((string) $r['learner_name'])],
        db_all("SELECT f.id, f.contest_id, f.`signal`, f.severity, f.details, f.outcome, f.created_at, f.updated_at, c.name AS contest, p.display_name AS learner_name
                FROM ol_integrity_flags f JOIN ol_contests c ON c.id = f.contest_id LEFT JOIN prf_learner_profiles p ON p.id = f.learner_id
                WHERE $where ORDER BY f.severity DESC, f.created_at DESC LIMIT " . max(1, min(200, $limit))));   // sql: fixed fragment ($where is one of two constants, limit is an int)
}

/** Flag counts by outcome (open = null). */
function gmc_flag_counts(): array
{
    return array_column(db_all("SELECT COALESCE(outcome, 'open') AS o, COUNT(*) AS n FROM ol_integrity_flags GROUP BY COALESCE(outcome, 'open')"), 'n', 'o');
}

/** Ratings by pool: players, average, and the top ten by public name. */
function gmc_ratings(): array
{
    $out = [];
    foreach (db_all('SELECT pool, COUNT(*) AS players, AVG(rating) AS avg_rating, MAX(peak_rating) AS peak, SUM(games) AS games FROM mg_ratings GROUP BY pool ORDER BY pool') as $p) {
        $top = db_all('SELECT r.rating, r.games, p.display_name FROM mg_ratings r JOIN prf_learner_profiles p ON p.id = r.learner_id WHERE r.pool = ? ORDER BY r.rating DESC LIMIT 10', [$p['pool']]);
        $out[$p['pool']] = $p + ['top' => array_map(fn ($r) => ['name' => ol_public_name((string) $r['display_name']), 'rating' => (int) round((float) $r['rating']), 'games' => (int) $r['games']], $top)];
    }
    return $out;
}

// --- Sponsor -------------------------------------------------------------------------------------------------------

/** The sponsor organisation this user manages or views, or null. */
function sponsor_for_user(array $user): ?array
{
    return db_one('SELECT s.*, m.role AS member_role, se.name AS season_name FROM ol_sponsor_members m JOIN ol_sponsors s ON s.id = m.sponsor_id
                   LEFT JOIN ol_seasons se ON se.id = s.season_id WHERE m.user_id = ? ORDER BY s.created_at LIMIT 1', [$user['id']]);
}

/** Seats a sponsor funds, by school or club. */
function sponsor_seats(string $sponsorId): array
{
    return db_all('SELECT x.*, o.name AS org_name, o.type AS org_kind FROM ol_sponsor_seats x JOIN org_organizations o ON o.id = x.org_id WHERE x.sponsor_id = ? ORDER BY x.starts_on DESC, o.name', [$sponsorId]);
}

/** Prizes a sponsor gives, by contest. */
function sponsor_prizes(string $sponsorId): array
{
    return db_all('SELECT p.*, c.name AS contest, c.status AS contest_status, c.starts_at FROM ol_prizes p JOIN ol_contests c ON c.id = p.contest_id WHERE p.sponsor_id = ? ORDER BY c.starts_at DESC, p.value_minor DESC', [$sponsorId]);
}

/** Show a count, or "fewer than 5" for small numbers (so no child can be singled out). */
function sponsor_count(int $n): string
{
    return $n > 0 && $n < CONSOLE_MIN_COUNT ? t('console.fewer_than', ['n' => CONSOLE_MIN_COUNT]) : number_format($n);
}

/** Aggregated impact in the schools a sponsor funds: learners, lessons read, topics mastered, Olympiad entries. No child data. */
function sponsor_impact(string $sponsorId): array
{
    $seats = sponsor_seats($sponsorId);
    $orgs = array_values(array_unique(array_column($seats, 'org_id')));
    $base = ['orgs' => count($orgs), 'seats' => array_sum(array_column($seats, 'seats')), 'used' => array_sum(array_column($seats, 'seats_used')),
             'learners' => 0, 'lessons' => 0, 'mastered' => 0, 'entries' => 0, 'prizes' => 0, 'prize_value' => 0, 'by_org' => []];
    $prizes = sponsor_prizes($sponsorId);
    $base['prizes'] = count($prizes);
    $base['prize_value'] = array_sum(array_column($prizes, 'value_minor'));
    if ($orgs === []) {
        return $base;
    }
    $in = implode(',', array_fill(0, count($orgs), '?'));
    foreach (db_all("SELECT p.org_id, COUNT(DISTINCT p.id) AS learners,
                            (SELECT COUNT(*) FROM sm_topic_progress s JOIN prf_learner_profiles q ON q.id = s.learner_id WHERE q.org_id = p.org_id AND s.lesson_done_at IS NOT NULL) AS lessons,
                            (SELECT COUNT(*) FROM sm_topic_progress s JOIN prf_learner_profiles q ON q.id = s.learner_id WHERE q.org_id = p.org_id AND s.mastered_at IS NOT NULL) AS mastered,
                            (SELECT COUNT(*) FROM ol_registrations r WHERE r.org_id = p.org_id OR r.school_org_id = p.org_id) AS entries
                     FROM prf_learner_profiles p WHERE p.org_id IN ($in) GROUP BY p.org_id", $orgs) as $r) {   // sql: fixed fragment ($in is placeholders)
        $base['by_org'][$r['org_id']] = array_map('intval', $r);
        foreach (['learners', 'lessons', 'mastered', 'entries'] as $k) {
            $base[$k] += (int) $r[$k];
        }
    }
    return $base;
}

// --- Safeguarding: moderation and AI review ------------------------------------------------------------------------

/** Moderation queue items with the post text, community and author. */
function sg_moderation_items(string $status = 'pending', int $limit = 50): array
{
    $status = in_array($status, ['pending', 'approved', 'removed'], true) ? $status : 'pending';
    // PL-080: Study Forum posts (My Studybox) join the same queue; the community shows as "Study Forum · <category>".
    return db_all('SELECT q.*, COALESCE(p.body, f.body) AS body, COALESCE(p.created_at, f.created_at) AS posted_at,
                          COALESCE(c.name, CONCAT(\'Study Forum · \', f.level_code)) AS community, COALESCE(u.display_name, SUBSTRING_INDEX(lp.display_name, \' \', 1)) AS author
                   FROM sg_moderation_queue q LEFT JOIN en_posts p ON p.id = q.content_id AND q.content_type = \'ednet_post\'
                   LEFT JOIN en_communities c ON c.id = p.community_id LEFT JOIN acc_users u ON u.id = p.author_id
                   LEFT JOIN sm_forum_posts f ON f.id = q.content_id AND q.content_type = \'study_forum\' LEFT JOIN prf_learner_profiles lp ON lp.id = f.learner_id
                   WHERE q.status = ? ORDER BY q.classifier_score DESC, q.created_at LIMIT ' . max(1, min(200, $limit)), [$status]);   // sql: fixed fragment (limit is an int)
}

/** Queue counts by status. */
function sg_moderation_counts(): array
{
    return array_column(db_all('SELECT status, COUNT(*) AS n FROM sg_moderation_queue GROUP BY status'), 'n', 'status');
}

/** Approve or remove a queued item; an EdNet post follows the decision. */
function sg_moderation_decide(array $staff, string $id, string $decision): bool
{
    if (!in_array($decision, ['approved', 'removed'], true)) {
        return false;
    }
    $q = db_one("SELECT * FROM sg_moderation_queue WHERE id = ? AND status = 'pending'", [$id]);
    if ($q === null) {
        return false;
    }
    db_tx(function () use ($q, $decision, $staff): void {
        db_exec('UPDATE sg_moderation_queue SET status = ?, reviewed_by = ? WHERE id = ?', [$decision, $staff['id'], $q['id']]);
        if ($q['content_type'] === 'ednet_post') {
            db_exec('UPDATE en_posts SET moderation = ? WHERE id = ?', [$decision, $q['content_id']]);
        }
        if ($q['content_type'] === 'study_forum') {
            sb_forum_moderate((string) $q['content_id'], $decision === 'approved');
        }
    });
    audit('safeguarding.moderation_' . $decision, 'staff', $staff['id'], (string) $q['content_type'], (string) $q['content_id'], ['reason' => $q['reason']]);
    return true;
}

/** AI tutor safety events, newest first, with the conversation's feature and topic (pseudonymous: no learner names). */
function sg_ai_events(int $limit = 50): array
{
    return db_all('SELECT e.*, c.feature, c.context_ref, c.subject_pseudo_id FROM ai_safety_events e JOIN ai_conversations c ON c.id = e.conversation_id
                   ORDER BY e.created_at DESC LIMIT ' . max(1, min(200, $limit)));   // sql: fixed fragment (limit is an int)
}

/** Safety events by category and action for the last 30 days. */
function sg_ai_summary(): array
{
    return db_all('SELECT category, action, COUNT(*) AS n FROM ai_safety_events WHERE created_at >= ? GROUP BY category, action ORDER BY n DESC', [gmdate('Y-m-d H:i:s', time() - 30 * 86400)]);
}

/** Thumbs-down feedback on helper answers (model feedback), newest first. */
function sg_ai_feedback(int $limit = 30): array
{
    return db_all('SELECT f.*, m.body, c.feature FROM ai_feedback f JOIN ai_messages m ON m.id = f.message_id JOIN ai_conversations c ON c.id = f.conversation_id
                   ORDER BY f.created_at DESC LIMIT ' . max(1, min(100, $limit)));   // sql: fixed fragment (limit is an int)
}

/** One flagged conversation's messages for review (already scrubbed of personal details when stored). */
function sg_ai_conversation(string $id): ?array
{
    $c = db_one('SELECT * FROM ai_conversations WHERE id = ?', [$id]);
    return $c === null ? null : $c + ['messages' => ai_messages($id), 'events' => db_all('SELECT * FROM ai_safety_events WHERE conversation_id = ? ORDER BY created_at', [$id])];
}

/** A label from a copy list, or the value made readable ("contains_link" → "Contains link") when the list has no entry. */
function console_label(string $listKey, string $value): string
{
    $l = t_list($listKey);
    return isset($l[$value]) && is_string($l[$value]) ? $l[$value] : ucfirst(strtolower(str_replace(['_', ':', '-'], ' ', $value)));
}
