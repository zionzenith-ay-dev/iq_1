<?php
/**
 * IQSkool — MindGames data (step 2.2). Built so far: read functions for reports (games, results, ratings).
 * Still to build in 2.2: game play, Glicko-2 updates, puzzles, tournaments, matchmaking.
 * Spec: docs/ARCHITECTURE.md §8.5 · docs/DATABASE.md §5.10
 */
declare(strict_types=1);

/** Display names for game titles. */
function mindgames_titles(): array
{
    return ['chess' => 'Chess', 'qmaths' => 'Q-Maths Quest', 'qcode' => 'Q-Code Quest', 'words' => 'Word tiles', 'qlang' => 'Q-Lang'];
}

/** Games the learner finished since $since (UTC), newest first. score: 1 win, 0.5 draw, 0 loss. */
function mindgames_history(string $learnerId, string $since): array
{
    return db_all('SELECT g.id, g.title, g.mode, g.started_at, g.finished_at, p.score, p.rating_delta,
                          (SELECT COALESCE(o.ai_level, -1) FROM mg_game_participants o WHERE o.game_id = g.id AND o.seat <> p.seat LIMIT 1) AS opponent_ai
                   FROM mg_game_participants p JOIN mg_games g ON g.id = p.game_id
                   WHERE p.learner_id = ? AND g.finished_at IS NOT NULL AND g.started_at >= ? ORDER BY g.started_at DESC', [$learnerId, $since]);
}

/** Current ratings per pool (e.g. chess:rapid, qmaths:duel). */
function mindgames_ratings(string $learnerId): array
{
    return db_all('SELECT pool, rating, peak_rating, games FROM mg_ratings WHERE learner_id = ? ORDER BY games DESC', [$learnerId]);
}

/* ------------------------------------------------------------------------------------------------------------------
 * Single-player play (step 2.2): chess against the computer, chess puzzles and Q-Maths Quest. Server-authoritative:
 * every chess move is checked by includes/games/chess_functions.php; Q-Maths answers stay on the server until marked.
 * Live games against people, leagues and tournaments need the realtime server (the rest of 2.2).
 * ---------------------------------------------------------------------------------------------------------------- */

const MG_CHESS_POOL = 'chess:vs_ai';

/** May this learner play (consent and relationship)? Games are free; consent is still needed for a minor. */
function mg_may_play(?array $profile): bool
{
    return $profile !== null && authz_has_consent($profile);
}

/** Start a game against the computer. Returns the game ID (the computer moves first when the learner plays black). */
function mg_chess_new(array $profile, int $level, string $color): ?string
{
    if (!mg_may_play($profile) || !isset(CHESS_LEVELS[$level]) || !in_array($color, ['w', 'b'], true)) {
        return null;
    }
    $id = uuid7();
    db_tx(function () use ($profile, $level, $color, $id): void {
        db_exec("INSERT INTO mg_games (id, title, mode, started_at) VALUES (?, 'chess', 'vs_ai', UTC_TIMESTAMP(3))", [$id]);
        db_exec('INSERT INTO mg_game_participants (game_id, seat, learner_id, ai_level) VALUES (?, ?, ?, NULL)', [$id, $color === 'w' ? 0 : 1, $profile['id']]);
        db_exec('INSERT INTO mg_game_participants (game_id, seat, learner_id, ai_level) VALUES (?, ?, NULL, ?)', [$id, $color === 'w' ? 1 : 0, $level]);
        $s = chess_parse(CHESS_START);
        $moves = [];
        $last = null;
        if ($color === 'b') {
            $m = chess_ai_move($s, $level);
            $s = chess_make($s, $m);
            $moves[] = $last = chess_move_str($m);
        }
        db_exec('INSERT INTO mg_game_states (game_id, fen, moves, learner_color, last_move) VALUES (?, ?, ?, ?, ?)', [$id, chess_fen($s), implode(' ', $moves), $color, $last]);
    });
    return $id;
}

/** A game the learner played, with its position, or null (not theirs → callers show "not found"). */
function mg_chess_game(array $profile, string $id): ?array
{
    $g = db_one('SELECT g.*, s.fen, s.moves, s.learner_color, s.last_move, a.ai_level
                 FROM mg_games g JOIN mg_game_states s ON s.game_id = g.id
                 JOIN mg_game_participants me ON me.game_id = g.id AND me.learner_id = ?
                 JOIN mg_game_participants a ON a.game_id = g.id AND a.ai_level IS NOT NULL
                 WHERE g.id = ?', [$profile['id'], $id]);
    if ($g === null) {
        return null;
    }
    $g['state'] = chess_parse($g['fen']);
    $g['move_list'] = $g['moves'] === '' ? [] : explode(' ', $g['moves']);
    return $g;
}

/** The learner's recent chess games, newest first. */
function mg_chess_games(array $profile, int $limit = 20): array
{
    return db_all('SELECT g.id, g.result, g.started_at, g.finished_at, me.score, a.ai_level, s.learner_color
                   FROM mg_game_participants me JOIN mg_games g ON g.id = me.game_id JOIN mg_game_states s ON s.game_id = g.id
                   JOIN mg_game_participants a ON a.game_id = g.id AND a.ai_level IS NOT NULL
                   WHERE me.learner_id = ? AND g.title = \'chess\' ORDER BY g.started_at DESC LIMIT ' . max(1, $limit), [$profile['id']]);
}

/** Finish a game: result, scores, the learner's rating against the computer, a learning event. $score: 1 win, 0.5 draw, 0 loss. */
function mg_chess_finish(array $profile, array $g, string $result, float $score): void
{
    $n = db_exec('UPDATE mg_games SET result = ?, finished_at = UTC_TIMESTAMP(3) WHERE id = ? AND finished_at IS NULL', [$result, $g['id']]);
    if ($n !== 1) {
        return;
    }
    $r = db_one('SELECT rating FROM mg_ratings WHERE learner_id = ? AND pool = ?', [$profile['id'], MG_CHESS_POOL]);
    $rating = (float) ($r['rating'] ?? 1000);
    $delta = mg_elo_delta($rating, (float) CHESS_LEVELS[(int) $g['ai_level']]['rating'], $score);
    db_exec('UPDATE mg_game_participants SET score = ?, rating_delta = ? WHERE game_id = ? AND learner_id = ?', [$score, $delta, $g['id'], $profile['id']]);
    db_exec('UPDATE mg_game_participants SET score = ? WHERE game_id = ? AND ai_level IS NOT NULL', [1 - $score, $g['id']]);
    db_exec('INSERT INTO mg_ratings (learner_id, pool, rating, games, peak_rating) VALUES (?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE rating = rating + ?, games = games + 1, peak_rating = GREATEST(peak_rating, rating)',
        [$profile['id'], MG_CHESS_POOL, 1000 + $delta, 1000 + $delta, $delta]);
    learning_event($profile, 'mindgames', 'finished', 'game', 'chess:' . $g['id'], $score > 0, $score, 0, ['title' => 'chess', 'result' => $result, 'ai_level' => (int) $g['ai_level']]);
}

/** Elo change against a fixed opponent rating (K = 32). */
function mg_elo_delta(float $rating, float $opponent, float $score): float
{
    $expected = 1 / (1 + 10 ** (($opponent - $rating) / 400));
    return round(32 * ($score - $expected), 1);
}

/**
 * Play the learner's move, then the computer's reply. Returns ['ok', 'error'?, 'status'?].
 * Statuses: 'playing', 'won', 'lost', 'draw'.
 */
function mg_chess_move(array $profile, string $id, string $move): array
{
    $g = mg_chess_game($profile, $id);
    if ($g === null || $g['finished_at'] !== null) {
        return ['ok' => false, 'error' => t('mindgames.game_over')];
    }
    $s = $g['state'];
    if ($s['turn'] !== $g['learner_color']) {
        return ['ok' => false, 'error' => t('mindgames.not_your_turn')];
    }
    $m = chess_find_move($s, $move);
    if ($m === null) {
        return ['ok' => false, 'error' => t('mindgames.illegal')];
    }
    $moves = $g['move_list'];
    $s = chess_make($s, $m);
    $moves[] = $last = chess_move_str($m);
    $status = chess_status($s);
    $outcome = 'playing';
    if ($status === 'checkmate') {
        $outcome = 'won';
    } elseif ($status !== 'playing') {
        $outcome = 'draw';
    } else {
        $reply = chess_ai_move($s, (int) $g['ai_level']);
        $s = chess_make($s, $reply);
        $moves[] = $last = chess_move_str($reply);
        $status = chess_status($s);
        $outcome = $status === 'checkmate' ? 'lost' : ($status === 'playing' ? 'playing' : 'draw');
    }
    db_exec('UPDATE mg_game_states SET fen = ?, moves = ?, last_move = ? WHERE game_id = ?', [chess_fen($s), implode(' ', $moves), $last, $id]);
    if ($outcome !== 'playing') {
        mg_chess_finish($profile, $g, $outcome === 'draw' ? 'draw:' . $status : $outcome, ['won' => 1.0, 'draw' => 0.5, 'lost' => 0.0][$outcome]);
    }
    return ['ok' => true, 'status' => $outcome];
}

function mg_chess_resign(array $profile, string $id): bool
{
    $g = mg_chess_game($profile, $id);
    if ($g === null || $g['finished_at'] !== null) {
        return false;
    }
    mg_chess_finish($profile, $g, 'resigned', 0.0);
    return true;
}

/** Puzzles with the learner's state (solved, attempts). */
function mg_puzzles(array $profile): array
{
    return db_all('SELECT p.*, a.attempts, a.solved_at FROM mg_puzzles p LEFT JOIN mg_puzzle_attempts a ON a.puzzle_code = p.code AND a.learner_id = ?
                   WHERE p.active = 1 ORDER BY p.sort_order', [$profile['id']]);
}

/** Try a move on a puzzle: any legal move that gives checkmate solves it. @return array{ok:bool, solved?:bool, error?:string} */
function mg_puzzle_try(array $profile, string $code, string $move): array
{
    if (!mg_may_play($profile)) {
        return ['ok' => false, 'error' => t('learner.no_consent')];
    }
    $p = db_one('SELECT * FROM mg_puzzles WHERE code = ? AND active = 1', [$code]);
    if ($p === null) {
        return ['ok' => false, 'error' => t('mindgames.not_found')];
    }
    $s = chess_parse($p['fen']);
    $m = chess_find_move($s, $move);
    if ($m === null) {
        return ['ok' => false, 'error' => t('mindgames.illegal')];
    }
    $solved = chess_status(chess_make($s, $m)) === 'checkmate';
    $before = db_one('SELECT solved_at FROM mg_puzzle_attempts WHERE learner_id = ? AND puzzle_code = ?', [$profile['id'], $code]);
    db_exec('INSERT INTO mg_puzzle_attempts (learner_id, puzzle_code, org_id, attempts, solved_at) VALUES (?, ?, ?, 1, ' . ($solved ? 'UTC_TIMESTAMP(3)' : 'NULL') . ')
             ON DUPLICATE KEY UPDATE attempts = attempts + 1, solved_at = COALESCE(solved_at, VALUES(solved_at))', [$profile['id'], $code, $profile['org_id']]);
    if ($solved && ($before === null || $before['solved_at'] === null)) {
        learning_event($profile, 'mindgames', 'solved', 'puzzle', $code, true, (float) $p['rating'], 60000, ['title' => 'chess', 'theme' => $p['theme']]);
    }
    return ['ok' => true, 'solved' => $solved];
}

/** Quest progress for Q-Maths: level_code => row. */
function qm_progress(array $profile): array
{
    return array_column(db_all("SELECT * FROM mg_quest_progress WHERE learner_id = ? AND level_code LIKE 'qmaths:%'", [$profile['id']]), null, 'level_code');
}

/** Is a level open? Level 1 of every world always is; others need a star on the level before. */
function qm_is_open(array $progress, string $world, int $level): bool
{
    return $level === 1 || (int) ($progress[qm_level_code($world, $level - 1)]['stars'] ?? 0) > 0;
}

/** Start a round, or return the unfinished one (so a refresh doesn't change the questions). Answers stay in the session. */
function qm_start(array $profile, string $world, int $level): ?array
{
    if (!mg_may_play($profile) || !qm_valid($world, $level) || !qm_is_open(qm_progress($profile), $world, $level)) {
        return null;
    }
    $code = qm_level_code($world, $level);
    $open = $_SESSION['qm'][$code] ?? null;
    if ($open !== null && time() - (int) $open['at'] < 1800) {
        return $open['qs'];
    }
    $qs = qm_generate($world, $level, $profile['band'] ?? null);
    $_SESSION['qm'][$code] = ['qs' => $qs, 'at' => time()];
    return $qs;
}

/** Mark a round. @return array{ok:bool, error?:string, right?:int, stars?:int, results?:array, unlocked?:bool} */
function qm_submit(array $profile, string $world, int $level, array $answers): array
{
    $code = qm_level_code($world, $level);
    $round = $_SESSION['qm'][$code] ?? null;
    unset($_SESSION['qm'][$code]);
    if ($round === null || !mg_may_play($profile)) {
        return ['ok' => false, 'error' => t('mindgames.round_expired')];
    }
    $right = 0;
    $results = [];
    foreach ($round['qs'] as $i => $q) {
        $raw = trim((string) ($answers[$i] ?? ''));
        $ok = $raw !== '' && preg_match('/^-?\d+$/', $raw) === 1 && (int) $raw === $q['a'];
        $right += $ok ? 1 : 0;
        $results[] = $q + ['given' => $raw, 'correct' => $ok];
    }
    $stars = qm_stars($right);
    $before = qm_progress($profile)[$code]['stars'] ?? 0;
    db_exec('INSERT INTO mg_quest_progress (learner_id, level_code, org_id, stars, best_score, attempts, completed_at) VALUES (?, ?, ?, ?, ?, 1, ' . ($stars > 0 ? 'UTC_TIMESTAMP(3)' : 'NULL') . ')
             ON DUPLICATE KEY UPDATE stars = GREATEST(stars, VALUES(stars)), best_score = GREATEST(best_score, VALUES(best_score)), attempts = attempts + 1,
                                     completed_at = COALESCE(completed_at, VALUES(completed_at))',
        [$profile['id'], $code, $profile['org_id'], $stars, $right]);
    learning_event($profile, 'mindgames', 'completed', 'quest', $code, $stars > 0, (float) $right, (int) (time() - $round['at']) * 1000, ['title' => 'qmaths', 'stars' => $stars]);
    return ['ok' => true, 'right' => $right, 'total' => count($round['qs']), 'stars' => $stars, 'results' => $results,
            'unlocked' => $stars > 0 && (int) $before === 0 && $level < QM_LEVELS];
}

/** The learner's rating against the computer, or null before their first finished game. */
function mg_chess_rating(array $profile): ?int
{
    $r = db_one('SELECT rating FROM mg_ratings WHERE learner_id = ? AND pool = ?', [$profile['id'], MG_CHESS_POOL]);
    return $r === null ? null : (int) round((float) $r['rating']);
}

// --- weekly tournaments: a Q-Maths sprint per age band ---------------------------------------------------------------

const MG_SPRINT_MINUTES = 10;

/** This week's Q-Maths sprint for a band (created on first visit). */
function mg_tournament_current(string $band): array
{
    $week = gm_week();
    $code = "qm-sprint-$week";
    $t = db_one('SELECT * FROM mg_tournaments WHERE code = ? AND band = ?', [$code, $band]);
    if ($t === null) {
        [$a, $b] = gm_week_bounds($week);
        db_exec("INSERT IGNORE INTO mg_tournaments (id, code, title, kind, band, seed, starts_at, ends_at) VALUES (?, ?, ?, 'qmaths_sprint', ?, ?, ?, ?)",
            [uuid7(), $code, t('play.sprint_title', ['week' => substr($week, 6)]), $band, crc32("$code:$band") & 0x7fffffff, $a, $b]);
        $t = db_one('SELECT * FROM mg_tournaments WHERE code = ? AND band = ?', [$code, $band]);
    }
    return $t;
}

/** The sprint's ten questions: the same for everyone in the band (seeded). */
function mg_sprint_questions(array $t): array
{
    mt_srand((int) $t['seed']);
    $qs = qm_generate('mixed', 3, (string) $t['band'], fn (int $min, int $max): int => mt_rand($min, $max));
    mt_srand();
    return $qs;
}

function mg_tournament_entry(array $profile, string $tournamentId): ?array
{
    return db_one('SELECT * FROM mg_tournament_entries WHERE tournament_id = ? AND learner_id = ?', [$tournamentId, $profile['id']]);
}

/** Start the sprint (the server clock begins now). One entry per learner; returns the questions or null. */
function mg_tournament_start(array $profile, array $t): ?array
{
    if ($t['band'] !== ($profile['band'] ?? null) || $t['ends_at'] <= gmdate('Y-m-d H:i:s')) {
        return null;
    }
    db_exec('INSERT IGNORE INTO mg_tournament_entries (tournament_id, learner_id, org_id) VALUES (?, ?, ?)', [$t['id'], $profile['id'], $profile['org_id']]);
    $e = mg_tournament_entry($profile, (string) $t['id']);
    return $e !== null && $e['submitted_at'] === null ? mg_sprint_questions($t) : null;
}

/**
 * Hand in sprint answers once. Late hand-ins (after MG_SPRINT_MINUTES) still count but answers after the limit are
 * not accepted: the score is computed only if within time + 30 s grace.
 * @return array{ok:bool, error?:string, score?:int, duration_ms?:int}
 */
function mg_tournament_submit(array $profile, array $t, array $answers): array
{
    $e = mg_tournament_entry($profile, (string) $t['id']);
    if ($e === null || $e['submitted_at'] !== null) {
        return ['ok' => false, 'error' => 'done'];
    }
    $ms = (int) round((microtime(true) - (float) strtotime($e['started_at'] . ' UTC')) * 1000);
    $late = $ms > (MG_SPRINT_MINUTES * 60 + 30) * 1000;
    $score = 0;
    foreach (mg_sprint_questions($t) as $i => $q) {
        $score += !$late && trim((string) ($answers[$i] ?? '')) !== '' && (int) $answers[$i] === (int) $q['a'] ? 1 : 0;
    }
    db_exec('UPDATE mg_tournament_entries SET submitted_at = UTC_TIMESTAMP(3), score = ?, duration_ms = ? WHERE tournament_id = ? AND learner_id = ? AND submitted_at IS NULL',
        [$score, max(0, $ms), $t['id'], $profile['id']]);
    learning_event($profile, 'mindgames', 'completed', 'tournament', (string) $t['code'], $score >= 6, $score / 10, max(0, $ms), ['kind' => 'qmaths_sprint']);
    return ['ok' => true, 'score' => $score, 'duration_ms' => max(0, $ms), 'late' => $late];
}

/** Standings (first names only). Ages 5–7 see only their own result (no public ranking, SG-05). */
function mg_tournament_standings(array $profile, array $t, int $limit = 20): array
{
    $rows = db_all('SELECT e.learner_id, e.score, e.duration_ms, p.display_name FROM mg_tournament_entries e JOIN prf_learner_profiles p ON p.id = e.learner_id
                    WHERE e.tournament_id = ? AND e.submitted_at IS NOT NULL ORDER BY e.score DESC, e.duration_ms LIMIT ' . max(1, min(100, $limit)), [$t['id']]);   // sql: fixed fragment
    $rows = array_map(fn ($r, $i) => ['rank' => $i + 1, 'name' => $r['display_name'], 'score' => (int) $r['score'], 'seconds' => round((int) $r['duration_ms'] / 1000), 'me' => $r['learner_id'] === $profile['id']],
        $rows, array_keys($rows));
    return ($profile['band'] ?? '') === 'little' ? array_values(array_filter($rows, fn ($r) => $r['me'])) : $rows;
}

/** The learner's past tournament results, newest first. */
function mg_tournament_history(array $profile): array
{
    return db_all('SELECT t.title, t.ends_at, e.score, e.duration_ms,
                          (SELECT COUNT(*) + 1 FROM mg_tournament_entries o WHERE o.tournament_id = e.tournament_id AND o.submitted_at IS NOT NULL
                             AND (o.score > e.score OR (o.score = e.score AND o.duration_ms < e.duration_ms))) AS rank_pos
                   FROM mg_tournament_entries e JOIN mg_tournaments t ON t.id = e.tournament_id WHERE e.learner_id = ? AND e.submitted_at IS NOT NULL ORDER BY t.ends_at DESC LIMIT 10', [$profile['id']]);
}

// --- the Weekly Cup: MindGames' weekly tournament per age band ------------------------------------------------------
// Three events count each ISO week (Monday 00:00 UTC to the next Monday): the Q-Maths sprint (10 points a right answer),
// the week's Word Grid cup board (its score, up to 200) and chess puzzles solved that week (10 points each, up to 100).
// Standings show first names only; ages 5–7 see only their own points (SG-05). When the week closes the final places
// are stored and the top three in each band win gold, silver and bronze with bonus XP.

const MG_CUP_WORDGRID_MAX = 200;
const MG_CUP_PUZZLES_MAX = 100;
const MG_CUP_AWARDS = [1 => ['gold', 150], 2 => ['silver', 100], 3 => ['bronze', 50]];   // place => [award, bonus XP]

/** Every learner's Cup points in a band for a week: learner_id => [name, sprint, wordgrid, puzzles, points]. */
function mg_cup_points(string $band, string $week): array
{
    [$a, $b] = gm_week_bounds($week);
    $rows = [];
    $add = function (string $id, string $name, string $k, int $v) use (&$rows): void {
        $rows[$id] ??= ['learner_id' => $id, 'name' => $name, 'sprint' => 0, 'wordgrid' => 0, 'puzzles' => 0];
        $rows[$id][$k] = $v;
    };
    foreach (db_all('SELECT e.learner_id, p.display_name, e.score FROM mg_tournament_entries e JOIN mg_tournaments t ON t.id = e.tournament_id
                     JOIN prf_learner_profiles p ON p.id = e.learner_id WHERE t.code = ? AND t.band = ? AND e.submitted_at IS NOT NULL', ["qm-sprint-$week", $band]) as $r) {
        $add((string) $r['learner_id'], (string) $r['display_name'], 'sprint', (int) $r['score'] * 10);
    }
    foreach (db_all("SELECT g.learner_id, p.display_name, g.score FROM mg_wordgrid_games g JOIN prf_learner_profiles p ON p.id = g.learner_id
                     WHERE g.mode = 'cup' AND g.week = ? AND g.band = ?", [$week, $band]) as $r) {
        $add((string) $r['learner_id'], (string) $r['display_name'], 'wordgrid', min(MG_CUP_WORDGRID_MAX, (int) $r['score']));
    }
    foreach (db_all('SELECT a.learner_id, p.display_name, COUNT(*) AS n FROM mg_puzzle_attempts a JOIN prf_learner_profiles p ON p.id = a.learner_id
                     WHERE p.band = ? AND a.solved_at >= ? AND a.solved_at < ? GROUP BY a.learner_id, p.display_name', [$band, $a, $b]) as $r) {
        $add((string) $r['learner_id'], (string) $r['display_name'], 'puzzles', min(MG_CUP_PUZZLES_MAX, (int) $r['n'] * 10));
    }
    foreach ($rows as &$r) {
        $r['points'] = $r['sprint'] + $r['wordgrid'] + $r['puzzles'];
    }
    unset($r);
    uasort($rows, fn ($x, $y) => [$y['points'], $x['name']] <=> [$x['points'], $y['name']]);
    return $rows;
}

/** This week's standings for the learner's band (first names; ages 5–7 see only themselves). */
function mg_cup_standings(array $profile, ?string $week = null, int $limit = 20): array
{
    $out = [];
    $i = 0;
    foreach (mg_cup_points((string) $profile['band'], $week ?? gm_week()) as $id => $r) {
        $out[] = $r + ['rank' => ++$i, 'me' => $id === $profile['id']];
    }
    if (($profile['band'] ?? '') === 'little') {
        return array_values(array_filter($out, fn ($r) => $r['me']));
    }
    $mine = array_values(array_filter($out, fn ($r) => $r['me']));
    $top = array_slice($out, 0, $limit);
    if ($mine !== [] && $mine[0]['rank'] > $limit) {
        $top[] = $mine[0];   // always show where I am
    }
    return $top;
}

/** The learner's own Cup line this week (zeros before they play). */
function mg_cup_me(array $profile): array
{
    foreach (mg_cup_standings($profile, null, 1000) as $r) {
        if ($r['me']) {
            return $r;
        }
    }
    return ['sprint' => 0, 'wordgrid' => 0, 'puzzles' => 0, 'points' => 0, 'rank' => null];
}

/** Close every finished week that has no results yet: store places and award gold, silver and bronze. Returns weeks closed. */
function mg_cup_close_due(): int
{
    $weeks = array_column(db_all("SELECT DISTINCT week FROM mg_wordgrid_games WHERE mode = 'cup' AND week < ?
                                  UNION SELECT DISTINCT SUBSTRING(code, 11) FROM mg_tournaments WHERE kind = 'qmaths_sprint' AND code LIKE 'qm-sprint-%' AND ends_at <= UTC_TIMESTAMP(3)", [gm_week()]), 'week');
    $closed = 0;
    foreach ($weeks as $week) {
        if ($week >= gm_week() || db_one('SELECT 1 AS x FROM mg_cup_results WHERE week = ? LIMIT 1', [$week]) !== null) {
            continue;
        }
        db_tx(function () use ($week): void {
            foreach (['little', 'junior', 'teen', 'senior'] as $band) {
                $place = 0;
                foreach (mg_cup_points($band, $week) as $id => $r) {
                    if ($r['points'] <= 0) {
                        continue;
                    }
                    $place++;
                    $p = db_one('SELECT id, org_id, pseudo_id FROM prf_learner_profiles WHERE id = ?', [$id]);
                    $award = MG_CUP_AWARDS[$place][0] ?? null;
                    db_exec('INSERT IGNORE INTO mg_cup_results (week, learner_id, band, org_id, points, rank_pos, award) VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [$week, $id, $band, $p['org_id'], $r['points'], $place, $award]);
                    if ($award !== null) {
                        $xp = MG_CUP_AWARDS[$place][1];
                        $src = uuid7();
                        db_exec("INSERT IGNORE INTO gm_xp_ledger (id, org_id, learner_id, amount, reason, source_event_id) VALUES (?, ?, ?, ?, 'weekly_cup', ?)",
                            [uuid7(), $p['org_id'], $id, $xp, $src]);
                        notify_in_app('learner', $id, 'rewards', t('play.cup_award_title', ['award' => t('play.cup_awards.' . $award)]),
                            t('play.cup_award_body', ['week' => substr($week, 6), 'xp' => $xp]), '/play/tournaments', "cup:$week:$id");
                    }
                }
            }
        });
        $closed++;
    }
    return $closed;
}

/** Last week's podium for a band (first names), and the learner's own past Cup results. */
function mg_cup_podium(string $band, ?string $week = null): array
{
    $week ??= gm_week(time() - 7 * 86400);
    return db_all('SELECT r.rank_pos, r.award, r.points, p.display_name FROM mg_cup_results r JOIN prf_learner_profiles p ON p.id = r.learner_id
                   WHERE r.week = ? AND r.band = ? AND r.award IS NOT NULL ORDER BY r.rank_pos', [$week, $band]);
}

function mg_cup_history(array $profile): array
{
    return db_all('SELECT week, points, rank_pos, award FROM mg_cup_results WHERE learner_id = ? ORDER BY week DESC LIMIT 10', [$profile['id']]);
}

// --- public leaderboards on /mindgames: Weekly Challenge, Monthly League and Olympiad, top 10 each ----------------------
// First names only (ol_public_name). Ages 5–7 (band little) never appear in public rankings (SG-05).

const MG_BOARD_TOP = 10;

/**
 * The three public boards. Weekly Challenge: the latest closed week in mg_cup_results. Monthly League: Weekly Challenge
 * points added up over the latest month with closed weeks (a week counts in the month its Monday falls in). Olympiad:
 * the most recent contest with final results (ol_leaderboard).
 * @return array{weekly: array{period:?string, rows:list<array>}, monthly: array{period:?string, rows:list<array>}, olympiad: array{period:?string, href:?string, rows:list<array>}}
 */
function mg_public_boards(): array
{
    $boards = ['weekly' => ['period' => null, 'rows' => []], 'monthly' => ['period' => null, 'rows' => []], 'olympiad' => ['period' => null, 'href' => null, 'rows' => []]];
    $weeks = array_column(db_all("SELECT DISTINCT week FROM mg_cup_results WHERE band <> 'little' ORDER BY week DESC LIMIT 12"), 'week');
    if ($weeks !== []) {
        $latest = (string) $weeks[0];
        $boards['weekly']['period'] = t('marketing.mindgames.boards.week', ['week' => (int) substr($latest, 6), 'year' => substr($latest, 0, 4)]);
        $boards['weekly']['rows'] = mg_board_rows(db_all("SELECT r.points, r.band, p.display_name FROM mg_cup_results r JOIN prf_learner_profiles p ON p.id = r.learner_id
            WHERE r.week = ? AND r.band <> 'little' ORDER BY r.points DESC, p.display_name LIMIT " . MG_BOARD_TOP, [$latest]));   // sql: fixed fragment
        $month = substr(gm_week_bounds($latest)[0], 0, 7);
        $inMonth = array_values(array_filter($weeks, fn ($w) => substr(gm_week_bounds((string) $w)[0], 0, 7) === $month));
        $in = implode(',', array_fill(0, count($inMonth), '?'));
        $boards['monthly']['period'] = format_date($month . '-01', 'F Y');
        $boards['monthly']['rows'] = mg_board_rows(db_all("SELECT SUM(r.points) AS points, MAX(r.band) AS band, p.display_name FROM mg_cup_results r JOIN prf_learner_profiles p ON p.id = r.learner_id
            WHERE r.week IN ($in) AND r.band <> 'little' GROUP BY r.learner_id, p.display_name ORDER BY points DESC, p.display_name LIMIT " . MG_BOARD_TOP, $inMonth));   // sql: fixed fragment
    }
    foreach (ol_public_contests()['recent'] as $c) {
        $rows = ol_leaderboard($c, MG_BOARD_TOP);
        if ($rows !== []) {
            $boards['olympiad'] = ['period' => (string) $c['name'], 'href' => '/olympiad/event?slug=' . rawurlencode((string) $c['slug']),
                'rows' => array_map(fn ($r) => ['rank' => $r['rank'], 'name' => $r['name'], 'points' => $r['score'], 'band' => (string) $c['division'], 'award' => $r['award']], $rows)];
            break;
        }
    }
    return $boards;
}

/** Ranked board rows: rank, first name, points, band and medal (top three). */
function mg_board_rows(array $rows): array
{
    $medals = [1 => 'gold', 2 => 'silver', 3 => 'bronze'];
    return array_map(fn ($r, $i) => ['rank' => $i + 1, 'name' => ol_public_name((string) $r['display_name']), 'points' => (float) $r['points'],
        'band' => (string) $r['band'], 'award' => $medals[$i + 1] ?? null], $rows, array_keys($rows));
}

/**
 * The IQ Ninja games (PL-076): quick skill games grouped under IQ Ninja in the sidebar and on /play and /play/ninja.
 * @return list<array{icon:string, name:string, lead:string, url:string, meta:string}>
 */
function mg_ninja_games(?array $profile): array
{
    $stars = $profile ? array_sum(array_column(qm_progress($profile), 'stars')) : 0;
    $wgBest = $profile ? wg_best($profile) : null;
    return [
        ['icon' => 'calc', 'name' => t('mindgames.qmaths'), 'lead' => t('mindgames.qmaths_lead'), 'url' => '/play/qmaths', 'meta' => t('mindgames.stars_total', ['n' => $stars])],
        ['icon' => 'code', 'name' => t('mindgames.qcode'), 'lead' => t('mindgames.qcode_lead'), 'url' => '/play/qcode', 'meta' => ''],
        ['icon' => 'type', 'name' => t('mindgames.words'), 'lead' => t('mindgames.words_lead'), 'url' => '/play/words', 'meta' => ''],
        ['icon' => 'grid', 'name' => t('play.wg_title'), 'lead' => t('mindgames.wordgrid_lead'), 'url' => '/play/wordgrid', 'meta' => $wgBest !== null ? t('play.wg_best', ['n' => $wgBest]) : ''],
    ];
}

/** Free onboarding plan (PL-079): plays a week and how many of the four games a free learner can use in one week. */
const MG_FREE_WEEKLY_PLAYS = 5;
const MG_FREE_WEEKLY_GAMES = 2;
const MG_FREE_GAMES = ['chess', 'iqword', 'ninja', 'league'];

/** Monday (UTC) of the current week, Y-m-d. */
function mg_free_week(): string
{
    return gmdate('Y-m-d', strtotime('monday this week', time()));
}

/**
 * This week's allowance for a learner on the free plan. Null when the plan has no limit (Pro and above).
 * @return array{plays:int, max:int, games:list<string>, max_games:int, left:int}|null
 */
function mg_free_status(?array $profile): ?array
{
    if ($profile === null || learner_has_tier((string) $profile['id'], 'pro')) {
        return null;
    }
    $rows = db_all('SELECT game, COUNT(*) AS n FROM mg_free_plays WHERE learner_id = ? AND week_start = ? GROUP BY game', [$profile['id'], mg_free_week()]);
    $plays = (int) array_sum(array_column($rows, 'n'));
    return ['plays' => $plays, 'max' => MG_FREE_WEEKLY_PLAYS, 'games' => array_values(array_map('strval', array_column($rows, 'game'))),
        'max_games' => MG_FREE_WEEKLY_GAMES, 'left' => max(0, MG_FREE_WEEKLY_PLAYS - $plays)];
}

/**
 * Count one play against the free allowance and say whether it may go ahead. Pro and above always may. A play with a
 * key already counted this week (the same round, puzzle or board) is allowed again without counting twice. A free
 * learner is refused once 5 plays are used, or when the game would be a third different game this week.
 */
function mg_free_use(?array $profile, string $game, string $key): bool
{
    $status = mg_free_status($profile);
    if ($status === null) {
        return true;
    }
    $week = mg_free_week();
    if (db_one('SELECT 1 AS x FROM mg_free_plays WHERE learner_id = ? AND week_start = ? AND play_key = ?', [$profile['id'], $week, $key]) !== null) {
        return true;
    }
    if ($status['left'] <= 0 || !in_array($game, MG_FREE_GAMES, true)
        || (!in_array($game, $status['games'], true) && count($status['games']) >= MG_FREE_WEEKLY_GAMES)) {
        return false;
    }
    db_exec('INSERT IGNORE INTO mg_free_plays (learner_id, week_start, play_key, game) VALUES (?, ?, ?, ?)', [$profile['id'], $week, mb_substr($key, 0, 80), $game]);
    return true;
}

/** The message shown when a free learner's play is refused. */
function mg_free_refusal(?array $profile): string
{
    $s = mg_free_status($profile);
    return $s !== null && $s['left'] <= 0 ? t('mindgames.free_out') : t('mindgames.free_two_games');
}
