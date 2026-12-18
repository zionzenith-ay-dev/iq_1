<?php
/**
 * IQSkool — Word Grid (an original IQSkool board game, MindGames). A game starts with a word across the middle of an
 * 11 × 11 grid. Each turn the learner places a word across or down using tiles from a rack of seven, building on letters
 * already on the board. Every word made must be in the reviewed, child-safe word list (3–7 letters, the same list as
 * word tiles), including any word formed sideways by a new tile. Points are the letter values of every word made; using
 * all seven tiles in one turn adds a bonus. A game lasts WG_TURNS turns; a turn can instead swap the whole rack.
 * Letter values and the tile mix are IQSkool's own (from how often letters appear in the word list); there are no bonus
 * squares. Weekly Cup boards use one seed per week and band, so everyone in the band gets the same tiles.
 * Spec: content/mindgames/words/README.md · ARCHITECTURE.md §7.4 (original game, no third-party brand or layout)
 */
declare(strict_types=1);

const WG_SIZE = 11;
const WG_RACK = 7;
const WG_TURNS = 8;
const WG_ALL_TILES_BONUS = 15;
// IQSkool letter values: common letters 1, then 2, 3, 4, 6 and 8 for the rarest.
const WG_VALUES = ['a' => 1, 'e' => 1, 'i' => 1, 'o' => 1, 'u' => 1, 'n' => 1, 'r' => 1, 's' => 1, 't' => 1, 'l' => 1,
    'd' => 2, 'g' => 2, 'h' => 2, 'm' => 2, 'c' => 3, 'b' => 3, 'f' => 3, 'p' => 3, 'w' => 3, 'y' => 3, 'k' => 3,
    'v' => 4, 'j' => 6, 'x' => 6, 'q' => 8, 'z' => 8];
// The tile bag (100 tiles), weighted towards vowels and common consonants so racks stay playable for children.
const WG_BAG = 'aaaaaaaaaeeeeeeeeeeeeiiiiiiiiooooooooouuuunnnnnnrrrrrrsssssstttttttlllllddddggghhhmmmcccbbffppwwyykvjxqz';

/** A seeded shuffle of the bag (the same for the same seed). */
function wg_bag(int $seed): string
{
    $tiles = str_split(WG_BAG);
    mt_srand($seed);
    for ($i = count($tiles) - 1; $i > 0; $i--) {
        $j = mt_rand(0, $i);
        [$tiles[$i], $tiles[$j]] = [$tiles[$j], $tiles[$i]];
    }
    mt_srand();
    return implode('', $tiles);
}

/** The opening word for a seed: a 5-letter word from the list, placed across the middle row. */
function wg_opening(int $seed): string
{
    $five = array_values(array_filter(array_keys(wt_words()), fn ($w) => strlen($w) === 5));
    sort($five);
    return $five === [] ? 'learn' : $five[$seed % count($five)];
}

/** A new game state for a seed: board with the opening word, a full rack and the rest of the bag. */
function wg_new_state(int $seed): array
{
    $board = str_repeat('.', WG_SIZE * WG_SIZE);
    $word = wg_opening($seed);
    $row = intdiv(WG_SIZE, 2);
    $col = intdiv(WG_SIZE - strlen($word), 2);
    for ($i = 0; $i < strlen($word); $i++) {
        $board[$row * WG_SIZE + $col + $i] = $word[$i];
    }
    $bag = wg_bag($seed);
    return ['board' => $board, 'rack' => substr($bag, 0, WG_RACK), 'bag' => substr($bag, WG_RACK), 'opening' => $word];
}

function wg_cell(string $board, int $r, int $c): string
{
    return ($r < 0 || $c < 0 || $r >= WG_SIZE || $c >= WG_SIZE) ? '.' : $board[$r * WG_SIZE + $c];
}

/** @param array<string,int>|null $values a Sqrabble pack's letter values (default: the English WG_VALUES) */
function wg_word_points(string $word, ?array $values = null): int
{
    $values ??= WG_VALUES;
    $p = 0;
    foreach (str_split($word) as $ch) {
        $p += $values[$ch] ?? 0;
    }
    return $p;
}

/**
 * Check and score a move on a board (pure: no database). $row and $col are 0-based; $dir is 'a' (across) or 'd' (down).
 * @return array{ok:bool, reason?:string, board?:string, rack?:string, used?:int, points?:int, words?:list<string>}
 * reasons: format, off_board, not_word, clash, no_tiles, not_connected, extends, cross_word, too_many
 * @param array<string,true>|null $words  a Sqrabble pack's words (default: the English word list)
 * @param array<string,int>|null  $values a Sqrabble pack's letter values (default: WG_VALUES)
 */
