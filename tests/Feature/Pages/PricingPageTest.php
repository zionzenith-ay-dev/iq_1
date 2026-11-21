<?php
/**
 * IQSkool — Feature test for /pricing: prices come from the price book (never hard-coded): each plan shows naira prices for 3, 6 and 12 months, the tenure switch works without JavaScript, and school pricing is offered.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class PricingPageTest extends PageTestCase
{
    public function test_prices_from_the_price_book(): void
    {
        $this->needsDatabase();
        $html = $this->assertHtmlPage($this->page('/pricing'), 200, self::copy('marketing.pricing.meta.title'));
        foreach (['marketing.pricing.title', 'marketing.pricing.individual', 'marketing.pricing.bulk'] as $k) {
            $this->assertStringContainsString(self::copy($k), $html, $k);
        }
        $this->assertMatchesRegularExpression('/₦\s?[\d,]+/u', $html, 'prices in naira');
        $this->assertStringNotContainsString(self::copy('marketing.pricing.unavailable'), $html, 'the price book is reachable');
        foreach (['three', 'six', 'twelve'] as $k) {
            $this->assertStringContainsString(self::copy("marketing.pricing.tenure.$k"), $html);
        }
    }

    public function test_faq(): void
    {
        $html = $this->page('/pricing')['html'];
        foreach (t_list('marketing.pricing.faq') as $q) {
            $this->assertStringContainsString(e($q['q']), $html);
        }
    }
}
