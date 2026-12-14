<?php
/**
 * IQSkool — Unit tests for includes/curriculum_functions.php: the four StudyMate levels in order with their ages and
 * subjects, a single level by code, and unknown codes. Step 1.1
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CurriculumFunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
    }

    public function test_frameworks_are_listed_by_name(): void
    {
        $names = array_column(curriculum_frameworks(), 'name');
        $this->assertNotEmpty($names, 'the StudyMate page lists the curricula');
        $sorted = $names;
        sort($sorted, SORT_STRING | SORT_FLAG_CASE);
        $this->assertSame($sorted, $names);
    }

    public function test_levels_in_order_with_ages_and_subjects(): void
    {
        $levels = curriculum_levels();
        $this->assertSame(['elementary', 'middle-school', 'high-school', 'a-level'], array_column($levels, 'code'));
        $prevMin = 0;
        foreach ($levels as $l) {
            $this->assertGreaterThan($prevMin, (int) $l['min_age'], "{$l['code']} starts older than the level before (levels may overlap)");
            $this->assertGreaterThan((int) $l['min_age'], (int) $l['max_age']);
            $this->assertNotEmpty($l['subjects'], "{$l['code']} has subjects");
            foreach ($l['subjects'] as $s) {
                $this->assertSame($l['code'], $s['level_code']);
            }
            $prevMin = (int) $l['min_age'];
        }
    }

    public function test_level_by_code(): void
    {
        $this->assertSame('Middle School', curriculum_level('middle-school')['name'] ?? null);
        $this->assertNull(curriculum_level('university'));
        $this->assertNull(curriculum_level(''));
    }
}
