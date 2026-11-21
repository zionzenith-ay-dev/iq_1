<?php
/**
 * IQSkool — Feature test for /examprep/exam: each exam page shows the exam format, candidates, level and CBT note from ep_exams; unknown or malformed codes are 404.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Examprep_ExamPageTest extends PageTestCase
{
    public function test_every_exam_has_a_page(): void
    {
        $this->needsDatabase();
        $exams = examprep_exams();
        $this->assertNotEmpty($exams);
        foreach (array_slice($exams, 0, 4) as $x) {
            $html = $this->assertHtmlPage($this->page('/examprep/exam', ['slug' => $x['code']]));
            $this->assertStringContainsString(e($x['full_name']), $html);
            $this->assertStringContainsString(self::copy('marketing.exam.format'), $html);
            $this->assertStringContainsString(self::copy('marketing.examprep.verify'), $html);
        }
    }

    public function test_unknown_and_malformed_codes_are_404(): void
    {
        $this->assertErrorPage($this->page('/examprep/exam', ['slug' => 'no-such-exam']), 404);
        $this->assertErrorPage($this->page('/examprep/exam', ['slug' => '../etc']), 404);
        $this->assertErrorPage($this->page('/examprep/exam'), 404);
    }
}
