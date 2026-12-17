<?php
/**
 * IQSkool — Feature test for /start: the free onboarding page the header's "Start Free" opens — the limited launch
 * offer, what the free account includes, the four onboarding steps and the way to paid plans. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class StartPageTest extends PageTestCase
{
    public function test_free_onboarding_with_the_launch_offer(): void
    {
        $html = $this->assertHtmlPage($this->page('/start'), 200, self::copy('marketing.start.meta.title'));
        foreach (['title', 'offer.label', 'offer.title', 'offer.small', 'free_title', 'steps_title'] as $k) {
            $this->assertStringContainsString(self::copy("marketing.start.$k"), $html, $k);
        }
        foreach (t_list('marketing.start.steps') as $s) {
            $this->assertStringContainsString(e($s['title']), $html);
        }
        foreach (t_list('marketing.pricing.plans')['plan.free']['features'] as $f) {
            $this->assertStringContainsString(e($f), $html, 'what the free account includes');
        }
        $this->assertMatchesRegularExpression('#href="(/register\?role=parent|/contact\?topic=waitlist)"#', $html);
        $this->assertStringContainsString('href="/pricing-v2"', $html);
        $this->assertContains('/start', site_public_urls());
    }
}
