<?php
/**
 * IQSkool — Feature test for /studymate/middle-school: the middle-school level page shows its ages and classes and links every subject at that level from cur_subjects.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Studymate_MiddleSchoolPageTest extends PageTestCase
{
    public function test_level_page(): void
    {
        $this->needsDatabase();
        $level = curriculum_level('middle-school');
        $this->assertNotNull($level);
        $html = $this->assertHtmlPage($this->page('/studymate/middle-school'));
        $this->assertStringContainsString(e($level['name']), $html);
        $this->assertStringContainsString(self::copy('marketing.level.subjects'), $html);
        $this->assertStringContainsString(self::copy('marketing.level.ages'), $html);
        foreach ($level['subjects'] ?? [] as $s) {
            $this->assertStringContainsString(e($s['name']), $html);
        }
    }
}
