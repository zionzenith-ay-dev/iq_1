<?php
/**
 * IQSkool — Feature test for /studymate: the StudyMate landing page shows its hero, features, how a topic works, the curricula, steps, outcomes and FAQ from marketing.studymate, and links to the waitlist and pricing.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Studymate_IndexPageTest extends PageTestCase
{
    public function test_landing_shows_hero_features_and_outcomes(): void
    {
        $html = $this->assertHtmlPage($this->page('/studymate'), 200, self::copy('marketing.studymate.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.studymate.hero.title'), $html);
        foreach (t_list('marketing.studymate.features') as $f) {
            $this->assertStringContainsString(e($f['title']), $html);
        }
        foreach (t_list('marketing.studymate.outcomes') as $o) {
            $this->assertStringContainsString(e($o), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('href="/pricing"', $html);
    }

    public function test_links_every_level(): void
    {
        $this->needsDatabase();
        $html = $this->page('/studymate')['html'];
        foreach (['elementary', 'middle-school', 'high-school', 'a-level'] as $level) {
            $this->assertStringContainsString('href="/studymate/' . $level . '"', $html, $level);
        }
    }

    public function test_inside_a_topic_curricula_and_faq(): void
    {
        $html = $this->page('/studymate')['html'];
        $this->assertStringContainsString('id="inside"', $html);
        foreach (t_list('marketing.studymate.inside') as $s) {
            $this->assertStringContainsString(e($s['title']), $html);
        }
        $this->assertStringContainsString('id="curricula"', $html);
        $this->assertStringContainsString(self::copy('marketing.studymate.curricula_title'), $html);
        $this->assertStringContainsString('id="faq"', $html);
        foreach (t_list('marketing.studymate.faq') as $q) {
            $this->assertStringContainsString(e($q['q']), $html);
        }
    }
}
