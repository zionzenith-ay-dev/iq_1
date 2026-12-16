<?php
/**
 * IQSkool — Feature test for /cart and the pricing page's Select buttons: an empty cart points back to the course
 * fees, the cart handler is POST-only with CSRF and a safe return URL, and checkout uses the server-side quote. PL-064
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class CartPageTest extends PageTestCase
{
    public function test_empty_cart_links_to_course_fees(): void
    {
        $html = $this->assertHtmlPage($this->page('/cart'), 200, self::copy('marketing.cart.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.cart.empty_title'), $html);
        $this->assertStringContainsString('class="cart-empty"', $html);
        foreach (t_list('marketing.cart.empty_links') as $l) {
            $this->assertStringContainsString('href="' . $l['url'] . '"', $html, 'empty cart offers a next step');
        }
        $this->assertStringContainsString('href="/pricing#course-fees"', $html);
        $this->assertStringContainsString('id="currency-select-cart"', $html, 'the cart has its own bare currency menu (PL-069)');
        $this->assertStringNotContainsString('class="cart-summary"', $html, 'no summary while empty');
        $this->assertStringContainsString('name="robots" content="noindex', $html);
    }

    public function test_handler_is_post_only_with_a_safe_return(): void
    {
        $h = (string) file_get_contents(IQS_ROOT . '/public/handlers/cart.php');
        $this->assertStringContainsString('require_post()', $h);
        $this->assertStringContainsString('rate_limit(', $h);
        $this->assertStringNotContainsString('amount', strtolower((string) preg_replace('/\/\*.*?\*\//s', '', $h)), 'the cart never takes a price from the form');
        $this->assertStringContainsString('checkout?type=cart', (string) file_get_contents(IQS_ROOT . '/public/cart.php'));
        foreach (['public/pricing.php', 'public/cart.php'] as $f) {
            $src = (string) file_get_contents(IQS_ROOT . '/' . $f);
            $this->assertLessThan(strpos($src, 'public_page('), strpos($src, 'csrf_token();'), "$f starts the session before any output, so a signed-out visitor's Select is accepted");
        }
    }

    public function test_pricing_page_explains_the_model_and_has_select_buttons(): void
    {
        $this->needsDatabase();
        $html = $this->page('/pricing')['html'];
        $this->assertStringContainsString('class="pricing-model pricing-model--slim"', $html);
        $this->assertLessThan(strpos($html, 'class="price-grid'), strpos($html, 'class="pricing-model'), 'the subscription vs add-on strip sits above the plans');
        foreach (['sub_eyebrow', 'add_eyebrow'] as $k) {   // PL-076: a slim strip, no long text
            $this->assertStringContainsString(self::copy("marketing.pricing.model.$k"), $html);
        }
        $at = (int) strpos($html, 'fee-tabs__panel--courses');
        $section = substr($html, $at, (int) strpos($html, 'fee-tabs__panel--resources') - $at);
        $this->assertSame(count(techkids_courses()), substr_count($section, 'action="/handlers/cart"'), 'one Select form per course (the Resources tab has its own)');
        $this->assertStringContainsString('aria-label="' . self::copy('marketing.pricing.fees.select_label', ['course' => 'Python Programming']) . '"', $section);
        $this->assertMatchesRegularExpression('#<select[^>]+id="currency-select-footer"#', $html, 'the footer currency menu (PL-068: none above the banner)');
        foreach (['USD', 'EUR', 'GHS', 'ZAR', 'KES', 'CAD', 'EGP'] as $code) {
            $this->assertStringContainsString('value="' . $code . '"', $html, "$code in the currency menu");
        }
        $this->assertStringContainsString('/assets/js/currency.js', $html);
    }
}
