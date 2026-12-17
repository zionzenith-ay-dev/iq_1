<?php
/**
 * IQSkool — Feature test for /pricing-v2 (PL-079): the static pricing proposal. It is noindex and says it is not live,
 * shows Free, Standard, Pro, Elite and Genius, has a price for every class category and term (CSS-only pickers),
 * and renders without the database. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class PricingV2PageTest extends PageTestCase
{
    public function test_the_proposal_shows_every_plan_level_and_term(): void
    {
        $html = $this->assertHtmlPage($this->page('/pricing-v2'), 200, self::copy('pricingv2.meta.title'));
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $html, 'a proposal is not indexed');
        $this->assertStringContainsString(self::copy('pricingv2.proposal'), $html, 'says it is not live');
        foreach (['free', 'standard', 'pro', 'elite', 'genius'] as $plan) {
            $this->assertStringContainsString('pv2-card--' . $plan, $html, $plan);
        }
        foreach (['el', 'jr', 'sr', 'al'] as $lv) {
            $this->assertStringContainsString('id="pv2-lv-' . $lv . '"', $html);
            foreach ([3, 6, 12] as $n) {
                $this->assertSame(4, substr_count($html, 'pv2-price--' . $lv . '-' . $n . '"'), "$lv/$n on every paid plan");
            }
        }
        // Standard comes before Pro, and Pro is the recommended plan.
        $this->assertLessThan(strpos($html, 'pv2-card--pro'), strpos($html, 'pv2-card--standard'));
        $this->assertStringContainsString('pv2-card--pro pv2-card--rec', $html);
        // Senior Secondary Pro for 12 months: ₦5,500 − 20% = ₦4,400 a month.
        $this->assertMatchesRegularExpression('/pv2-price--sr-12".*?₦4,400/su', $html);
    }

    public function test_it_needs_no_database(): void
    {
        $src = (string) file_get_contents(dirname(__DIR__, 3) . '/public/pricing-v2.php');
        $this->assertDoesNotMatchRegularExpression('/\bdb_(one|all|exec)\(|catalog_plans/', $src);
    }
}
