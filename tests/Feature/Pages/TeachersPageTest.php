<?php
/**
 * IQSkool — Feature test for /teachers: the EdNet Lab teachers page shows its hero (eyebrow, title, lead, call to action), the
 * problems and solutions, what you get, the matching plans from the price book in the new price cards (#plans),
 * getting started and the FAQ, and ends with the call to action.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class TeachersPageTest extends PageTestCase
{
    public function test_audience_page(): void
    {
        $html = $this->assertHtmlPage($this->page('/teachers'), 200, self::copy('marketing.teachers.meta.title'));
        $c = 'marketing.teachers';
        foreach (['title', 'lead', 'cta', 'plans_title'] as $k) {
            $this->assertStringContainsString(self::copy("$c.$k"), $html, $k);
        }
        $this->assertStringContainsString(self::copy('marketing.audience.eyebrow') . ' · ' . self::copy('common.nav.teachers'), $html);
        $this->assertSame(1, substr_count($html, '<h1'), 'one page heading');
        foreach (['problems', 'solutions', 'steps'] as $part) {
            foreach (t_list("$c.$part") as $item) {
                $this->assertStringContainsString(e($item), $html, $part);
            }
        }
        foreach (t_list("$c.features") as $f) {
            $this->assertStringContainsString(e($f['title']), $html);
        }
        foreach (t_list("$c.faq") as $f) {
            $this->assertStringContainsString(e($f['q']), $html);
        }
        $this->assertStringContainsString(self::copy('marketing.home.cta_title'), $html);
    }

    public function test_plans_show_in_price_cards(): void
    {
        $html = $this->page('/teachers')['html'];
        $plans = substr($html, (int) strpos($html, 'id="plans"'));
        $byCode = array_column(catalog_plans_safe((string) config('app.region')), null, 'code');
        foreach (t_list('marketing.teachers.plans') as $code) {
            $this->assertArrayHasKey($code, $byCode);
            $variant = str_replace('_', '-', substr((string) strrchr('.' . $code, '.'), 1));
            $this->assertStringContainsString('price-card--' . $variant, $plans, "$code card");
            $this->assertStringContainsString('>' . e($byCode[$code]['name']) . '</h3>', $plans);
        }
        $this->assertStringContainsString('href="/pricing"', $plans);
    }
}
