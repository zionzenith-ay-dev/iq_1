<?php
/**
 * IQSkool — Feature test for /mindgames: the MindGames landing page shows its hero, features, a photo hero with sample app cards, why players come back, the six thinking skills, the first-term journey, steps,
 * outcomes and a link to its questions on /faq from marketing.mindgames, and links to the waitlist and pricing.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class MindgamesPageTest extends PageTestCase
{
    public function test_landing_shows_hero_features_and_outcomes(): void
    {
        $html = $this->assertHtmlPage($this->page('/mindgames'), 200, self::copy('marketing.mindgames.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.mindgames.hero.title'), $html);
        foreach (t_list('marketing.mindgames.features') as $f) {
            $this->assertStringContainsString(e($f['title']), $html);
        }
        foreach (t_list('marketing.mindgames.outcomes') as $o) {
            $this->assertStringContainsString(e($o), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('href="/pricing"', $html);
    }

    public function test_skills_how_it_works_and_faq(): void
    {
        $html = $this->page('/mindgames')['html'];
        $this->assertStringContainsString('id="skills"', $html);
        $this->assertCount(6, t_list('marketing.mindgames.skills'));
        foreach (t_list('marketing.mindgames.skills') as $s) {
            $this->assertStringContainsString(e($s['title']), $html);
        }
        foreach (t_list('marketing.mindgames.how') as $h) {
            $this->assertNotSame('', trim((string) ($h['text'] ?? '')), 'every step is explained');
        }
        $this->assertStringContainsString('href="/faq#mindgames"', $html, 'questions live on /faq');
        $this->assertStringContainsString('class="hero-media"', $html);
        foreach (['loop', 'journey'] as $part) {
            foreach (t_list("marketing.mindgames.engage.$part") as $item) {
                $this->assertStringContainsString(e($item['title']), $html, $part);
            }
        }
    }
}
