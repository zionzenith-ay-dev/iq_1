<?php
/** IQSkool — Unit tests for includes/games/wordduel_functions.php: Word Duel bonus squares, scoring, computer moves and results. No database needed. */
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
}
