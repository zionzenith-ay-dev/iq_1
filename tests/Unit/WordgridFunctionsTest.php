<?php
/** IQSkool — Unit tests for includes/games/wordgrid_functions.php: the Word Grid rules (placement, crossing words, scoring). No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WordgridFunctionsTest extends TestCase
{
    /** An empty board with a word across row $r from column $c (0-based). */
    private static function board(string $word, int $r = 5, int $c = 3): string
    {
        $b = str_repeat('.', WG_SIZE * WG_SIZE);
        for ($i = 0; $i < strlen($word); $i++) {
            $b[$r * WG_SIZE + $c + $i] = $word[$i];
        }
        return $b;
    }

    /** A real word from the list that contains $letter, at least 3 letters long. */
    private static function wordWith(string $letter, int $len = 3): string
    {
        foreach (array_keys(wt_words()) as $w) {
            if (strlen($w) === $len && str_starts_with($w, $letter)) {
                return $w;
            }
        }
        self::fail("no $len-letter word starting with $letter");
    }

    public function test_the_tile_mix_and_values(): void
    {
        $this->assertSame(104, strlen(WG_BAG));
        $this->assertSame(26, count(WG_VALUES));
        foreach (str_split(WG_BAG) as $ch) {
            $this->assertArrayHasKey($ch, WG_VALUES);
        }
        $this->assertSame(wg_bag(42), wg_bag(42), 'the same seed gives the same bag (Cup boards are fair)');
        $this->assertNotSame(wg_bag(42), wg_bag(43));
    }

    public function test_a_new_game_has_the_opening_word_in_the_middle_and_a_full_rack(): void
    {
        $s = wg_new_state(7);
        $this->assertSame(5, strlen($s['opening']));
        $this->assertArrayHasKey($s['opening'], wt_words());
        $this->assertStringContainsString($s['opening'], substr($s['board'], 5 * WG_SIZE, WG_SIZE));
        $this->assertSame(WG_RACK, strlen($s['rack']));
        $this->assertSame(strlen(WG_BAG) - WG_RACK, strlen($s['bag']));
    }

    public function test_a_word_down_through_a_board_letter_scores_its_letters(): void
    {
        $board = self::board('learn');           // L E A R N across row 6 (index 5), columns 4–8
        $w = self::wordWith('l');                // e.g. "lap": starts with the L at (5,3), goes down
        $rack = substr($w, 1) . 'zzzzz';
        $r = wg_check($board, $rack, $w, 5, 3, 'd');
        $this->assertTrue($r['ok'], json_encode($r));
        $this->assertSame(wg_word_points($w), $r['points']);
        $this->assertSame(strlen($w) - 1, $r['used']);
        $this->assertSame('zzzzz', $r['rack']);
    }

    public function test_illegal_moves_are_refused_with_a_reason(): void
    {
        $board = self::board('learn');
        $this->assertSame('not_word', wg_check($board, 'qqqxyzz', 'qzx', 5, 3, 'd')['reason']);
        $this->assertSame('off_board', wg_check($board, 'abcdefg', self::wordWith('l', 5), 9, 3, 'd')['reason']);
        $w = self::wordWith('t');
        $this->assertSame('not_connected', wg_check($board, $w . 'zzzz', $w, 0, 0, 'a')['reason']);
        $this->assertSame('no_tiles', wg_check($board, 'zzzzzzz', self::wordWith('l'), 5, 3, 'd')['reason']);
        $this->assertSame('format', wg_check($board, 'abcdefg', 'ab', 5, 3, 'd')['reason']);
        $t = self::wordWith('t');
        $this->assertSame('extends', wg_check($board, $t . 'zzzz', $t, 5, 0, 'a')['reason'], 'a word ending next to the L would run on into it');
    }

    public function test_letters_on_the_board_must_match(): void
    {
        $board = self::board('learn');
        $w = self::wordWith('t');                 // starts with T, but (5,3) holds L
        $this->assertSame('clash', wg_check($board, $w . 'zzzz', $w, 5, 3, 'd')['reason']);
    }
}
