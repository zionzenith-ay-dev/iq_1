<?php
/**
 * IQSkool — Q-Code Quest: a tiny programming language for a grid robot, replayed on the server (the browser never
 * decides whether a level is solved). Commands: F (forward), L (turn left), R (turn right); in worlds that allow
 * loops, "3F" repeats a command and "2(FR)" repeats a group, nested up to three levels. Levels live in
 * content/mindgames/qcode/levels.json. Progress uses mg_quest_progress with level codes "qcode:<world>:<n>".
 * Spec: content/mindgames/qcode/README.md · ARCHITECTURE.md §7 (server-authoritative)
 */
declare(strict_types=1);

const QC_MAX_STEPS = 120;
const QC_MAX_PROGRAM = 60;
const QC_DIRS = [[0, 1], [1, 0], [0, -1], [-1, 0]];   // east, south, west, north (row, col deltas)

function qc_levels(): array
{
    static $data = null;
    $data ??= json_decode((string) file_get_contents(IQS_ROOT . '/content/mindgames/qcode/levels.json'), true) ?: ['worlds' => []];
    return $data['worlds'];
}

/** [world, level] by codes, or null. */
function qc_level(string $world, int $n): ?array
{
    foreach (qc_levels() as $w) {
        if ($w['code'] === $world && isset($w['levels'][$n - 1])) {
            return [$w, $w['levels'][$n - 1]];
        }
    }
    return null;
}

/**
 * Expand a program into a list of F/L/R steps, or return an error code: 'empty', 'too_long', 'bad_char',
 * 'no_loops' (repeats used where not allowed), 'unbalanced', 'too_many_steps'.
 * @return list<string>|string
 */
function qc_expand(string $program, bool $allowRepeat): array|string
{
    $src = strtoupper(preg_replace('/\s+/', '', $program) ?? '');
    if ($src === '') {
        return 'empty';
    }
    if (strlen($src) > QC_MAX_PROGRAM) {
        return 'too_long';
    }
    if (preg_match('/[^FLR0-9()]/', $src)) {
        return 'bad_char';
    }
    if (!$allowRepeat && preg_match('/[0-9()]/', $src)) {
        return 'no_loops';
    }
    $pos = 0;
    $parse = function (int $depth) use (&$parse, $src, &$pos): array|string {
        $out = [];
        while ($pos < strlen($src)) {
            $ch = $src[$pos];
            if ($ch === ')') {
                return $depth > 0 ? $out : 'unbalanced';
            }
            $times = 1;
            if (ctype_digit($ch)) {
                $num = '';
                while ($pos < strlen($src) && ctype_digit($src[$pos])) {
                    $num .= $src[$pos++];
                }
                $times = (int) $num;
                if ($times < 1 || $times > 20 || $pos >= strlen($src)) {
                    return 'unbalanced';
                }
                $ch = $src[$pos];
            }
            if ($ch === '(') {
                if ($depth >= 3) {
                    return 'unbalanced';
                }
                $pos++;
                $body = $parse($depth + 1);
                if (is_string($body) || $pos >= strlen($src) || $src[$pos] !== ')') {
                    return 'unbalanced';
                }
                $pos++;
            } elseif (in_array($ch, ['F', 'L', 'R'], true)) {
                $body = [$ch];
                $pos++;
            } else {
                return 'unbalanced';
            }
            for ($i = 0; $i < $times; $i++) {
                array_push($out, ...$body);
                if (count($out) > QC_MAX_STEPS) {
                    return 'too_many_steps';
                }
            }
        }
        return $depth === 0 ? $out : 'unbalanced';
    };
    return $parse(0);
}

/**
 * Run steps on a grid. The robot stops at a wall or the edge ("crashed"), and wins when it stands on G after the last
 * step. Returns the outcome and the path for drawing.
 * @return array{outcome:string, path:list<array{int,int}>, at:array{int,int}}
 */
function qc_run(array $grid, array $steps): array
{
    $r = $c = 0;
    foreach ($grid as $ri => $row) {
        if (($ci = strpos($row, 'S')) !== false) {
            [$r, $c] = [$ri, $ci];
        }
    }
    $dir = 0;
    $path = [[$r, $c]];
    foreach ($steps as $s) {
        if ($s === 'L') {
            $dir = ($dir + 3) % 4;
        } elseif ($s === 'R') {
            $dir = ($dir + 1) % 4;
        } else {
            [$nr, $nc] = [$r + QC_DIRS[$dir][0], $c + QC_DIRS[$dir][1]];
            if (!isset($grid[$nr]) || $nc < 0 || $nc >= strlen($grid[$nr]) || $grid[$nr][$nc] === '#') {
                return ['outcome' => 'crashed', 'path' => $path, 'at' => [$r, $c]];
            }
            [$r, $c] = [$nr, $nc];
            $path[] = [$r, $c];
        }
    }
    return ['outcome' => ($grid[$r][$c] ?? '') === 'G' ? 'solved' : 'short', 'path' => $path, 'at' => [$r, $c]];
}

/** Stars for a solved program: 3 within par characters, 2 within par + 3, otherwise 1. */
function qc_stars(string $program, int $par): int
{
    $len = strlen(preg_replace('/\s+/', '', $program) ?? '');
    return $len <= $par ? 3 : ($len <= $par + 3 ? 2 : 1);
}

/** Is level $n of a world open? Level 1 always; later ones after the previous level has a star. */
function qc_is_open(array $progress, string $world, int $n): bool
{
    return $n === 1 || (int) ($progress["qcode:$world:" . ($n - 1)]['stars'] ?? 0) > 0;
}

function qc_progress(array $profile): array
{
    $out = [];
    foreach (db_all("SELECT level_code, stars, best_score, attempts FROM mg_quest_progress WHERE learner_id = ? AND level_code LIKE 'qcode:%'", [$profile['id']]) as $r) {
        $out[$r['level_code']] = $r;
    }
    return $out;
}

/**
 * Check a learner's program for a level. Records attempts and best stars, logs a learning event.
 * @return array{ok:bool, error?:string, outcome?:string, stars?:int, path?:array}
 */
function qc_submit(array $profile, string $world, int $n, string $program): array
{
    $found = qc_level($world, $n);
    if ($found === null || !qc_is_open(qc_progress($profile), $world, $n)) {
        return ['ok' => false, 'error' => 'locked'];
    }
    [$w, $level] = $found;
    $steps = qc_expand($program, (bool) $w['repeat']);
    if (is_string($steps)) {
        return ['ok' => false, 'error' => $steps];
    }
    $run = qc_run($level['grid'], $steps);
    $stars = $run['outcome'] === 'solved' ? qc_stars($program, (int) $level['par']) : 0;
    $code = "qcode:$world:$n";
    db_exec('INSERT INTO mg_quest_progress (learner_id, level_code, org_id, stars, best_score, attempts, completed_at) VALUES (?, ?, ?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE stars = GREATEST(stars, VALUES(stars)), best_score = GREATEST(best_score, VALUES(best_score)), attempts = attempts + 1,
             completed_at = COALESCE(completed_at, VALUES(completed_at))',
        [$profile['id'], $code, $profile['org_id'], $stars, $stars, $stars > 0 ? gmdate('Y-m-d H:i:s') : null]);
    learning_event($profile, 'mindgames', $stars > 0 ? 'completed' : 'attempted', 'qcode_level', $code, $stars > 0, $stars / 3, 0, ['steps' => count($steps)]);
    return ['ok' => true, 'outcome' => $run['outcome'], 'stars' => $stars, 'path' => $run['path']];
}
