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

    public function test_the_plan_banner_comes_first(): void
    {
        // PL-068: no intro text above the two banner cards; the heading is for screen readers only.
        // PL-069: just the currency menu sits at the top, with no text around it (its label is for screen readers).
        $html = $this->page('/pricing')['html'];
        $this->assertStringContainsString('<h1 class="visually-hidden">', $html);
        $this->assertStringNotContainsString('class="pricing-head"', $html);
        $top = substr($html, (int) strpos($html, 'class="pricing-top"'), 1500);
        $this->assertStringContainsString('class="currency-picker currency-picker--bare"', $top);
        $this->assertStringContainsString('<label class="visually-hidden" for="currency-select-top">', $top);
        $this->assertStringNotContainsString('currency-picker__note', $top, 'no note around it');
        $this->assertLessThan((int) strpos($html, 'class="pricing-model'), (int) strpos($html, 'class="pricing-top"'), 'menu comes before the banner');
        $this->assertStringContainsString('id="currency-select-footer"', $html);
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

    public function test_choose_a_plan_adds_it_to_the_cart(): void
    {
        $this->needsDatabase();
        $html = $this->page('/pricing')['html'];
        foreach (['plan.pro', 'plan.elite', 'plan.genius', 'bulk.family', 'bulk.family_plus'] as $code) {
            $this->assertMatchesRegularExpression('#<form class="price-card__form" method="post" action="/handlers/cart">.*?name="action" value="plan"><input type="hidden" name="plan" value="' . preg_quote($code, '#') . '"><input type="hidden" name="return" value="/cart">#s', $html, "$code goes in the cart (PL-067)");
        }
        $this->assertStringNotContainsString('value="bulk.school"', $html, 'school plans are quoted, not carted');
        $this->assertStringNotContainsString('href="/checkout?type=plan', $html, 'plans reach checkout through the cart');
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

    public function test_course_fee_table_after_the_plans(): void
    {
        $this->needsDatabase();
        $html = $this->page('/pricing')['html'];
        $table = strpos($html, 'id="course-fees"');
        $this->assertNotFalse($table);
        $this->assertGreaterThan(strpos($html, 'class="price-grid'), $table, 'the fee table comes after the plans');
        $this->assertStringContainsString(self::copy('marketing.pricing.fees.title'), $html);
        $courses = techkids_courses();
        $panel = (int) strpos($html, 'fee-tabs__panel--courses');
        $section = substr($html, $panel, (int) strpos($html, 'fee-tabs__panel--resources') - $panel);
        $this->assertSame(count($courses), substr_count($section, '<td class="fee-table__fee">'), 'one row per course');
        foreach ($courses as $c) {
            $this->assertMatchesRegularExpression('#' . preg_quote(e($c['title']), '#') . '</a></th>.*?<td class="fee-table__fee"><strong><span data-money="' . (int) $c['fee_minor'] . '">' . preg_quote(techkids_fee_label($c['fee_minor']), '#') . '</span></strong>#s',
                $section, "{$c['slug']} shows its own fee from the price book");
        }
        $this->assertMatchesRegularExpression('#<div class="fee-table fee-table--short" role="region" aria-labelledby="h-course-fees" tabindex="0">#', $html, 'the scrolling table is keyboard reachable');
        $this->assertStringNotContainsString(e('Each course is included in the matching plan'), $html);
    }

    public function test_tutoring_section_shows_from_prices(): void
    {
        $html = $this->page('/pricing')['html'];
        $at = (int) strpos($html, 'id="tutoring"');
        $this->assertGreaterThan((int) strpos($html, 'id="course-fees"'), $at, 'after the course fees');
        $section = substr($html, $at, (int) strpos($html, '</section>', $at) - $at);
        foreach (t_list('marketing.pricing.support.items') as $code => $it) {
            $this->assertStringContainsString('support-prices__item--' . $code, $section);
            $this->assertStringContainsString('href="' . e($it['href']) . '"', $section);
        }
        if (db_available()) {
            $from = tutoring_from_prices();
            foreach (['tutor_hour', 'group_month', 'private_month', 'special_month', 'mentoring_hour'] as $k) {
                $this->assertIsInt($from[$k], $k);
                $this->assertStringContainsString(money_html($from[$k]), $section, "$k follows the currency menu");
            }
            $this->assertLessThan($from['private_month'], $from['group_month'], 'a group class costs less than a private one');
        }
    }

    public function test_add_ons_with_ednet_and_resource_hub_order_pop_ups(): void
    {
        // PL-069: every offer can be bought from /pricing — TechKids by course fees, EdNet and Resource Hub in pop-ups
        $html = $this->page('/pricing')['html'];
        $this->assertStringContainsString('id="add-ons"', $html);
        $this->assertSame(3, substr_count($html, '<article class="addon'), 'TechKids, EdNet and the Resource Hub');
        $this->assertStringContainsString('<details class="modal" id="modal-ednet" data-modal>', $html);
        $this->assertStringNotContainsString('id="modal-resources"', $html, 'PL-074: resources are listed in the Resources tab of the fee table');
        $addons = substr($html, (int) strpos($html, 'id="add-ons"'), 9000);
        $this->assertStringContainsString('href="#course-fees"', $addons);
        $this->assertStringContainsString('href="#resource-prices"', $addons);
        $this->assertStringContainsString('src="/assets/js/pricing.js', $html);
        $this->assertStringNotContainsString('class="pricing-guide"', $html, 'PL-076: less text — the banner and the add-on cards are enough');
        $this->assertStringContainsString('id="plans"', $html);
        $this->assertLabelsMatchFields($html);
    }

    public function test_offer_forms_add_to_the_cart_with_term_prices(): void
    {
        $this->needsDatabase();
        $courses = cpd_price_list();
        foreach ($courses as $slug => $it) {
            $this->assertSame([3, 6, 12], array_keys($it['prices']), "course $slug has every term");
            $this->assertGreaterThan(0, $it['prices'][3]);
            $this->assertLessThan($it['prices'][3] * 2, $it['prices'][6], "course $slug: 6 months is discounted");
            $this->assertLessThan($it['prices'][3] * 4, $it['prices'][12], "course $slug: 12 months is discounted");
        }
        $this->assertNotSame([], $courses, 'published EdNet courses have prices');
        $html = $this->page('/pricing')['html'];
        $form = substr($html, (int) strpos($html, '<input type="hidden" name="kind" value="ednet">') - 400, 6000);
        $this->assertStringContainsString('<form class="offer-form" method="post" action="/handlers/cart" data-offer>', $form);
        $this->assertStringContainsString('<input type="hidden" name="action" value="add_item">', $form, 'the pop-up adds to the cart');
        $first = array_key_first($courses);
        $this->assertStringContainsString('value="' . e($first) . '" data-prices="' . e((string) json_encode($courses[$first]['prices'])) . '"', $form);
        foreach ([3, 6, 12] as $m) {
            $this->assertStringContainsString('name="months" value="' . $m . '"', $form);
        }
        $this->assertStringContainsString('data-money="' . $courses[$first]['prices'][3] . '"', $form, 'shows the 3-month price first');
    }

    public function test_resources_tab_lists_one_off_prices_with_filter_and_sort(): void
    {
        // PL-074: resources are one-off purchases, listed in the second tab of the fee table with a filter and a sort.
        $this->needsDatabase();
        $html = $this->page('/pricing')['html'];
        $this->assertStringContainsString('id="fee-tab-courses"', $html);
        $this->assertStringContainsString('id="fee-tab-resources"', $html);
        $at = (int) strpos($html, 'id="resource-prices"');
        $this->assertGreaterThan(0, $at);
        $panel = substr($html, $at);
        $this->assertStringContainsString('data-res-filter', $panel);
        $this->assertStringContainsString('name="rtype"', $panel);
        $this->assertStringContainsString('name="rsort"', $panel);
        foreach (rh_paid_items() as $slug => $it) {
            $this->assertMatchesRegularExpression('#name="ref" value="' . preg_quote(e($slug), '#') . '"><input type="hidden" name="months" value="0">#', $panel, "$slug adds once, with no term");
        }
        $this->assertStringNotContainsString('name="months" value="3"', $panel, 'no subscription terms for resources');
        $sorted = $this->page('/pricing', ['rsort' => 'price_asc'])['html'];
        $prices = [];
        preg_match_all('#<tr data-cat="[a-z_-]+" data-price="(\d+)"#', $sorted, $m);
        $prices = array_map('intval', array_filter($m[1], fn ($p) => $p !== '0' && $p !== ''));
        $copy = $prices;
        sort($copy);
        $this->assertSame($copy, $prices, 'sorted by price, lowest first');
    }

    public function test_page_is_short_and_scannable(): void
    {
        // PL-076/077: the two banner cards stay (PL-077), at most four points a plan, and 8 course fees before "Show all"
        $this->needsDatabase();
        $html = $this->page('/pricing')['html'];
        $this->assertSame(2, substr_count($html, 'class="pricing-model__card '), 'the subscription and add-on cards');
        foreach (t_list('marketing.pricing.plans') as $code => $copy) {
            if ($code !== 'plan.free') {
                $this->assertLessThanOrEqual(4, count($copy['features']), "$code lists at most four points");
            }
        }
        $this->assertStringContainsString('<input class="fee-more__input visually-hidden" type="checkbox" id="fee-more">', $html);
        $this->assertGreaterThan(0, substr_count($html, 'class="is-more"'), 'the rest of the courses wait behind Show all');
        $this->assertStringContainsString('<label class="btn btn--ghost btn--sm fee-more__btn" for="fee-more">', $html);
    }
}
