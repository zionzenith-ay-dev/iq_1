<?php
/**
 * IQSkool — Feature test for /careers: introduces working at IQSkool and shows the empty state while no roles are open.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class CareersPageTest extends PageTestCase
{
    public function test_renders(): void
    {
        $html = $this->assertHtmlPage($this->page('/careers'), 200, self::copy('marketing.careers.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.careers.title'), $html);
        $this->assertStringContainsString(self::copy('marketing.careers.intro'), $html);
        $this->assertStringContainsString(self::copy('marketing.careers.empty'), $html);
    }
}
