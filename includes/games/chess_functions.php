<?php
/**
 * IQSkool — chess rules and the computer opponent (server-authoritative; step 2.2 single-player).
 * Pure functions, no database: positions are FEN strings; moves are "e2e4" (plus a promotion letter, e.g. "e7e8q").
 * Covers every rule a game needs: legal moves (pins and checks), castling, en passant, promotion, checkmate, stalemate,
 * the fifty-move rule and insufficient material. The computer is a small alpha-beta search with three levels.
 * Board: 64 squares, index 0 = a8 … 63 = h1 (FEN order). White pieces upper case, black lower case, '.' empty.
 * Spec: docs/ARCHITECTURE.md §8.5 · tests/Unit/ChessFunctionsTest.php
 */
declare(strict_types=1);

const CHESS_START = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';
const CHESS_VALUES = ['p' => 100, 'n' => 320, 'b' => 330, 'r' => 500, 'q' => 900, 'k' => 0];
/** Computer levels: search depth and how often (per cent) it plays a random legal move instead. */
const CHESS_LEVELS = [1 => ['name' => 'Beginner', 'depth' => 1, 'random' => 35, 'rating' => 800],
                      2 => ['name' => 'Learner', 'depth' => 2, 'random' => 10, 'rating' => 1100],
                      3 => ['name' => 'Challenger', 'depth' => 3, 'random' => 0, 'rating' => 1400]];

/** Square name ("e4") => index, or -1. */
function chess_sq(string $name): int
{
    if (!preg_match('/^[a-h][1-8]$/', $name)) {
        return -1;
    }
    return (8 - (int) $name[1]) * 8 + (ord($name[0]) - 97);
}

function chess_name(int $i): string
{
    return chr(97 + $i % 8) . (8 - intdiv($i, 8));
}

/** @return array{b:list<string>, turn:string, castle:string, ep:int, half:int, full:int} */
function chess_parse(string $fen): array
{
    $parts = preg_split('/\s+/', trim($fen)) ?: [];
    $b = [];
    foreach (str_split($parts[0] ?? '') as $c) {
        if ($c === '/') {
            continue;
        }
        if (ctype_digit($c)) {
            for ($k = 0; $k < (int) $c; $k++) {
                $b[] = '.';
            }
        } else {
            $b[] = $c;
        }
    }
    if (count($b) !== 64) {
        throw new InvalidArgumentException('Bad FEN board');
    }
    $ep = ($parts[3] ?? '-') === '-' ? -1 : chess_sq($parts[3]);
    return ['b' => $b, 'turn' => ($parts[1] ?? 'w') === 'b' ? 'b' : 'w', 'castle' => ($parts[2] ?? '-') === '-' ? '' : $parts[2],
            'ep' => $ep, 'half' => (int) ($parts[4] ?? 0), 'full' => max(1, (int) ($parts[5] ?? 1))];
}

function chess_fen(array $s): string
{
    $rows = [];
    for ($r = 0; $r < 8; $r++) {
        $row = '';
        $empty = 0;
        for ($f = 0; $f < 8; $f++) {
            $p = $s['b'][$r * 8 + $f];
            if ($p === '.') {
                $empty++;
                continue;
            }
            $row .= ($empty ? (string) $empty : '') . $p;
            $empty = 0;
        }
        $rows[] = $row . ($empty ? (string) $empty : '');
    }
    return implode('/', $rows) . ' ' . $s['turn'] . ' ' . ($s['castle'] === '' ? '-' : $s['castle']) . ' '
        . ($s['ep'] < 0 ? '-' : chess_name($s['ep'])) . ' ' . $s['half'] . ' ' . $s['full'];
}

function chess_color(string $p): string
{
    return $p === '.' ? '' : (ctype_upper($p) ? 'w' : 'b');
}

