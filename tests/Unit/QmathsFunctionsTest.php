<?php
/**
 * IQSkool — Unit tests for includes/games/qmaths_functions.php: worlds, answers, number ranges by band, stars. No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class QmathsFunctionsTest extends TestCase
{
    public function test_every_question_has_the_right_answer(): void
    {
        foreach (array_keys(QM_WORLDS) as $world) {
            foreach ([1, 3, 5] as $level) {
                foreach (['little', 'junior', 'teen', 'senior'] as $band) {
                    $qs = qm_generate($world, $level, $band);
                    $this->assertCount(QM_ROUND, $qs);
                    foreach ($qs as $q) {
                        $expr = str_replace(['−', '×', '÷'], ['-', '*', '/'], $q['q']);
                        [$a, $op, $b] = explode(' ', $expr);
                        $want = match ($op) {
                            '+' => $a + $b, '-' => $a - $b, '*' => $a * $b, '/' => intdiv((int) $a, (int) $b)
                        };
                        $this->assertSame((int) $want, $q['a'], "$world $level $band: {$q['q']}");
                        $this->assertGreaterThanOrEqual(0, $q['a'], 'no negative answers');
                        if ($op === '/') {
                            $this->assertSame(0, (int) $a % (int) $b, 'division has no remainder');
                        }
                    }
                }
            }
        }
    }

    public function test_numbers_grow_with_level_and_band(): void
    {
        $max = fn (string $band, int $level): int => max(array_map(fn ($q) => $q['a'], qm_generate('add', $level, $band, fn ($min, $max) => $max)));
        $this->assertSame(10, $max('little', 1), 'a little explorer adds within 10');
        $this->assertGreaterThan($max('junior', 1), $max('junior', 5));
        $this->assertGreaterThan($max('junior', 3), $max('senior', 3));
    }

    public function test_stars_and_levels(): void
    {
        $this->assertSame(0, qm_stars(5));
        $this->assertSame(1, qm_stars(6));
        $this->assertSame(2, qm_stars(9));
        $this->assertSame(3, qm_stars(10));
        $this->assertTrue(qm_valid('mul', 5));
        $this->assertFalse(qm_valid('mul', 6));
        $this->assertFalse(qm_valid('pow', 1));
        $this->assertSame('qmaths:div:2', qm_level_code('div', 2));
        $this->assertTrue(qm_is_open([], 'add', 1));
        $this->assertFalse(qm_is_open([], 'add', 2));
        $this->assertTrue(qm_is_open(['qmaths:add:1' => ['stars' => 1]], 'add', 2));
    }
}
