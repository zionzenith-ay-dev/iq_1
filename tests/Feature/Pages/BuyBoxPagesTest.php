<?php
/**
 * IQSkool — Feature test for "Add to cart" on each offer's own page (PL-070): a TechKids course, a Resource Hub item,
 * an EdNet course and the EdNet Specialists' hourly programmes each carry partials/buy-box, which posts to the cart
 * handler with no price in the form. The handler refuses a child's session.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class BuyBoxPagesTest extends PageTestCase
{
    private function assertBuyBox(string $html, string $kind, string $ref): void
    {
        $this->assertMatchesRegularExpression('#<form class="buy-box[^"]*" id="[^"]+" method="post" action="/handlers/cart" data-offer#', $html, "$kind buy box");
        if ($kind === 'techkids') {
            $this->assertStringContainsString('<input type="hidden" name="action" value="add"><input type="hidden" name="course" value="' . e($ref) . '">', $html);
        } else {
            $this->assertStringContainsString('<input type="hidden" name="kind" value="' . $kind . '"><input type="hidden" name="ref" value="' . e($ref) . '">', $html);
        }
        $this->assertStringContainsString(self::copy('marketing.cart.buy.add'), $html);
        $this->assertStringNotContainsString('name="amount"', $html, 'the price never comes from the form');
    }

    public function test_techkids_course_page_has_add_to_cart(): void
    {
        $this->needsDatabase();
        $this->assertBuyBox($this->page('/techkids/course', ['slug' => 'app-design'])['html'], 'techkids', 'app-design');
    }

    public function test_resource_item_page_has_a_one_off_price(): void
    {
        $this->needsDatabase();
        $item = rh_paid_items()['sample-jss1-maths-workbook'] ?? null;
        if ($item === null) {
            $this->markTestSkipped('Sample paid resource not seeded');
        }
        $html = $this->page('/resource-hub/item', ['slug' => 'sample-jss1-maths-workbook'])['html'];
        $this->assertBuyBox($html, 'resource', 'sample-jss1-maths-workbook');
        // PL-074: an eBook, eWorkbook, Ed-tool or software item is bought once — no 3/6/12-month terms.
        $this->assertStringContainsString('<input type="hidden" name="months" value="0">', $html);
        $this->assertStringNotContainsString('name="months" value="3"', $html);
        $this->assertStringContainsString('data-money="' . (int) $item['price'] . '"', $html);
        $this->assertStringContainsString(self::copy('marketing.cart.buy.once'), $html);
    }

    public function test_ednet_course_page_has_a_compact_buy_box(): void
    {
        $this->needsDatabase();
        $this->assertStringContainsString("view('partials/buy-box', ['kind' => 'ednet'", (string) file_get_contents(IQS_ROOT . '/public/courses/course.php'), 'the signed-in course page offers the cart');
        $slug = (string) array_key_first(cpd_price_list());
        ob_start();
        view('partials/buy-box', ['kind' => 'ednet', 'ref' => $slug, 'title' => 'Course', 'prices' => cpd_price_list()[$slug]['prices'], 'return' => '/courses/course?slug=' . $slug, 'compact' => true]);
        $html = (string) ob_get_clean();
        $this->assertBuyBox($html, 'ednet', $slug);
        $this->assertStringContainsString('buy-box--compact', $html);
        $this->assertStringContainsString('name="return" value="/courses/course?slug=' . e($slug) . '"', $html);
    }

    public function test_specialists_tab_lists_bookable_programmes(): void
    {
        $this->needsDatabase();
        $html = $this->page('/ednet', ['tab' => 'schools'])['html'];
        $this->assertStringContainsString('id="specialists"', $html);
        $this->assertStringContainsString(self::copy('marketing.specialists.title'), $html);
        $this->assertStringContainsString('href="/ednet#specialists"', $html, 'the hero CTA jumps to the programmes');
        $open = array_filter(mentoring_browse(), fn ($o) => $o['status'] === 'open' && (int) ($o['places_left'] ?? 1) > 0);
        if ($open === []) {
            $this->assertStringContainsString('class="specialists__none"', $html, 'a waitlist note when no programme is open');
            return;
        }
        $o = reset($open);
        $this->assertStringContainsString('class="specialist-card"', $html);
        $this->assertBuyBox($html, 'specialist', (string) $o['id']);
        $this->assertStringContainsString('data-rate="' . (int) $o['hourly_rate_minor'] . '"', $html);
        foreach ((array) config('payments.mentoring_hours') as $h) {
            $this->assertStringContainsString('name="hours" value="' . (int) $h . '"', $html);
        }
        $this->assertStringContainsString('<details class="modal" id="demo" data-modal>', $this->page('/ednet')['html'], 'the school demo is a pop-up from the Main EdTech hero');
    }

    public function test_handler_takes_items_and_refuses_children(): void
    {
        $h = (string) file_get_contents(IQS_ROOT . '/public/handlers/cart.php');
        foreach (["'add_item'", "'remove_item'", 'cart_can_shop()'] as $needle) {
            $this->assertStringContainsString($needle, $h);
        }
        foreach (['public/techkids/course.php', 'public/resource-hub/item.php', 'public/ednet.php'] as $f) {
            $src = (string) file_get_contents(IQS_ROOT . '/' . $f);
            $this->assertNotFalse(strpos($src, 'csrf_token();'), "$f starts the session before output");
            $this->assertLessThan(strpos($src, 'public_page('), strpos($src, 'csrf_token();'), "$f starts the session before output");
        }
    }
}