function wg_check(string $board, string $rack, string $word, int $row, int $col, string $dir, ?array $words = null, ?array $values = null): array
{
    // PL-085: Sqrabble passes a language pack's words and values; its words are already engine codes (a–z plus
    // upper-case codes for letters such as ẹ or ƙ), so they are not lower-cased.
    $word = $words === null ? strtolower(trim($word)) : trim($word);
    $words ??= wt_words();
    if (!preg_match($values === null ? '/^[a-z]{3,7}$/' : '/^[a-zA-Z]{3,7}$/', $word) || !in_array($dir, ['a', 'd'], true)) {
        return ['ok' => false, 'reason' => 'format'];
    }
    [$dr, $dc] = $dir === 'a' ? [0, 1] : [1, 0];
    $len = strlen($word);
    if ($row < 0 || $col < 0 || $row + $dr * ($len - 1) >= WG_SIZE || $col + $dc * ($len - 1) >= WG_SIZE) {
        return ['ok' => false, 'reason' => 'off_board'];
    }
    if (!isset($words[$word])) {
        return ['ok' => false, 'reason' => 'not_word'];
    }
    // The word must not run on into letters before or after it (that would make a longer, different word).
    if (wg_cell($board, $row - $dr, $col - $dc) !== '.' || wg_cell($board, $row + $dr * $len, $col + $dc * $len) !== '.') {
        return ['ok' => false, 'reason' => 'extends'];
    }
    $left = $rack;
    $new = [];
    $touches = false;
    for ($i = 0; $i < $len; $i++) {
        $r = $row + $dr * $i;
        $c = $col + $dc * $i;
        $have = wg_cell($board, $r, $c);
        if ($have !== '.') {
            if ($have !== $word[$i]) {
                return ['ok' => false, 'reason' => 'clash'];
            }
            $touches = true;
            continue;
        }
        $at = strpos($left, $word[$i]);
        if ($at === false) {
            return ['ok' => false, 'reason' => 'no_tiles'];
        }
        $left = substr($left, 0, $at) . substr($left, $at + 1);
        $new[] = [$r, $c, $word[$i]];
    }
    if ($new === []) {
        return ['ok' => false, 'reason' => 'no_tiles'];
    }
    // Sideways neighbours of new tiles also connect the word to the board.
    foreach ($new as [$r, $c]) {
        if (wg_cell($board, $r - $dc, $c - $dr) !== '.' || wg_cell($board, $r + $dc, $c + $dr) !== '.') {
            $touches = true;
        }
    }
    if (!$touches) {
        return ['ok' => false, 'reason' => 'not_connected'];
    }
    $next = $board;
    foreach ($new as [$r, $c, $ch]) {
        $next[$r * WG_SIZE + $c] = $ch;
    }
    $words = [$word];
    $points = wg_word_points($word, $values);
    foreach ($new as [$r, $c]) {   // the word each new tile makes in the other direction
        [$pr, $pc] = [$dc, $dr];
        $sr = $r;
        $sc = $c;
        while (wg_cell($next, $sr - $pr, $sc - $pc) !== '.') {
            $sr -= $pr;
            $sc -= $pc;
        }
        $cross = '';
        for ($er = $sr, $ec = $sc; wg_cell($next, $er, $ec) !== '.'; $er += $pr, $ec += $pc) {
            $cross .= wg_cell($next, $er, $ec);
        }
        if (strlen($cross) > 1) {
            if (strlen($cross) > 7 || !isset($words[$cross])) {
                return ['ok' => false, 'reason' => 'cross_word', 'cross' => $cross];
            }
            $words[] = $cross;
            $points += wg_word_points($cross, $values);
        }
    }
    if (count($new) === WG_RACK) {
        $points += WG_ALL_TILES_BONUS;
    }
    return ['ok' => true, 'board' => $next, 'rack' => $left, 'used' => count($new), 'points' => $points, 'words' => $words];
}

/* --- games for learners ------------------------------------------------------------------------------------------- */

function wg_game(array $profile, string $id): ?array
{
    return db_one('SELECT * FROM mg_wordgrid_games WHERE id = ? AND learner_id = ?', [$id, $profile['id']]);
}

/** The learner's active practice game, if any. */
function wg_active_practice(array $profile): ?array
{
    return db_one("SELECT * FROM mg_wordgrid_games WHERE learner_id = ? AND mode = 'practice' AND status = 'active' ORDER BY started_at DESC LIMIT 1", [$profile['id']]);
}

/** This week's Weekly Cup board for the learner (null until they start it). */
function wg_cup_game(array $profile, ?string $week = null): ?array
{
    return db_one("SELECT * FROM mg_wordgrid_games WHERE learner_id = ? AND mode = 'cup' AND week = ?", [$profile['id'], $week ?? gm_week()]);
}

/** The cup seed for a week and band: the same board for everyone in the band. */
function wg_cup_seed(string $week, string $band): int
{
    return crc32("wordgrid-cup:$week:$band") & 0x7fffffff;
}

