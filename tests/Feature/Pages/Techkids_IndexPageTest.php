<?php
/**
 * IQSkool — Feature test for /techkids: the TechKids landing page shows its hero, features, steps and outcomes from marketing.techkids, and links to the waitlist and pricing.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Techkids_IndexPageTest extends PageTestCase
{
    public function test_landing_shows_hero_features_and_outcomes(): void
    {
        $html = $this->assertHtmlPage($this->page('/techkids'), 200, self::copy('marketing.techkids.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.techkids.hero.title'), $html);
        foreach (t_list('marketing.techkids.features') as $f) {
            $this->assertStringContainsString(e($f['title']), $html);
        }
        foreach (t_list('marketing.techkids.outcomes') as $o) {
            $this->assertStringContainsString(e($o), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('href="/pricing"', $html);
    }

    public function test_shows_courses_and_links_to_the_library(): void
    {
        $this->needsDatabase();
        $html = $this->page('/techkids')['html'];
        $this->assertStringContainsString(self::copy('marketing.techkids.courses_title'), $html);
        $this->assertStringContainsString('href="/techkids/courses"', $html);
        $this->assertMatchesRegularExpression('#href="/techkids/course\?slug=[a-z0-9-]+"#', $html, 'at least one course card');
    }
}
