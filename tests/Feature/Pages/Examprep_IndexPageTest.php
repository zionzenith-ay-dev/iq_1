<?php
/**
 * IQSkool — Feature test for /examprep: the ExamPrep landing page shows its hero, features, steps and outcomes from marketing.examprep, and links to the waitlist and pricing.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Examprep_IndexPageTest extends PageTestCase
{
    public function test_landing_shows_hero_features_and_outcomes(): void
    {
        $html = $this->assertHtmlPage($this->page('/examprep'), 200, self::copy('marketing.examprep.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.examprep.hero.title'), $html);
        foreach (t_list('marketing.examprep.features') as $f) {
            $this->assertStringContainsString(e($f['title']), $html);
        }
        foreach (t_list('marketing.examprep.outcomes') as $o) {
            $this->assertStringContainsString(e($o), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('href="/pricing-v2"', $html);
    }

    public function test_lists_every_exam_with_a_link_to_its_page(): void
    {
        $this->needsDatabase();
        $html = $this->page('/examprep')['html'];
        $this->assertStringContainsString(self::copy('marketing.examprep.exams_title'), $html);
        foreach (examprep_exams() as $x) {
            $this->assertStringContainsString('/examprep/exam?slug=' . rawurlencode($x['code']), $html, $x['code']);
        }
    }
}
