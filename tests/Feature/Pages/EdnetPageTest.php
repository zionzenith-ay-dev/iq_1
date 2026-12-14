<?php
/**
 * IQSkool — Feature test for /ednet: the EdNet landing page shows its hero, features, steps and outcomes from marketing.ednet, and links to the waitlist and pricing.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class EdnetPageTest extends PageTestCase
{
    public function test_landing_shows_hero_features_and_outcomes(): void
    {
        $html = $this->assertHtmlPage($this->page('/ednet'), 200, self::copy('marketing.ednet.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.ednet.hero.title'), $html);
        foreach (t_list('marketing.ednet.features') as $f) {
            $this->assertStringContainsString(e($f['title']), $html);
        }
        foreach (t_list('marketing.ednet.outcomes') as $o) {
            $this->assertStringContainsString(e($o), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('href="/pricing"', $html);
    }

    public function test_ednet_pages_switch_with_tabs(): void
    {
        foreach (['/ednet', '/parents', '/schools', '/teachers'] as $url) {
            $html = $this->page($url)['html'];
            $nav = substr($html, (int) strpos($html, '<nav class="ednet-tabs"'), 900);
            $this->assertStringContainsString('aria-label="' . e(self::copy('common.nav.ednet_tabs')) . '"', $nav, $url);
            foreach (['/ednet', '/parents', '/schools', '/teachers'] as $href) {
                $this->assertStringContainsString('href="' . $href . '"', $nav, "$url tab $href");
            }
            $this->assertStringContainsString('href="' . $url . '" aria-current="page"', $nav, "$url is the current tab");
        }
        $this->assertStringContainsString(self::copy('common.nav.ednet_main'), $this->page('/ednet')['html']);
    }
}
