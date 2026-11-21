<?php
/** IQSkool — Unit tests for includes/games/qcode_functions.php: the language, the robot, and every level replayed with its sample solution. Step 3.3 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class QcodeFunctionsTest extends TestCase
{
    public function test_language(): void
    {
        $this->assertSame(['F', 'R', 'F'], qc_expand('f r f', false));
        $this->assertSame(['F', 'F', 'F'], qc_expand('3F', true));
        $this->assertSame(['F', 'R', 'F', 'R'], qc_expand('2(FR)', true));
        $this->assertSame(['F', 'F', 'L', 'F', 'F', 'L'], qc_expand('2(2FL)', true));
        $this->assertSame('no_loops', qc_expand('3F', false));
        $this->assertSame('bad_char', qc_expand('FX', true));
        $this->assertSame('unbalanced', qc_expand('2(FR', true));
        $this->assertSame('unbalanced', qc_expand('FR)', true));
        $this->assertSame('too_many_steps', qc_expand('20(20F)', true));
        $this->assertSame('empty', qc_expand('  ', true));
    }

    public function test_robot(): void
    {
        $this->assertSame('solved', qc_run(['S..G'], ['F', 'F', 'F'])['outcome']);
        $this->assertSame('short', qc_run(['S..G'], ['F'])['outcome']);
        $this->assertSame('crashed', qc_run(['S#G'], ['F', 'F'])['outcome']);
        $this->assertSame('crashed', qc_run(['S..G'], ['L', 'F'])['outcome'], 'off the edge');
        $this->assertSame(3, qc_stars('FFF', 3));
        $this->assertSame(2, qc_stars('FFFFFF', 3));
        $this->assertSame(1, qc_stars('FFFFFFFFF', 3));
    }

    public function test_every_level_is_solvable_with_its_sample(): void
    {
        $count = 0;
        foreach (qc_levels() as $w) {
            foreach ($w['levels'] as $i => $l) {
                $steps = qc_expand($l['solution'], (bool) $w['repeat']);
                $this->assertIsArray($steps, "{$w['code']} {$i}: {$l['solution']}");
                $this->assertSame('solved', qc_run($l['grid'], $steps)['outcome'], "{$w['code']} level " . ($i + 1));
                $this->assertSame(3, qc_stars($l['solution'], (int) $l['par']), 'the sample meets par');
                $this->assertSame(1, substr_count(implode('', $l['grid']), 'S'));
                $this->assertSame(1, substr_count(implode('', $l['grid']), 'G'));
                $count++;
            }
        }
        $this->assertGreaterThanOrEqual(10, $count);
    }
}
