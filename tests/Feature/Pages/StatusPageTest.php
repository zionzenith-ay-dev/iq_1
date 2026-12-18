<?php
/**
 * IQSkool — Feature test for /status: the status page checks the web server and the database and reports each, returning 503 when a component is down.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class StatusPageTest extends PageTestCase
{
    public function test_components(): void
    {
        $r = $this->page('/status');
        $expected = in_array(false, site_status(), true) ? 503 : 200;
        $html = $this->assertHtmlPage($r, $expected, self::copy('marketing.status.meta.title'));
        foreach (array_keys(site_status()) as $name) {
            $this->assertStringContainsString(self::copy("marketing.status.components.$name"), $html);
        }
        $this->assertStringContainsString('noindex', $html);
    }
}
