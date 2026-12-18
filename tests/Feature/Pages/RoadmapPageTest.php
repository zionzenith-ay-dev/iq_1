<?php
/**
 * IQSkool — Feature test for /roadmap: the platform roadmap (moved from the home page) lists every coming platform with
 * its launch date and product link, and the waitlist card; the footer links to it. Shared layout checks included.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class RoadmapPageTest extends PageTestCase
{
    public function test_lists_every_coming_platform_and_the_waitlist(): void
    {
        $html = $this->assertHtmlPage($this->page('/roadmap'), 200, self::copy('marketing.roadmap.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.roadmap.title'), $html);
        foreach (t_list('marketing.roadmap.items') as $item) {
            $this->assertStringContainsString('href="/products#' . $item['code'] . '"', $html);
            $this->assertStringContainsString(e($item['text']), $html);
            $this->assertStringContainsString(e(t('marketing.roadmap.when', ['when' => t('marketing.' . $item['code'] . '.when')])), $html);
        }
        $this->assertStringContainsString(self::copy('marketing.roadmap.waitlist_title'), $html);
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
    }

    public function test_footer_links_to_the_roadmap(): void
    {
        $this->assertStringContainsString('href="/roadmap"', $this->page('/about')['html']);
    }
}
