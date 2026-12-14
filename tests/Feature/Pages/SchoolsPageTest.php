<?php
/**
 * IQSkool — Feature test for /schools: the EdNet schools page shows its hero (eyebrow, title, lead, call to action), the
 * problems and solutions, what you get, the matching plans from the price book in the new price cards (#plans),
 * getting started and the FAQ, and ends with the demo-request form posting to the CSRF-protected handler.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class SchoolsPageTest extends PageTestCase
{
    public function test_audience_page(): void
    {
        $html = $this->assertHtmlPage($this->page('/schools'), 200, self::copy('marketing.schools.meta.title'));
        $c = 'marketing.schools';
        foreach (['title', 'lead', 'cta', 'plans_title'] as $k) {
            $this->assertStringContainsString(self::copy("$c.$k"), $html, $k);
        }
        $this->assertStringContainsString(self::copy('marketing.audience.eyebrow') . ' · ' . self::copy('common.nav.schools'), $html);
        $this->assertSame(1, substr_count($html, '<h1'), 'one page heading');
        foreach (['problems', 'solutions', 'steps'] as $part) {
            foreach (t_list("$c.$part") as $item) {
                $this->assertStringContainsString(e($item), $html, $part);
            }
        }
        foreach (t_list("$c.features") as $f) {
            $this->assertStringContainsString(e($f['title']), $html);
        }
        $this->assertStringContainsString('class="hero-media"', $html, 'photo hero with sample app cards');
        $this->assertStringContainsString(self::copy('marketing.module.sample'), $html, 'the app cards are labelled as a sample');
        foreach (['loop', 'journey'] as $part) {
            $this->assertCount(4, t_list("$c.engage.$part"));
            foreach (t_list("$c.engage.$part") as $item) {
                $this->assertStringContainsString(e($item['title']), $html, $part);
            }
        }
        foreach (t_list("$c.faq") as $f) {
            $this->assertStringNotContainsString(e($f['q']), $html, 'questions live on /faq');
        }
        $this->assertStringContainsString('href="/faq#schools"', $html);
        $this->assertStringContainsString('<a class="btn btn--primary btn--lg" href="#demo">', $html, 'the hero button goes to the demo form');
    }

    public function test_plans_show_in_price_cards(): void
    {
        $html = $this->page('/schools')['html'];
        $plans = substr($html, (int) strpos($html, 'id="plans"'));
        $byCode = array_column(catalog_plans_safe((string) config('app.region')), null, 'code');
        foreach (t_list('marketing.schools.plans') as $code) {
            $this->assertArrayHasKey($code, $byCode);
            $variant = str_replace('_', '-', substr((string) strrchr('.' . $code, '.'), 1));
            $this->assertStringContainsString('price-card--' . $variant, $plans, "$code card");
            $this->assertStringContainsString('>' . e($byCode[$code]['name']) . '</h3>', $plans);
        }
        $this->assertStringContainsString('href="/pricing"', $plans);
    }

    public function test_demo_form(): void
    {
        $html = $this->page('/schools')['html'];
        $this->assertStringContainsString(self::copy('marketing.schools.form_title'), $html);
        $this->assertStringContainsString('id="demo"', $html);
        $this->assertForm($html, '/handlers/school-demo-request', ['name', 'email', 'phone', 'organisation', 'role', 'learners_count', 'message', 'website']);
        $this->assertLabelsMatchFields($html);
    }
}
