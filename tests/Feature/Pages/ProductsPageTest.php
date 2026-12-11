<?php
/**
 * IQSkool — Feature test for /products: every product (the former Products drop-down) on one page, each with an anchor,
 * description, plans, launch date and a link to its own area.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ProductsPageTest extends PageTestCase
{
    public function test_every_product_on_one_page(): void
    {
        $html = $this->assertHtmlPage($this->page('/products'), 200, self::copy('marketing.products.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.products.hero.title'), $html);
        foreach (['studymate', 'techkids', 'examprep', 'mindgames', 'olympiad', 'ednet', 'resources'] as $code) {
            $this->assertStringContainsString('id="' . $code . '"', $html, $code);
            $this->assertStringContainsString('href="#' . $code . '"', $html, "jump link $code");
            $this->assertStringContainsString(self::copy("common.modules.$code.description"), $html);
            $this->assertStringContainsString(self::copy("marketing.$code.plans"), $html);
            $this->assertStringContainsString('href="' . e(site_module($code)['url']) . '"', $html);
        }
        $this->assertStringContainsString('aria-current="page"', $html, 'Products is the current nav item');
    }

    public function test_listed_in_public_urls(): void
    {
        $this->assertContains('/products', site_public_urls());
    }
}
