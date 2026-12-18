<?php
/** IQSkool — Unit tests for includes/games/wordduel_functions.php: Sqrabble bonus squares, scoring, computer moves and results. No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WordduelFunctionsTest extends TestCase
{
    public function test_the_bonus_squares_are_symmetric_and_do_not_overlap(): void
    {
        $this->assertSame([], array_intersect(WD_DOUBLE_WORD, WD_DOUBLE_LETTER));
        for ($r = 0; $r < WG_SIZE; $r++) {
            for ($c = 0; $c < WG_SIZE; $c++) {
                $this->assertSame(wd_bonus($r, $c), wd_bonus(WG_SIZE - 1 - $r, WG_SIZE - 1 - $c), "($r,$c)");
                $this->assertSame(wd_bonus($r, $c), wd_bonus($c, $r), "($r,$c) mirrors on the diagonal");
            }
        }
        $this->assertSame('dw', wd_bonus(2, 2));
        $this->assertSame('dl', wd_bonus(0, 0));
        $this->assertSame('', wd_bonus(5, 5));
    }

    public function test_a_new_duel_deals_seven_tiles_to_each_side(): void
    {
        $s = wd_new_state(11);
        $this->assertSame(WG_RACK, strlen($s['rack']));
        $this->assertSame(WG_RACK, strlen($s['cpu_rack']));
        $this->assertSame(strlen(WG_BAG) - 2 * WG_RACK, strlen($s['bag']));
        $this->assertSame($s, wd_new_state(11), 'the same seed gives the same duel');
    }

    public function test_computer_moves_are_legal_and_best_first(): void
    {
        $s = wd_new_state(5);
        $moves = wd_moves_for($s['board'], $s['rack']);
        $this->assertNotEmpty($moves);
        $points = array_column($moves, 'points');
        $sorted = $points;
        rsort($sorted);
        $this->assertSame($sorted, $points);
        foreach (array_slice($moves, 0, 10) as $m) {
            $this->assertArrayHasKey($m['word'], wt_words());
            $r = wd_check($s['board'], $s['rack'], $m['word'], $m['row'], $m['col'], $m['dir']);
            $this->assertTrue($r['ok'], json_encode($m));
            $this->assertSame($m['points'], $r['points']);
        }
    }

    public function test_duel_points_are_at_least_word_grid_points_and_bonuses_need_a_new_tile(): void
    {
        $s = wd_new_state(5);
        foreach (array_slice(wd_moves_for($s['board'], $s['rack']), 0, 20) as $m) {
            $g = wg_check($s['board'], $s['rack'], $m['word'], $m['row'], $m['col'], $m['dir']);
            $this->assertGreaterThanOrEqual($g['points'], $m['points'], $m['word']);
        }
        $board = str_repeat('.', WG_SIZE * WG_SIZE);
        $board[2 * WG_SIZE + 2] = 'a';     // a letter already on a double-word square scores no bonus again
        $this->assertSame(WG_VALUES['a'], wd_span_points($board, $board, 2, 2, 0, 1, 1));
        $new = $board;
        $new[2 * WG_SIZE + 3] = 'b';
        $this->assertSame(WG_VALUES['a'] + WG_VALUES['b'], wd_span_points($board, $new, 2, 2, 0, 1, 2));
        $new2 = str_repeat('.', WG_SIZE * WG_SIZE);
        $new2[2 * WG_SIZE + 2] = 'a';
        $this->assertSame(2 * WG_VALUES['a'], wd_span_points(str_repeat('.', WG_SIZE * WG_SIZE), $new2, 2, 2, 0, 1, 1), 'a new tile on a double-word square doubles the word');
    }

    public function test_the_computer_level_picks_from_its_moves(): void
    {
        $moves = [['points' => 30], ['points' => 20], ['points' => 10]];
        $this->assertSame(30, wd_cpu_choice($moves, 'hard')['points']);
        $this->assertSame(20, wd_cpu_choice($moves, 'medium')['points']);
        $this->assertSame(10, wd_cpu_choice($moves, 'easy')['points']);
        $this->assertNull(wd_cpu_choice([], 'hard'));
    }

    public function test_results_and_olympiad_groups(): void
    {
        $this->assertSame('won', wd_result(40, 39));
        $this->assertSame('lost', wd_result(10, 39));
        $this->assertSame('draw', wd_result(25, 25));
        $this->assertSame('annual', ol_group('qualifier'));
        $this->assertSame('annual', ol_group('final'));
        $this->assertSame('special', ol_group('special'));
        $this->assertSame('practice', ol_group('weekly'));
        $g = ol_contests_grouped([['kind' => 'special'], ['kind' => 'daily'], ['kind' => 'final']]);
        $this->assertSame([1, 1, 1], [count($g['annual']), count($g['special']), count($g['practice'])]);
    }

    public function test_language_packs_have_full_bags_and_valid_words(): void
    {
        $this->assertSame(['en', 'fr', 'yo', 'ha', 'ig', 'pcm'], array_keys(sq_packs()), 'PL-085: six Sqrabble languages');
        foreach (array_keys(sq_packs()) as $lang) {
            $p = sq_pack($lang);
            $this->assertNotEmpty($p['words'], $lang);
            if (!in_array($lang, ['en', 'pcm'], true)) {
                $this->assertSame(100, strlen($p['bag']), "$lang: 100 tiles");
            }
            foreach (array_keys($p['words']) as $w) {
                $w = (string) $w;
                $this->assertMatchesRegularExpression('/^[a-zA-Z]{3,7}$/', $w, "$lang: one byte a tile");
                foreach (str_split($w) as $ch) {
                    $this->assertArrayHasKey($ch, $p['values'], "$lang: every letter of $w has a value and is in the bag");
                    $this->assertStringContainsString($ch, $p['bag'], "$lang: $ch is in the bag");
                }
            }
        }
        $this->assertSame(wt_words(), sq_pack('en')['words'], 'English is the reviewed list');
        $this->assertArrayHasKey('abeg', sq_pack('pcm')['words'], 'Pidgin adds its words to English');
        $this->assertArrayHasKey('learn', sq_pack('pcm')['words']);
        $this->assertSame('en', sq_lang('xx'), 'unknown languages fall back to English');
    }

    public function test_letters_with_marks_are_one_tile_and_marks_are_ignored(): void
    {
        $this->assertSame('OmO', sq_encode('yo', 'Ọmọ́'), 'Yorùbá ọ is one tile; tone marks are dropped');
        $this->assertSame('ỌMỌ', sq_display('yo', 'OmO'));
        $this->assertSame('eleve', sq_encode('fr', 'Élève'), 'French accents are not needed');
        $this->assertSame('Kasa', sq_encode('ha', 'ƙasa'));
        $this->assertSame('ƘASA', sq_display('ha', 'Kasa'));
        $this->assertSame('ONU', sq_encode('ig', 'ọṅụ'));
        $this->assertNull(sq_encode('yo', 'xyz'), 'x is not a Yorùbá letter');
        $this->assertNull(sq_encode('fr', 'ab'), 'too short');
        $this->assertSame(['Ọ', 'Ẹ', 'Ṣ'], sq_special_letters('yo'));
        $this->assertSame([], sq_special_letters('fr'));
    }

    public function test_every_language_deals_a_playable_duel(): void
    {
        foreach (array_keys(sq_packs()) as $lang) {
            $s = wd_new_state(4242, $lang);
            $this->assertSame(WG_RACK, strlen($s['rack']), $lang);
            $this->assertSame(WG_RACK, strlen($s['cpu_rack']), $lang);
            $this->assertArrayHasKey(trim(substr($s['board'], 5 * WG_SIZE, WG_SIZE), '.'), sq_pack($lang)['words'], "$lang: the opening is a word");
            foreach (array_slice(wd_moves_for($s['board'], $s['rack'], $lang), 0, 5) as $m) {
                $c = wd_check($s['board'], $s['rack'], $m['word'], $m['row'], $m['col'], $m['dir'], $lang);
                $this->assertTrue($c['ok'], "$lang {$m['word']}");
                $this->assertSame($m['points'], $c['points']);
            }
        }
        $this->assertSame(wd_new_state(77), wd_new_state(77, 'en'), 'English duels are dealt as before');
        $yo = wd_new_state(4242, 'yo');
        $this->assertFalse(wd_check($yo['board'], $yo['rack'], 'learn', 5, 3, 'a', 'yo')['ok'], 'English words are not Yorùbá words');
    }
}
