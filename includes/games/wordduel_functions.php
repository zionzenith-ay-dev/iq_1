<?php
/**
 * IQSkool — Sqrabble (an original IQSkool word board game, MindGames). The learner plays the computer on the Word Grid
 * board (11 × 11, opening word across the middle). Each side has a rack of seven tiles; on a turn you place a word across
 * or down that builds on letters already on the board, swap your rack, or pass. Every word made must be in the reviewed,
 * child-safe word list (3–7 letters). The duel board adds IQSkool's own bonus squares: "2×L" doubles a new tile's letter
 * value and "2×W" doubles a word made with a new tile on it. Using all seven tiles adds a bonus. A duel lasts WD_ROUNDS
 * rounds (one turn each), or ends sooner when the tiles run out or both sides are stuck; the higher score wins.
 * The computer has three levels: easy plays its lowest-scoring legal word, medium a middling one, hard its best.
 * Rules are shared with Word Grid (includes/games/wordgrid_functions.php); the bonus layout is IQSkool's own.
 * PL-085: a duel is played in a language pack (includes/games/sqrabble_functions.php): English (the Word Grid letters
 * and word list), French, Yorùbá, Hausa, Igbo or Naija Pidgin. Moves and the board hold the pack's one-byte codes;
 * pages show them with sq_display(). Spec: content/mindgames/words/README.md · ARCHITECTURE.md §7.4 (original game, no third-party brand or layout)
 */
declare(strict_types=1);

const WD_ROUNDS = 10;
const WD_LEVELS = ['easy', 'medium', 'hard'];
const WD_IDLE_END = 4;   // four scoreless turns in a row (two each) end the duel
// IQSkool's duel bonus squares (0-based row, column), symmetric about the centre. None lies under the opening word.
const WD_DOUBLE_WORD = ['0,5', '5,0', '5,10', '10,5', '2,2', '2,8', '8,2', '8,8'];
const WD_DOUBLE_LETTER = ['0,0', '0,10', '10,0', '10,10', '1,5', '5,1', '5,9', '9,5', '3,3', '3,7', '7,3', '7,7'];

/** The bonus on a square: 'dw', 'dl' or ''. */
function wd_bonus(int $r, int $c): string
{
    $k = "$r,$c";
    return in_array($k, WD_DOUBLE_WORD, true) ? 'dw' : (in_array($k, WD_DOUBLE_LETTER, true) ? 'dl' : '');
}

/** A new duel for a seed and language pack: an opening word across the middle, then seven tiles each from the pack's bag. */
function wd_new_state(int $seed, string $lang = SQ_DEFAULT): array
{
    if (sq_lang($lang) === SQ_DEFAULT) {   // English: the Word Grid opening board, as before PL-085
        $s = wg_new_state($seed);
        return ['board' => $s['board'], 'rack' => $s['rack'], 'cpu_rack' => substr($s['bag'], 0, WG_RACK), 'bag' => (string) substr($s['bag'], WG_RACK)];
    }
    $board = str_repeat('.', WG_SIZE * WG_SIZE);
    $word = sq_opening($lang, $seed);
    $row = intdiv(WG_SIZE, 2);
    $col = intdiv(WG_SIZE - strlen($word), 2);
    for ($i = 0; $i < strlen($word); $i++) {
        $board[$row * WG_SIZE + $col + $i] = $word[$i];
    }
    $bag = sq_bag($lang, $seed);
    return ['board' => $board, 'rack' => substr($bag, 0, WG_RACK), 'cpu_rack' => substr($bag, WG_RACK, WG_RACK), 'bag' => (string) substr($bag, 2 * WG_RACK)];
}

/** Points for one word span (start, direction, length) on the new board; bonuses count only under tiles placed this turn. */
function wd_span_points(string $old, string $new, int $r, int $c, int $dr, int $dc, int $len, ?array $values = null): int
{
    $values ??= WG_VALUES;
    $sum = 0;
    $mult = 1;
    for ($i = 0; $i < $len; $i++) {
        $rr = $r + $dr * $i;
        $cc = $c + $dc * $i;
        $v = $values[wg_cell($new, $rr, $cc)] ?? 0;
        if (wg_cell($old, $rr, $cc) === '.') {
            $b = wd_bonus($rr, $cc);
            $v *= $b === 'dl' ? 2 : 1;
            $mult *= $b === 'dw' ? 2 : 1;
        }
        $sum += $v;
    }
    return $sum * $mult;
}

/**
 * Check and score a duel move (pure: no database). Same placement rules as Word Grid; points include the duel bonuses.
 * @return array{ok:bool, reason?:string, board?:string, rack?:string, used?:int, points?:int, words?:list<string>, cross?:string}
 */
