<?php
/**
 * IQSkool — Feature test for /mindgames: the MindGames landing page shows its hero, features, steps and outcomes from marketing.mindgames, and links to the waitlist and pricing.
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
}