/** Start a game. mode 'practice' (a fresh random board; an unfinished one is closed) or 'cup' (one per week). */
function wg_start(array $profile, string $mode): ?string
{
    if (!in_array($mode, ['practice', 'cup'], true)) {
        return null;
    }
    $week = $mode === 'cup' ? gm_week() : null;
    if ($mode === 'cup' && ($g = wg_cup_game($profile, $week)) !== null) {
        return $g['id'];
    }
    if ($mode === 'practice') {
        db_exec("UPDATE mg_wordgrid_games SET status = 'finished', finished_at = UTC_TIMESTAMP(3) WHERE learner_id = ? AND mode = 'practice' AND status = 'active'", [$profile['id']]);
    }
    $seed = $mode === 'cup' ? wg_cup_seed((string) $week, (string) $profile['band']) : random_int(1, 0x7fffffff);
    $s = wg_new_state($seed);
    $id = uuid7();
    db_exec('INSERT IGNORE INTO mg_wordgrid_games (id, learner_id, org_id, mode, week, band, seed, board, rack, bag) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $profile['id'], $profile['org_id'], $mode, $week, $profile['band'], $seed, $s['board'], $s['rack'], $s['bag']]);
    return $mode === 'cup' ? (wg_cup_game($profile, $week)['id'] ?? null) : $id;
}

/** Finish a game when its turns are used up or no tiles are left. */
function wg_maybe_finish(array $profile, array $g): void
{
    if ((int) $g['turn'] >= WG_TURNS || ($g['rack'] === '' && $g['bag'] === '')) {
        db_exec("UPDATE mg_wordgrid_games SET status = 'finished', finished_at = UTC_TIMESTAMP(3) WHERE id = ? AND status = 'active'", [$g['id']]);
        learning_event($profile, 'mindgames', 'completed', 'wordgrid', (string) $g['id'], (int) $g['score'] >= 30, min(1, (int) $g['score'] / 100), 0, ['mode' => $g['mode']]);
    }
}

/**
 * Play a turn: a word (row and col 1-based from the page) or a rack swap.
 * @return array{ok:bool, reason?:string, points?:int, words?:list<string>, cross?:string}
 */
function wg_play(array $profile, string $id, array $input): array
{
    $g = wg_game($profile, $id);
    if ($g === null || $g['status'] !== 'active') {
        return ['ok' => false, 'reason' => 'finished'];
    }
    $turn = (int) $g['turn'] + 1;
    if (($input['action'] ?? 'play') === 'swap') {
        $pool = $g['bag'] . $g['rack'];   // the rack goes back under the bag; seven new tiles come off the top
        $rack = substr($pool, 0, WG_RACK);
        $bag = substr($pool, WG_RACK);
        db_tx(function () use ($g, $turn, $rack, $bag): void {
            db_exec("INSERT INTO mg_wordgrid_moves (game_id, turn, kind) VALUES (?, ?, 'swap')", [$g['id'], $turn]);
            db_exec('UPDATE mg_wordgrid_games SET rack = ?, bag = ?, turn = ? WHERE id = ?', [$rack, $bag, $turn, $g['id']]);
        });
        wg_maybe_finish($profile, ['rack' => $rack, 'bag' => $bag, 'turn' => $turn] + $g);
        return ['ok' => true, 'points' => 0, 'words' => []];
    }
    $row = (int) ($input['row'] ?? 0) - 1;
    $col = (int) ($input['col'] ?? 0) - 1;
    $r = wg_check($g['board'], $g['rack'], (string) ($input['word'] ?? ''), $row, $col, (string) ($input['dir'] ?? 'a'));
    if (!$r['ok']) {
        return $r;
    }
    $need = WG_RACK - strlen($r['rack']);
    $rack = $r['rack'] . substr($g['bag'], 0, $need);
    $bag = (string) substr($g['bag'], $need);
    $score = (int) $g['score'] + $r['points'];
    db_tx(function () use ($g, $turn, $r, $rack, $bag, $score, $row, $col, $input): void {
        db_exec("INSERT INTO mg_wordgrid_moves (game_id, turn, kind, word, row_no, col_no, dir, points) VALUES (?, ?, 'play', ?, ?, ?, ?, ?)",
            [$g['id'], $turn, $r['words'][0], $row + 1, $col + 1, (string) ($input['dir'] ?? 'a'), $r['points']]);
        db_exec('UPDATE mg_wordgrid_games SET board = ?, rack = ?, bag = ?, turn = ?, score = ? WHERE id = ?', [$r['board'], $rack, $bag, $turn, $score, $g['id']]);
    });
    wg_maybe_finish($profile, ['rack' => $rack, 'bag' => $bag, 'turn' => $turn, 'score' => $score] + $g);
    return ['ok' => true, 'points' => $r['points'], 'words' => $r['words']];
}

/** End a game early (the score so far stands). */
function wg_finish(array $profile, string $id): bool
{
    $g = wg_game($profile, $id);
    if ($g === null || $g['status'] !== 'active') {
        return false;
    }
    wg_maybe_finish($profile, ['turn' => WG_TURNS] + $g);
    return true;
}

function wg_moves(string $gameId): array
{
    return db_all('SELECT * FROM mg_wordgrid_moves WHERE game_id = ? ORDER BY turn', [$gameId]);
}

/** The learner's best practice scores. */
function wg_best(array $profile): ?int
{
    $r = db_one("SELECT MAX(score) AS best FROM mg_wordgrid_games WHERE learner_id = ? AND status = 'finished'", [$profile['id']]);
    return $r['best'] === null ? null : (int) $r['best'];
}
