<?php
/**
 * IQSkool — Feature test for /pricing: prices come from the price book (never hard-coded): each plan shows naira prices for 3, 6 and 12 months, the tenure switch works without JavaScript, and school pricing is offered; every plan still shows from the built-in price book when the database is down (the home page no longer has price cards).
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

    public function test_questions_link_to_the_faq(): void
    {
        $html = $this->page('/pricing')['html'];
        $this->assertStringNotContainsString('class="faq__item"', $html, 'questions live on /faq');
        $this->assertStringContainsString('href="/faq#pricing"', $html);
    }

    public function test_plans_show_without_the_database(): void
    {
        $html = $this->page('/pricing', [], ['DB_HOST' => '127.0.0.1', 'DB_PORT' => '1'])['html'];
        foreach (['Pro', 'Elite', 'Genius', 'Family', 'Family Plus', 'Teacher Pro', 'School'] as $name) {
            $this->assertStringContainsString('>' . e($name) . '</h3>', $html, "$name shows from the built-in price book");
        }
    }

    public function test_one_row_with_group_tabs_and_no_free_plan(): void
    {
        $html = $this->page('/pricing', [], ['DB_HOST' => '127.0.0.1', 'DB_PORT' => '1'])['html'];
        $this->assertStringNotContainsString('>Free</h3>', $html, 'free users start at /start instead');
        $this->assertStringContainsString('href="/start"', substr($html, (int) strpos($html, '<main'), (int) strpos($html, '<footer') - (int) strpos($html, '<main')));
        $order = array_map(fn ($n) => (int) strpos($html, '>' . $n . '</h3>'), ['Pro', 'Elite', 'Genius', 'Family']);
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order, 'Family comes right after Genius');
        $this->assertSame(1, substr_count($html, 'class="price-grid price-grid--row"'), 'one row of plans');
        foreach (['family', 'family-plus', 'teacher-pro', 'school'] as $i => $v) {
            $this->assertMatchesRegularExpression('#<input class="plan-tabs__input" type="radio" name="group-plan" id="group-' . $v . '" value="' . $v . '"' . ($i === 0 ? ' checked' : '') . '>#', $html, "mini tab $v");
            $this->assertStringContainsString('<label class="plan-tabs__tab plan-tabs__tab--' . $v . '" for="group-' . $v . '">', $html);
            $this->assertStringContainsString('class="plan-tabs__panel plan-tabs__panel--' . $v . '"', $html);
        }
    }
}
