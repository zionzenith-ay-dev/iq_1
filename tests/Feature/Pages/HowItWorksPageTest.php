<?php
/**
 * IQSkool — Feature test for /how-it-works: explains how IQSkool works for each group in steps, what is free, and ends with the call to action.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class HowItWorksPageTest extends PageTestCase
{
    public function test_groups_and_steps(): void
    {
        $html = $this->assertHtmlPage($this->page('/how-it-works'), 200, self::copy('marketing.how.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.how.title'), $html);
        $this->assertStringContainsString(self::copy('marketing.how.free'), $html);
        $groups = t_list('marketing.how.groups');
        $this->assertNotEmpty($groups);
        foreach ($groups as $g) {
            $this->assertStringContainsString(e($g['title']), $html);
        }
        $this->assertStringContainsString(self::copy('marketing.home.cta_title'), $html);
    }
}