/** Is square $i attacked by side $by? */
function chess_attacked(array $b, int $i, string $by): bool
{
    $r = intdiv($i, 8);
    $f = $i % 8;
    $at = function (int $rr, int $ff) use ($b): string {
        return $rr >= 0 && $rr < 8 && $ff >= 0 && $ff < 8 ? $b[$rr * 8 + $ff] : '';
    };
    $own = fn (string $p): bool => $p !== '.' && $p !== '' && chess_color($p) === $by;
    $is = fn (string $p, string $type): bool => $own($p) && strtolower($p) === $type;
    // Pawns: white pawns attack upwards (towards row 0), so a white pawn attacking $i sits one row below it.
    $pr = $by === 'w' ? $r + 1 : $r - 1;
    if ($is($at($pr, $f - 1), 'p') || $is($at($pr, $f + 1), 'p')) {
        return true;
    }
    foreach ([[-2, -1], [-2, 1], [-1, -2], [-1, 2], [1, -2], [1, 2], [2, -1], [2, 1]] as [$dr, $df]) {
        if ($is($at($r + $dr, $f + $df), 'n')) {
            return true;
        }
    }
    foreach ([[-1, -1], [-1, 0], [-1, 1], [0, -1], [0, 1], [1, -1], [1, 0], [1, 1]] as [$dr, $df]) {
        if ($is($at($r + $dr, $f + $df), 'k')) {
            return true;
        }
    }
    foreach ([[[[-1, 0], [1, 0], [0, -1], [0, 1]], 'rq'], [[[-1, -1], [-1, 1], [1, -1], [1, 1]], 'bq']] as [$dirs, $types]) {
        foreach ($dirs as [$dr, $df]) {
            for ($k = 1; $k < 8; $k++) {
                $p = $at($r + $dr * $k, $f + $df * $k);
                if ($p === '') {
                    break;
                }
                if ($p !== '.') {
                    if ($own($p) && str_contains($types, strtolower($p))) {
                        return true;
                    }
                    break;
                }
            }
        }
    }
    return false;
}

function chess_in_check(array $s, string $side): bool
{
    $king = array_search($side === 'w' ? 'K' : 'k', $s['b'], true);
    return $king !== false && chess_attacked($s['b'], (int) $king, $side === 'w' ? 'b' : 'w');
}

/** Pseudo-legal moves for the side to move: list of [from, to, promotion piece or '']. */
function chess_pseudo(array $s): array
{
    $b = $s['b'];
    $me = $s['turn'];
    $them = $me === 'w' ? 'b' : 'w';
    $moves = [];
    for ($i = 0; $i < 64; $i++) {
        $p = $b[$i];
        if ($p === '.' || chess_color($p) !== $me) {
            continue;
        }
        $r = intdiv($i, 8);
        $f = $i % 8;
        $t = strtolower($p);
        $add = function (int $to, string $promo = '') use (&$moves, $i): void {
            $moves[] = [$i, $to, $promo];
        };
        if ($t === 'p') {
            $dir = $me === 'w' ? -1 : 1;
            $startRow = $me === 'w' ? 6 : 1;
            $lastRow = $me === 'w' ? 0 : 7;
            $one = $i + 8 * $dir;
            $promoAdd = function (int $to) use ($add, $lastRow): void {
                if (intdiv($to, 8) === $lastRow) {
                    foreach (['q', 'r', 'b', 'n'] as $pp) {
                        $add($to, $pp);
                    }
                } else {
                    $add($to);
                }
            };
            if ($one >= 0 && $one < 64 && $b[$one] === '.') {
                $promoAdd($one);
                $two = $i + 16 * $dir;
                if ($r === $startRow && $b[$two] === '.') {
                    $add($two);
                }
            }
            foreach ([-1, 1] as $df) {
                $ff = $f + $df;
                $rr = $r + $dir;
                if ($ff < 0 || $ff > 7 || $rr < 0 || $rr > 7) {
                    continue;
                }
                $to = $rr * 8 + $ff;
                if (chess_color($b[$to]) === $them || $to === $s['ep']) {
                    $promoAdd($to);
                }
            }
            continue;
        }
        $steps = ['n' => [[-2, -1], [-2, 1], [-1, -2], [-1, 2], [1, -2], [1, 2], [2, -1], [2, 1]],
                  'k' => [[-1, -1], [-1, 0], [-1, 1], [0, -1], [0, 1], [1, -1], [1, 0], [1, 1]]][$t] ?? null;
        if ($steps !== null) {
            foreach ($steps as [$dr, $df]) {
                $rr = $r + $dr;
                $ff = $f + $df;
                if ($rr >= 0 && $rr < 8 && $ff >= 0 && $ff < 8 && chess_color($b[$rr * 8 + $ff]) !== $me) {
                    $add($rr * 8 + $ff);
                }
            }
        } else {
            $dirs = ['b' => [[-1, -1], [-1, 1], [1, -1], [1, 1]], 'r' => [[-1, 0], [1, 0], [0, -1], [0, 1]],
                     'q' => [[-1, -1], [-1, 1], [1, -1], [1, 1], [-1, 0], [1, 0], [0, -1], [0, 1]]][$t];
            foreach ($dirs as [$dr, $df]) {
                for ($k = 1; $k < 8; $k++) {
                    $rr = $r + $dr * $k;
                    $ff = $f + $df * $k;
                    if ($rr < 0 || $rr > 7 || $ff < 0 || $ff > 7) {
                        break;
                    }
                    $c = chess_color($b[$rr * 8 + $ff]);
                    if ($c === $me) {
                        break;
                    }
                    $add($rr * 8 + $ff);
                    if ($c === $them) {
                        break;
                    }
                }
            }
        }
        if ($t === 'k') {   // castling: rights kept, squares between empty, king not in, through or into check
            $home = $me === 'w' ? 60 : 4;
            if ($i === $home && !chess_attacked($b, $home, $them)) {
                $rights = $me === 'w' ? ['K' => [61, 62], 'Q' => [59, 58, 57]] : ['k' => [5, 6], 'q' => [3, 2, 1]];
                foreach ($rights as $flag => $between) {
                    if (!str_contains($s['castle'], $flag)) {
                        continue;
                    }
                    $clear = true;
                    foreach ($between as $sq) {
                        $clear = $clear && $b[$sq] === '.';
                    }
                    if ($clear && !chess_attacked($b, $between[0], $them) && !chess_attacked($b, $between[1], $them)) {
                        $add($between[1]);
                    }
                }
            }
        }
    }
    return $moves;
}

