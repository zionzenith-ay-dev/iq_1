<?php
/** IQSkool — Unit tests for includes/games/wordtile_functions.php: the reviewed list, fair daily boards and scoring. Step 3.3 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WordtileFunctionsTest extends TestCase
{
    public function test_word_list(): void
    {
        $words = wt_words();
        $this->assertGreaterThan(1500, count($words));
        foreach (array_keys($words) as $w) {
            $this->assertMatchesRegularExpression('/^[a-z]{3,7}$/', $w);
        }
        foreach (['gun', 'war', 'wine', 'pub', 'hate'] as $banned) {
            $this->assertArrayNotHasKey($banned, $words, "$banned is not for a children's game");
        }
    }

    public function test_boards_are_the_same_for_everyone_and_fair(): void
    {
        $this->assertSame(wt_board('2026-12-01'), wt_board('2026-12-01'));
        $this->assertNotSame(wt_board('2026-12-01')['letters'], wt_board('2026-12-02')['letters']);
        for ($d = 0; $d < 14; $d++) {
            $b = wt_board(gmdate('Y-m-d', strtotime('2027-01-01') + $d * 86400));
            $this->assertSame(7, strlen($b['letters']));
            $this->assertGreaterThanOrEqual(WT_MIN_ANSWERS, count($b['answers']));
            $this->assertSame(7, strlen($b['answers'][0]), 'the seed word uses all seven tiles');
        }
    }

    public function test_fit_and_points(): void
    {
        $this->assertTrue(wt_fits('tea', 'teacher'));
        $this->assertFalse(wt_fits('tee', 'teacrhx'), 'each tile once');
        $this->assertSame(1, wt_points('cat'));
        $this->assertSame(10, wt_points('teacher'));
        $this->assertSame(0, wt_points('ab'));
    }
}
