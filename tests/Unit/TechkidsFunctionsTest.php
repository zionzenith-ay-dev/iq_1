<?php
/** IQSkool — Unit tests for includes/techkids_functions.php: full course files and the free first module. No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class TechkidsFunctionsTest extends TestCase
{
    public function test_every_course_json_is_valid(): void
    {
        $this->assertSame([], techkids_validate_content());
    }

    public function test_four_full_courses_match_their_outlines(): void
    {
        foreach (['scratch', 'python', 'web-design', 'data-analysis'] as $slug) {
            $c = techkids_content($slug);
            $this->assertNotNull($c, $slug);
            $outline = techkids_outline($slug)['Modules'];
            $this->assertSame($outline, array_column($c['modules'], 'title'), "$slug modules follow the README order");
        }
    }

    public function test_every_course_outline_has_outcomes_modules_and_projects(): void
    {
        foreach (glob(IQS_ROOT . '/content/techkids/*/README.md') ?: [] as $f) {
            $o = techkids_outline(basename(dirname($f)));
            $this->assertNotEmpty($o['Learning outcomes'] ?? [], $f);
            $this->assertGreaterThanOrEqual(4, count($o['Modules'] ?? []), $f);
            $this->assertNotEmpty($o['Projects (Kanban milestones)'] ?? [], $f);
        }
    }

    public function test_every_course_has_described_modules_and_what_comes_later(): void
    {
        $readmes = glob(IQS_ROOT . '/content/techkids/*/README.md') ?: [];
        $this->assertCount(count($readmes), glob(IQS_ROOT . '/content/techkids/*/course.json'));
        $full = 0;
        foreach ($readmes as $f) {
            $slug = basename(dirname($f));
            $m = techkids_modules($slug);
            $full += $m['status'] === 'full' ? 1 : 0;
            $this->assertSame(techkids_outline($slug)['Modules'], array_column($m['modules'], 'title'), $slug);
            $this->assertNotEmpty($m['coming_later'], $slug);
        }
        $this->assertSame(count($readmes), $full, 'every TechKids course is complete');
        $this->assertNotNull(techkids_content('web3'));
    }

    public function test_first_module_is_a_free_taster(): void
    {
        $this->assertTrue(techkids_can_open(null, ['tier' => 'genius'], 0));
        $this->assertNull(techkids_content('../../config'));
    }

    public function test_code_lab_document_and_limits(): void
    {
        $this->assertSame(20000, TK_LAB_MAX);
        $doc = tk_lab_document(TK_LAB_STARTER);
        $this->assertStringStartsWith('<!doctype html>', $doc);
        $this->assertStringContainsString('My first page', $doc);
        $this->assertStringNotContainsString('<script', tk_lab_document('<SCRIPT src=x></SCRIPT><img src=x onerror=alert(1)>'));
        $this->assertStringNotContainsString('onerror', tk_lab_document('<img src=x onerror=alert(1)>'));
    }
}
