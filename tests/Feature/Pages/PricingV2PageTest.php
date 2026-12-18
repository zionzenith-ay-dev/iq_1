<?php
/**
 * IQSkool — Feature test for /pricing-v2 (PL-079, live since PL-080): Free, Pro, Elite and Genius (no Standard), a
 * price for every class category and term from the price book (CSS-only pickers), a Choose button per class that
 * adds the plan with its class category to the cart, and the collapsible Family & school builder in the right sidebar.
 * The main nav's Pricing link opens this page. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class PricingV2PageTest extends PageTestCase
{
    public function test_live_plans_for_every_level_and_term(): void
    {
        $html = $this->assertHtmlPage($this->page('/pricing-v2'), 200, self::copy('pricingv2.meta.title'));
        $this->assertStringNotContainsString('<meta name="robots" content="noindex">', $html, 'the live page is indexed');
        $this->assertStringNotContainsString('pv2-card--standard', $html, 'Standard is gone (split into Free and Pro)');
        foreach (['free', 'pro', 'elite', 'genius'] as $plan) {
            $this->assertStringContainsString('pv2-card--' . $plan, $html, $plan);
        }
        $this->assertStringContainsString('pv2-card--elite pv2-card--rec', $html, 'PL-082: Elite is Recommended');
        $this->assertStringContainsString('pv2-card--genius pv2-card--special', $html, 'Genius is Special');
        $this->assertStringContainsString('id="pv2-super"', $html, 'the Super plan footnote');
        $this->assertStringContainsString('id="pv2-addons-modal"', $html, 'one add-ons modal');
        $this->assertStringContainsString('<th scope="col" class="is-super">', $html, 'PL-084: Super in the compare table');
        $this->assertSame(count(t_list('pricingv2.rows')) + 1, substr_count($html, 'class="is-super"'), 'a Super cell on every row');
        $this->assertStringContainsString('class="table-wrap pv2-table-wrap" tabindex="0" role="region"', $html, 'the table scrolls by keyboard on phones');
        $this->assertStringContainsString('src="/assets/js/addons.js', $html);
        if (!db_available()) {
            return;   // prices come from the price book
        }
        $this->assertStringContainsString('name="plan" value="plan.super"', $html, 'PL-083: Super goes in the cart');
        $this->assertStringContainsString('data-money="34925000"', $html, 'Super at its annual price');
        $this->assertStringContainsString('data-addons', $html, 'PL-084: the add-ons modal is a checklist');
        $this->assertStringContainsString('name="action" value="addons"', $html);
        $lists = cart_addon_lists();
        $this->assertSame(count($lists['techkids']) + count($lists['ednet']) + count($lists['resource']), substr_count($html, 'name="pick[]"'), 'a checkbox for every course and resource');
        $this->assertStringContainsString('value="course:python"', $html);
        if (!db_available()) {
            return;
        }
        foreach (['el', 'jr', 'sr', 'al'] as $lv) {
            $this->assertStringContainsString('id="pv2-lv-' . $lv . '"', $html);
            foreach ([3, 6, 12] as $n) {
                $this->assertSame(3, substr_count($html, 'pv2-price--' . $lv . '-' . $n . '"'), "$lv/$n on every paid plan");
            }
            $this->assertSame(3, substr_count($html, 'pv2-cta pv2-cta--' . $lv . '"'), "a Choose button per paid plan for $lv");
        }
        // Senior Secondary Pro is priced for its class (not the Elementary list price).
        $sr = (int) billing_price('plan.pro', 3, 'high-school')['amount_minor'];
        $this->assertMatchesRegularExpression('/pv2-price--sr-3"><span class="pv2-card__amount"><span data-money="' . intdiv($sr, 3) . '"/', $html);
        $this->assertStringContainsString('name="level" value="high-school"', $html, 'Choose carries the class category');
    }

    public function test_family_and_school_builder_sidebar(): void
    {
        $html = $this->assertHtmlPage($this->page('/pricing-v2'), 200, self::copy('pricingv2.meta.title'));
        $this->assertStringContainsString('<details class="gp" data-gp>', $html, 'PL-082: collapsed until needed');
        $this->assertStringContainsString('action="/handlers/group-plan"', $html);
        $this->assertSame(4, substr_count($html, 'data-gp-row>'), 'three rows plus the template');
        $this->assertStringContainsString('name="members[0][techkids]"', $html);
        $this->assertStringContainsString('name="members[0][resource]"', $html);
        $this->assertStringContainsString('src="/assets/js/group-plan.js', $html);
    }

    public function test_nav_points_to_this_page(): void
    {
        $nav = (string) file_get_contents(dirname(__DIR__, 3) . '/templates/partials/nav-links.php');
        $this->assertStringContainsString('href="/pricing-v2"', $nav);
    }
}
