<?php
/**
 * IQSkool — Feature test for /about: renders the mission, story and every value from lang/en/marketing.php,
 * with the shared layout checks (one h1, landmarks, strict CSP). Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class AboutPageTest extends PageTestCase
{
    public function test_renders_mission_story_and_values(): void
    {
        $html = $this->assertHtmlPage($this->page('/about'), 200, self::copy('marketing.about.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.about.title'), $html);
        $this->assertStringContainsString(self::copy('marketing.about.mission'), $html);
        $this->assertStringContainsString(self::copy('marketing.about.story'), $html);
        foreach (t_list('marketing.about.values') as $v) {
            $this->assertStringContainsString(e($v['title']), $html);
        }
    }
}
