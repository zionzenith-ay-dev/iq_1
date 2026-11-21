<?php
/**
 * IQSkool — word tiles (an original IQSkool game): each day everyone gets the same seven letter tiles, taken from a
 * seven-letter word in the reviewed, child-safe list (content/mindgames/words/words-en.txt). Make words of three or
 * more letters, using each tile once per word. Points: 3 letters 1, 4 → 2, 5 → 4, 6 → 6, 7 → 10 (all seven tiles).
 * Words are checked on the server; each counts once per learner per day (mg_word_finds).
 * Spec: content/mindgames/words/README.md · ARCHITECTURE.md §7.4 (original game, no third-party brand)
 */
declare(strict_types=1);

const WT_POINTS = [3 => 1, 4 => 2, 5 => 4, 6 => 6, 7 => 10];
const WT_MIN_ANSWERS = 12;

/** The word list as a set (word => true): lower-case, 3–7 letters. */
function wt_words(): array
{
    static $set = null;
    if ($set === null) {
        $set = [];
        foreach (file(IQS_ROOT . '/content/mindgames/words/words-en.txt', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            foreach (preg_split('/\s+/', trim($line)) ?: [] as $w) {
                if (preg_match('/^[a-z]{3,7}$/', $w)) {
                    $set[$w] = true;
                }
            }
        }
    }
    return $set;
}

/** Can $word be made from $letters (each tile at most once)? */
function wt_fits(string $word, string $letters): bool
{
    $have = count_chars($letters, 1);
    foreach (count_chars($word, 1) as $ch => $n) {
        if (($have[$ch] ?? 0) < $n) {
            return false;
        }
    }
    return true;
}

/** Every listed word that can be made from the letters, longest first. */
function wt_answers(string $letters): array
{
    $out = array_values(array_filter(array_keys(wt_words()), fn ($w) => wt_fits($w, $letters)));
    usort($out, fn ($a, $b) => strlen($b) <=> strlen($a) ?: strcmp($a, $b));
    return $out;
}

/**
 * The board for a date: the same for everyone. The seed word is picked from seven-letter words that make at least
 * WT_MIN_ANSWERS words; the tiles are its letters in a shuffled (but fixed for the day) order.
 * @return array{date:string, letters:string, answers:list<string>, max:int}
 */
function wt_board(string $date): array
{
    static $boards = [];
    if (isset($boards[$date])) {
        return $boards[$date];
    }
    $seeds = array_values(array_filter(array_keys(wt_words()), fn ($w) => strlen($w) === 7 && count(array_unique(str_split($w))) >= 5));
    sort($seeds);
    $n = count($seeds);
    $start = $n > 0 ? hexdec(substr(hash('sha256', "wordtiles:$date"), 0, 8)) % $n : 0;
    $pick = null;
    for ($i = 0; $i < $n; $i++) {
        $cand = $seeds[($start + $i) % $n];
        if (count(wt_answers($cand)) >= WT_MIN_ANSWERS) {
            $pick = $cand;
            break;
        }
    }
    $pick ??= $seeds[$start] ?? 'teacher';
    $tiles = str_split($pick);
    mt_srand((int) hexdec(substr(hash('sha256', "tiles:$date"), 0, 7)));
    for ($i = count($tiles) - 1; $i > 0; $i--) {
        $j = mt_rand(0, $i);
        [$tiles[$i], $tiles[$j]] = [$tiles[$j], $tiles[$i]];
    }
    mt_srand();
    $answers = wt_answers($pick);
    return $boards[$date] = ['date' => $date, 'letters' => implode('', $tiles), 'answers' => $answers,
                             'max' => array_sum(array_map(fn ($w) => WT_POINTS[strlen($w)], $answers))];
}

function wt_points(string $word): int
{
    return WT_POINTS[strlen($word)] ?? 0;
}

/** Words the learner has found on a day's board, in the order found. */
function wt_found(array $profile, string $date): array
{
    return db_all('SELECT word, points FROM mg_word_finds WHERE learner_id = ? AND board_date = ? ORDER BY found_at', [$profile['id'], $date]);
}

/**
 * Try a word on today's board.
 * @return array{ok:bool, reason?:string, points?:int}  reason: short | letters | unknown | already
 */
function wt_try(array $profile, string $date, string $word): array
{
    $word = strtolower(trim($word));
    $board = wt_board($date);
    if (!preg_match('/^[a-z]{3,7}$/', $word)) {
        return ['ok' => false, 'reason' => 'short'];
    }
    if (!wt_fits($word, $board['letters'])) {
        return ['ok' => false, 'reason' => 'letters'];
    }
    if (!isset(wt_words()[$word])) {
        return ['ok' => false, 'reason' => 'unknown'];
    }
    $points = wt_points($word);
    if (db_exec('INSERT IGNORE INTO mg_word_finds (learner_id, board_date, word, points, org_id) VALUES (?, ?, ?, ?, ?)', [$profile['id'], $date, $word, $points, $profile['org_id']]) === 0) {
        return ['ok' => false, 'reason' => 'already'];
    }
    learning_event($profile, 'mindgames', 'completed', 'word', "words:$date:$word", true, $points / 10, 0, ['letters' => strlen($word)]);
    return ['ok' => true, 'points' => $points];
}