/** Play a move (assumed pseudo-legal) and return the new position. */
function chess_make(array $s, array $m): array
{
    [$from, $to, $promo] = $m;
    $b = $s['b'];
    $p = $b[$from];
    $t = strtolower($p);
    $captured = $b[$to];
    $me = $s['turn'];
    if ($t === 'p' && $to === $s['ep']) {   // en passant removes the pawn behind the target square
        $b[$to + ($me === 'w' ? 8 : -8)] = '.';
        $captured = $me === 'w' ? 'p' : 'P';
    }
    $b[$to] = $promo !== '' ? ($me === 'w' ? strtoupper($promo) : $promo) : $p;
    $b[$from] = '.';
    if ($t === 'k' && abs($to - $from) === 2) {   // castling moves the rook too
        [$rf, $rt] = $to > $from ? [$to + 1, $to - 1] : [$to - 2, $to + 1];
        $b[$rt] = $b[$rf];
        $b[$rf] = '.';
    }
    $castle = $s['castle'];
    foreach ([60 => 'KQ', 4 => 'kq', 63 => 'K', 56 => 'Q', 7 => 'k', 0 => 'q'] as $sq => $flags) {
        if ($from === $sq || $to === $sq) {
            $castle = str_replace(str_split($flags), '', $castle);
        }
    }
    return ['b' => $b, 'turn' => $me === 'w' ? 'b' : 'w', 'castle' => $castle,
            'ep' => $t === 'p' && abs($to - $from) === 16 ? intdiv($from + $to, 2) : -1,
            'half' => $t === 'p' || $captured !== '.' ? 0 : $s['half'] + 1, 'full' => $s['full'] + ($me === 'b' ? 1 : 0)];
}

/** Legal moves (pseudo-legal moves that don't leave the mover's king in check). */
function chess_legal(array $s): array
{
    return array_values(array_filter(chess_pseudo($s), fn ($m) => !chess_in_check(chess_make($s, $m), $s['turn'])));
}

function chess_move_str(array $m): string
{
    return chess_name($m[0]) . chess_name($m[1]) . $m[2];
}

