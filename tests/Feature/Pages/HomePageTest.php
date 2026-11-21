<?php
/**
 * IQSkool — Feature test for /: the home page shows the hero, every module, how it works, the audiences, the FAQ and the call to action; the page is indexable with a canonical link.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class HomePageTest extends PageTestCase
{
    public function test_home_sections(): void
    {
        $html = $this->assertHtmlPage($this->page('/'), 200, self::copy('marketing.home.meta.title'));
        foreach (['marketing.home.hero.title', 'marketing.home.hero.subtitle', 'marketing.home.how_title', 'marketing.home.audiences_title', 'marketing.home.faq_title', 'marketing.home.cta_title'] as $k) {
            $this->assertStringContainsString(self::copy($k), $html, $k);
        }
        foreach (array_keys(site_modules()) as $code) {
            $this->assertStringContainsString(e(t("common.modules.$code.name")), $html, "module $code");
        }
        foreach (t_list('marketing.home.faq') as $q) {
            $this->assertStringContainsString(e($q['q']), $html);
        }
    }

    public function test_seo_basics(): void
    {
        $html = $this->page('/')['html'];
        $this->assertStringContainsString('<link rel="canonical"', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringNotContainsString('noindex', $html);
    }
}
