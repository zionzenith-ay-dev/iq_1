<?php
/**
 * IQSkool — Sqrabble language packs (PL-085). Sqrabble (code name wordduel) is IQSkool's own word board game; each
 * pack gives it a word list, letter values and a 100-tile bag: English and Naija Pidgin use the built-in English
 * letters (WG_VALUES, WG_BAG), and French, Yorùbá, Hausa and Igbo have their own (content/mindgames/words/
 * sqrabble-packs.json). The board engine works on one byte per square, so a letter outside a–z (Yorùbá ẹ ọ ṣ, Hausa
 * ɓ ɗ ƙ, Igbo ị ọ ụ ṅ) is stored as a one-byte code (an upper-case ASCII letter) and shown as the real letter.
 * Tone marks are ignored on tiles in every pack, and all accents in French ("élève" is played as ELEVE).
 * Spec: content/mindgames/words/README.md · Step 2.2 · includes/games/wordduel_functions.php
 */
declare(strict_types=1);

const SQ_DEFAULT = 'en';

/**
 * Every pack, as listed in the packs file, in its order.
 * @return array<string, array{name:string, native:string, status:string, strip:string, words:list<string>, builtin?:bool, builtin_letters?:bool, codes?:array<string,string>, letters?:list<array{0:string,1:int,2:int}>}>
 */
function sq_packs(): array
{
    static $packs = null;
    if ($packs === null) {
        $raw = json_decode((string) @file_get_contents(IQS_ROOT . '/content/mindgames/words/sqrabble-packs.json'), true);
        $packs = is_array($raw['packs'] ?? null) ? $raw['packs'] : [];
        $packs += [SQ_DEFAULT => ['name' => 'English', 'native' => 'English', 'status' => 'reviewed', 'strip' => 'all', 'words' => ['words-en.txt'], 'builtin' => true]];
    }
    return $packs;
}

/** A known pack code, or the default. */
function sq_lang(?string $lang): string
{
    return is_string($lang) && isset(sq_packs()[$lang]) ? $lang : SQ_DEFAULT;
}

/** Lower-case $text and drop the marks the pack ignores on tiles: every accent ('all') or tone marks only ('tones'). */
function sq_strip(string $text, string $mode): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $d = class_exists('Normalizer') ? (string) Normalizer::normalize($text, Normalizer::FORM_D) : $text;
    $d = $mode === 'all' ? (string) preg_replace('/\p{Mn}/u', '', $d) : (string) preg_replace('/[\x{0300}\x{0301}\x{0304}]/u', '', $d);
    return class_exists('Normalizer') ? (string) Normalizer::normalize($d, Normalizer::FORM_C) : $d;
}

/**
 * The playable pack: words (as engine codes), letter values and tile bag by code, and the code ⇄ letter maps.
 * @return array{lang:string, words:array<string,true>, values:array<string,int>, bag:string, to_code:array<string,string>, to_letter:array<string,string>}
 */
function sq_pack(string $lang): array
{
    static $cache = [];
    $lang = sq_lang($lang);
    if (isset($cache[$lang])) {
        return $cache[$lang];
    }
    $p = sq_packs()[$lang];
    if (!empty($p['builtin']) || !empty($p['builtin_letters'])) {
        $values = WG_VALUES;
        $bag = WG_BAG;
        $toCode = array_combine(array_keys(WG_VALUES), array_keys(WG_VALUES));
    } else {
        $values = [];
        $bag = '';
        $toCode = [];
        foreach ((array) ($p['letters'] ?? []) as [$letter, $value, $count]) {
            $code = (string) (($p['codes'] ?? [])[$letter] ?? $letter);
            $toCode[(string) $letter] = $code;
            $values[$code] = (int) $value;
            $bag .= str_repeat($code, (int) $count);
        }
    }
    $words = [];
    if (!empty($p['builtin'])) {
        $words = wt_words();
    } else {
        foreach ((array) $p['words'] as $file) {
            $words += $file === 'words-en.txt' ? wt_words() : sq_read_words($file, $toCode, (string) $p['strip']);
        }
    }
    return $cache[$lang] = ['lang' => $lang, 'words' => $words, 'values' => $values, 'bag' => $bag, 'to_code' => $toCode, 'to_letter' => array_flip($toCode)];
}

/**
 * Read a pack's word file (real spelling, 3–7 tiles, '#' notes) into a set of engine codes.
 * @param array<string,string> $toCode
 * @return array<string,true>
 */
function sq_read_words(string $file, array $toCode, string $strip): array
{
    $set = [];
    foreach (file(IQS_ROOT . '/content/mindgames/words/' . basename($file), FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        foreach (preg_split('/\s+/u', trim($line)) ?: [] as $w) {
            $code = sq_encode_with($w, $toCode, $strip);
            if ($code !== null) {
                $set[$code] = true;
            }
        }
    }
    return $set;
}

/** @param array<string,string> $toCode */
function sq_encode_with(string $word, array $toCode, string $strip): ?string
{
    $out = '';
    foreach (mb_str_split(sq_strip($word, $strip), 1, 'UTF-8') as $ch) {
        if (!isset($toCode[$ch])) {
            return null;
        }
        $out .= $toCode[$ch];
    }
    return strlen($out) >= 3 && strlen($out) <= 7 ? $out : null;
}

/** A typed word in a pack's letters → its engine code (null when a letter is not in the pack or the length is wrong). */
function sq_encode(string $lang, string $word): ?string
{
    $pack = sq_pack($lang);
    return sq_encode_with($word, $pack['to_code'], (string) sq_packs()[$pack['lang']]['strip']);
}

/** Engine codes → the pack's letters, in capitals (board, rack, words in messages and the move list). */
function sq_display(string $lang, string $codes): string
{
    $map = sq_pack($lang)['to_letter'];
    $out = '';
    foreach (str_split($codes) as $c) {
        $out .= mb_strtoupper($map[$c] ?? $c, 'UTF-8');
    }
    return $out;
}

/** A seeded shuffle of the pack's bag (the same for the same seed and pack). */
function sq_bag(string $lang, int $seed): string
{
    $tiles = str_split(sq_pack($lang)['bag']);
    mt_srand($seed);
    for ($i = count($tiles) - 1; $i > 0; $i--) {
        $j = mt_rand(0, $i);
        [$tiles[$i], $tiles[$j]] = [$tiles[$j], $tiles[$i]];
    }
    mt_srand();
    return implode('', $tiles);
}

/** The opening word for a seed: a 5-tile word from the pack (4 or 3 tiles when it has none). */
function sq_opening(string $lang, int $seed): string
{
    $words = array_map('strval', array_keys(sq_pack($lang)['words']));
    foreach ([5, 4, 3] as $len) {
        $pick = array_values(array_filter($words, fn (string $w): bool => strlen($w) === $len));
        if ($pick !== []) {
            sort($pick);
            return $pick[$seed % count($pick)];
        }
    }
    return 'learn';
}

/** The letters that need a tile button (outside a–z), in the pack's own order, shown in capitals. @return list<string> */
function sq_special_letters(string $lang): array
{
    $out = [];
    foreach (sq_pack($lang)['to_code'] as $letter => $code) {
        if (!preg_match('/^[a-z]$/', (string) $letter)) {
            $out[] = mb_strtoupper((string) $letter, 'UTF-8');
        }
    }
    return $out;
}