/** Find a legal move from text ("e2e4", "e7e8q"; a pawn reaching the last row without a letter becomes a queen). */
function chess_find_move(array $s, string $text): ?array
{
    if (!preg_match('/^([a-h][1-8])([a-h][1-8])([qrbn]?)$/', strtolower(trim($text)), $m)) {
        return null;
    }
    $from = chess_sq($m[1]);
    $to = chess_sq($m[2]);
    foreach (chess_legal($s) as $mv) {
        if ($mv[0] === $from && $mv[1] === $to && ($mv[2] === $m[3] || ($m[3] === '' && $mv[2] === 'q') || $mv[2] === '' && $m[3] === '')) {
            return $mv;
        }
    }
    return null;
}

/** 'checkmate', 'stalemate', 'fifty_moves', 'insufficient' or 'playing'. */
function chess_status(array $s): string
{
    if (chess_legal($s) === []) {
        return chess_in_check($s, $s['turn']) ? 'checkmate' : 'stalemate';
    }
    if ($s['half'] >= 100) {
        return 'fifty_moves';
    }
    $pieces = array_values(array_filter($s['b'], fn ($p) => $p !== '.' && strtolower($p) !== 'k'));
    if ($pieces === [] || (count($pieces) === 1 && in_array(strtolower($pieces[0]), ['b', 'n'], true))) {
        return 'insufficient';
    }
    return 'playing';
}

/** Static evaluation from the side to move's point of view (material plus centre and pawn advance). */
function chess_eval(array $s): int
{
    $score = 0;
    foreach ($s['b'] as $i => $p) {
        if ($p === '.') {
            continue;
        }
        $t = strtolower($p);
        $r = intdiv($i, 8);
        $f = $i % 8;
        $v = CHESS_VALUES[$t];
        $centre = 3 - (int) max(abs(3.5 - $r), abs(3.5 - $f));
        $v += $t === 'n' || $t === 'b' ? 8 * $centre : ($t === 'p' ? ($p === 'P' ? (6 - $r) : ($r - 1)) * 6 + 4 * $centre : 0);
        $score += ctype_upper($p) ? $v : -$v;
    }
    return $s['turn'] === 'w' ? $score : -$score;
}

/** Negamax with alpha-beta; captures and promotions searched first. */
function chess_search(array $s, int $depth, int $alpha, int $beta): int
{
    $moves = chess_legal($s);
    if ($moves === []) {
        return chess_in_check($s, $s['turn']) ? -100000 - $depth : 0;
    }
    if ($depth === 0) {
        return chess_eval($s);
    }
    usort($moves, fn ($a, $b) => (($s['b'][$b[1]] !== '.' ? CHESS_VALUES[strtolower($s['b'][$b[1]])] : 0) + ($b[2] !== '' ? 800 : 0))
        <=> (($s['b'][$a[1]] !== '.' ? CHESS_VALUES[strtolower($s['b'][$a[1]])] : 0) + ($a[2] !== '' ? 800 : 0)));
    foreach ($moves as $m) {
        $v = -chess_search(chess_make($s, $m), $depth - 1, -$beta, -$alpha);
        if ($v >= $beta) {
            return $beta;
        }
        $alpha = max($alpha, $v);
    }
    return $alpha;
}

/** The computer's move at a level (1–3), or null when there is none. $rand lets tests make it repeatable. */
function chess_ai_move(array $s, int $level, ?callable $rand = null): ?array
{
    $rand ??= fn (int $min, int $max): int => random_int($min, $max);
    $cfg = CHESS_LEVELS[$level] ?? CHESS_LEVELS[1];
    $moves = chess_legal($s);
    if ($moves === []) {
        return null;
    }
    if ($cfg['random'] > 0 && $rand(1, 100) <= $cfg['random']) {
        return $moves[$rand(0, count($moves) - 1)];
    }
    $best = [];
    $bestV = PHP_INT_MIN;
    foreach ($moves as $m) {
        $v = -chess_search(chess_make($s, $m), $cfg['depth'] - 1, -1000000, 1000000);
        if ($v > $bestV) {
            $bestV = $v;
            $best = [$m];
        } elseif ($v === $bestV) {
            $best[] = $m;
        }
    }
    return $best[$rand(0, count($best) - 1)];
}