function wd_check(string $board, string $rack, string $word, int $row, int $col, string $dir, string $lang = SQ_DEFAULT): array
{
    $en = sq_lang($lang) === SQ_DEFAULT;
    $pack = $en ? null : sq_pack($lang);
    $r = wg_check($board, $rack, $word, $row, $col, $dir, $pack['words'] ?? null, $pack['values'] ?? null);
    if (!$r['ok']) {
        return $r;
    }
    $values = $pack['values'] ?? null;
    [$dr, $dc] = $dir === 'a' ? [0, 1] : [1, 0];
    $next = (string) $r['board'];
    $points = wd_span_points($board, $next, $row, $col, $dr, $dc, strlen(trim($word)), $values);
    for ($i = 0; $i < strlen(trim($word)); $i++) {   // each new tile's word in the other direction
        $tr = $row + $dr * $i;
        $tc = $col + $dc * $i;
        if (wg_cell($board, $tr, $tc) !== '.') {
            continue;
        }
        [$pr, $pc] = [$dc, $dr];
        $sr = $tr;
        $sc = $tc;
        while (wg_cell($next, $sr - $pr, $sc - $pc) !== '.') {
            $sr -= $pr;
            $sc -= $pc;
        }
        $len = 0;
        while (wg_cell($next, $sr + $pr * $len, $sc + $pc * $len) !== '.') {
            $len++;
        }
        if ($len > 1) {
            $points += wd_span_points($board, $next, $sr, $sc, $pr, $pc, $len, $values);
        }
    }
    if ((int) $r['used'] === WG_RACK) {
        $points += WG_ALL_TILES_BONUS;
    }
    return ['points' => $points] + $r;
}

/**
 * Every legal move that plays through at least one letter on the board, best first.
 * @return list<array{word:string,row:int,col:int,dir:string,points:int}>
 */
function wd_moves_for(string $board, string $rack, string $lang = SQ_DEFAULT): array
{
    $onBoard = [];
    $cells = [];
    for ($i = 0; $i < WG_SIZE * WG_SIZE; $i++) {
        if ($board[$i] !== '.') {
            $onBoard[$board[$i]] = true;
            $cells[] = [intdiv($i, WG_SIZE), $i % WG_SIZE, $board[$i]];
        }
    }
    $have = count_chars($rack, 1);
    $found = [];
    foreach (array_keys(sq_lang($lang) === SQ_DEFAULT ? wt_words() : sq_pack($lang)['words']) as $w) {
        $w = (string) $w;
        $need = 0;
        $ok = true;
        foreach (count_chars($w, 1) as $byte => $n) {   // letters the rack can't supply must come from the board
            $short = $n - ($have[$byte] ?? 0);
            if ($short > 0) {
                if (!isset($onBoard[chr($byte)])) {
                    $ok = false;
                    break;
                }
                $need += $short;
            }
        }
        if (!$ok || $need >= strlen($w)) {
            continue;
        }
        foreach ($cells as [$r, $c, $ch]) {
            for ($i = 0; $i < strlen($w); $i++) {
                if ($w[$i] !== $ch) {
                    continue;
                }
                foreach (['a' => [0, 1], 'd' => [1, 0]] as $dir => [$dr, $dc]) {
                    $sr = $r - $dr * $i;
                    $sc = $c - $dc * $i;
                    $key = "$w:$sr:$sc:$dir";
                    if (isset($found[$key]) || $sr < 0 || $sc < 0) {
                        continue;
                    }
                    $m = wd_check($board, $rack, $w, $sr, $sc, $dir, $lang);
                    if ($m['ok']) {
                        $found[$key] = ['word' => $w, 'row' => $sr, 'col' => $sc, 'dir' => $dir, 'points' => (int) $m['points']];
                    }
                }
            }
        }
    }
    $list = array_values($found);
    usort($list, fn (array $a, array $b): int => [$b['points'], $a['word'], $a['row'], $a['col'], $a['dir']] <=> [$a['points'], $b['word'], $b['row'], $b['col'], $b['dir']]);
    return $list;
}

/** The computer's choice from its legal moves (best first): hard takes the best, medium the middle one, easy the lowest. */
function wd_cpu_choice(array $moves, string $level): ?array
{
    if ($moves === []) {
        return null;
    }
    $i = match ($level) {
        'hard' => 0,
        'medium' => intdiv(count($moves), 2),
        default => count($moves) - 1,
    };
    return $moves[$i];
}

/** Who won from the final scores, as the learner sees it. */
function wd_result(int $me, int $cpu): string
{
    return $me > $cpu ? 'won' : ($me < $cpu ? 'lost' : 'draw');
}

/* --- duels for learners ------------------------------------------------------------------------------------------- */

function wd_game(array $profile, string $id): ?array
{
    return db_one('SELECT * FROM mg_wordduel_games WHERE id = ? AND learner_id = ?', [$id, $profile['id']]);
}

/** The learner's unfinished duel, if any. */
function wd_active(array $profile): ?array
{
    return db_one("SELECT * FROM mg_wordduel_games WHERE learner_id = ? AND status = 'active' ORDER BY started_at DESC LIMIT 1", [$profile['id']]);
}

/** Start a duel at a level in a language pack; an unfinished duel is closed first (its result stands at the current scores). */
function wd_start(array $profile, string $level, string $lang = SQ_DEFAULT): ?string
{
    $lang = sq_lang($lang);
    if (!in_array($level, WD_LEVELS, true)) {
        return null;
    }
    if (($old = wd_active($profile)) !== null) {
        wd_end($profile, $old);
    }
    $seed = random_int(1, 0x7fffffff);
    $s = wd_new_state($seed, $lang);
    $id = uuid7();
    db_exec('INSERT INTO mg_wordduel_games (id, learner_id, org_id, level, lang, seed, board, rack, cpu_rack, bag) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $profile['id'], $profile['org_id'], $level, $lang, $seed, $s['board'], $s['rack'], $s['cpu_rack'], $s['bag']]);
    return $id;
}

/** Close a duel and record the learning event. */
function wd_end(array $profile, array $g): void
{
    $result = wd_result((int) $g['score'], (int) $g['cpu_score']);
    $n = db_exec("UPDATE mg_wordduel_games SET status = 'finished', result = ?, finished_at = UTC_TIMESTAMP(3) WHERE id = ? AND status = 'active'", [$result, $g['id']]);
    if ($n > 0) {
        learning_event($profile, 'mindgames', 'completed', 'wordduel', (string) $g['id'], $result === 'won', min(1, (int) $g['score'] / 100), 0, ['level' => $g['level'], 'lang' => sq_lang($g['lang'] ?? null), 'result' => $result]);
    }
}

/** True when the duel should end: rounds used, tiles exhausted, or both sides stuck. */
function wd_over(array $g): bool
{
    return (int) $g['round'] >= WD_ROUNDS || (int) $g['idle'] >= WD_IDLE_END
        || ($g['bag'] === '' && ($g['rack'] === '' || $g['cpu_rack'] === ''));
}

/** Apply one side's turn to the in-memory duel and log it. $who 'me' or 'cpu'; $move null = swap (or pass if the bag is empty). */
function wd_apply(array $g, string $who, ?array $move, int $ply): array
{
    $rackKey = $who === 'me' ? 'rack' : 'cpu_rack';
    $scoreKey = $who === 'me' ? 'score' : 'cpu_score';
    if ($move === null) {
        $kind = $g['bag'] === '' ? 'pass' : 'swap';
        if ($kind === 'swap') {
            $pool = $g['bag'] . $g[$rackKey];
            $g[$rackKey] = substr($pool, 0, WG_RACK);
            $g['bag'] = (string) substr($pool, WG_RACK);
        }
        $g['idle'] = (int) $g['idle'] + 1;
        db_exec('INSERT INTO mg_wordduel_moves (game_id, ply, who, kind) VALUES (?, ?, ?, ?)', [$g['id'], $ply, $who, $kind]);
        return $g;
    }
    $need = WG_RACK - strlen($move['rack']);
    $g['board'] = $move['board'];
    $g[$rackKey] = $move['rack'] . substr($g['bag'], 0, $need);
    $g['bag'] = (string) substr($g['bag'], $need);
    $g[$scoreKey] = (int) $g[$scoreKey] + (int) $move['points'];
    $g['idle'] = 0;
    db_exec("INSERT INTO mg_wordduel_moves (game_id, ply, who, kind, word, row_no, col_no, dir, points) VALUES (?, ?, ?, 'play', ?, ?, ?, ?, ?)",
        [$g['id'], $ply, $who, $move['words'][0], $move['row'] + 1, $move['col'] + 1, $move['dir'], $move['points']]);
    return $g;
}

/**
 * The learner's turn (a word, a swap or a pass), then the computer's reply.
 * $input: action 'play' (word, row and col 1-based, dir) or 'swap'.
 * @return array{ok:bool, reason?:string, points?:int, words?:list<string>, cross?:string, cpu?:array{kind:string, word?:string, points?:int}}
 */
function wd_play(array $profile, string $id, array $input): array
{
    $g = wd_game($profile, $id);
    if ($g === null || $g['status'] !== 'active') {
        return ['ok' => false, 'reason' => 'finished'];
    }
    $lang = sq_lang($g['lang'] ?? null);
    $mine = null;
    if (($input['action'] ?? 'play') !== 'swap') {
        $row = (int) ($input['row'] ?? 0) - 1;
        $col = (int) ($input['col'] ?? 0) - 1;
        $dir = (string) ($input['dir'] ?? 'a');
        $typed = (string) ($input['word'] ?? '');
        $word = $lang === SQ_DEFAULT ? $typed : sq_encode($lang, $typed);   // the pack's letters → engine codes
        if ($word === null) {
            return ['ok' => false, 'reason' => 'format'];
        }
        $mine = wd_check($g['board'], $g['rack'], $word, $row, $col, $dir, $lang);
        if (!$mine['ok']) {
            return $mine;
        }
        $mine += ['row' => $row, 'col' => $col, 'dir' => $dir];
    }
    $ply = (int) db_one('SELECT COALESCE(MAX(ply), 0) AS n FROM mg_wordduel_moves WHERE game_id = ?', [$g['id']])['n'];
    $cpuNote = null;
    $g = db_tx(function () use ($g, $mine, $ply, $lang, &$cpuNote): array {
        $g = wd_apply($g, 'me', $mine, $ply + 1);
        if (!($g['bag'] === '' && $g['rack'] === '')) {
            $pick = wd_cpu_choice(wd_moves_for($g['board'], $g['cpu_rack'], $lang), (string) $g['level']);
            $cpuMove = null;
            if ($pick !== null) {
                $cpuMove = wd_check($g['board'], $g['cpu_rack'], $pick['word'], $pick['row'], $pick['col'], $pick['dir'], $lang) + ['row' => $pick['row'], 'col' => $pick['col'], 'dir' => $pick['dir']];
            }
            $g = wd_apply($g, 'cpu', $cpuMove, $ply + 2);
            $cpuNote = $cpuMove === null ? ['kind' => $g['bag'] === '' ? 'pass' : 'swap'] : ['kind' => 'play', 'word' => $cpuMove['words'][0], 'points' => $cpuMove['points']];
        }
        $g['round'] = (int) $g['round'] + 1;
        db_exec('UPDATE mg_wordduel_games SET board = ?, rack = ?, cpu_rack = ?, bag = ?, round = ?, score = ?, cpu_score = ?, idle = ? WHERE id = ?',
            [$g['board'], $g['rack'], $g['cpu_rack'], $g['bag'], $g['round'], $g['score'], $g['cpu_score'], $g['idle'], $g['id']]);
        return $g;
    });
    if (wd_over($g)) {
        wd_end($profile, $g);
    }
    return ['ok' => true, 'points' => $mine['points'] ?? 0, 'words' => $mine['words'] ?? [], 'cpu' => $cpuNote];
}

/** Resign: the duel ends now and counts as a loss whatever the score. */
function wd_resign(array $profile, string $id): bool
{
    $g = wd_game($profile, $id);
    if ($g === null || $g['status'] !== 'active') {
        return false;
    }
    db_exec("UPDATE mg_wordduel_games SET status = 'finished', result = 'lost', finished_at = UTC_TIMESTAMP(3) WHERE id = ? AND status = 'active'", [$id]);
    learning_event($profile, 'mindgames', 'completed', 'wordduel', $id, false, min(1, (int) $g['score'] / 100), 0, ['level' => $g['level'], 'lang' => sq_lang($g['lang'] ?? null), 'result' => 'resigned']);
    return true;
}

function wd_moves(string $gameId): array
{
    return db_all('SELECT * FROM mg_wordduel_moves WHERE game_id = ? ORDER BY ply', [$gameId]);
}

/** Wins, losses and draws so far. */
function wd_record(array $profile): array
{
    $r = db_one("SELECT SUM(result = 'won') AS won, SUM(result = 'lost') AS lost, SUM(result = 'draw') AS drawn FROM mg_wordduel_games WHERE learner_id = ? AND status = 'finished'", [$profile['id']]);
    return ['won' => (int) ($r['won'] ?? 0), 'lost' => (int) ($r['lost'] ?? 0), 'drawn' => (int) ($r['drawn'] ?? 0)];
}

/** The learner's most recent finished duels. */
function wd_recent(array $profile, int $limit = 5): array
{
    return db_all("SELECT id, level, lang, score, cpu_score, result, finished_at FROM mg_wordduel_games WHERE learner_id = ? AND status = 'finished' ORDER BY finished_at DESC LIMIT " . max(1, min(20, $limit)), [$profile['id']]);
}
