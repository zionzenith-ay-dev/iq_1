<?php
/**
 * IQSkool — Feature test for /resource-hub: after "A library that grows with your child" the page shows only the sample
 * resources (eBooks, eWorkbooks, ed-tools, software; IQSkool's own and partner picks) with the affiliate disclosure —
 * labelled as samples, with no shop links — and ends there. Renders the real page (tests/Support/PageClient.php). Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ResourceHub_IndexPageTest extends PageTestCase
{
    public function test_sample_resources_follow_the_library_loop(): void
    {
        $html = $this->assertHtmlPage($this->page('/resource-hub'), 200, self::copy('marketing.resources.meta.title'));
        $loop = strpos($html, self::copy('marketing.resources.engage.loop_title'));
        $samples = strpos($html, 'id="samples"');
        $this->assertNotFalse($loop);
        $this->assertGreaterThan($loop, $samples, 'samples come after the loop');
        $this->assertStringContainsString(self::copy('marketing.resources.samples.note'), $html, 'labelled as samples');
        foreach (['ebooks', 'eworkbooks', 'edtools', 'software'] as $g) {
            $this->assertStringContainsString('id="res-' . $g . '"', $html);
            $sources = array_column(t_list("marketing.resources.samples.groups.$g.items"), 'source');
            $this->assertContains('own', $sources, "$g has IQSkool items");
            foreach (t_list("marketing.resources.samples.groups.$g.items") as $item) {
                $this->assertStringContainsString(e($item['title']), $html);
            }
        }
        $this->assertContains('affiliate', array_merge(...array_map(fn ($g) => array_column(t_list("marketing.resources.samples.groups.$g.items"), 'source'), ['ebooks', 'edtools', 'software'])));
        $this->assertStringContainsString(self::copy('marketing.resources.disclosure'), $html);
    }

    public function test_page_ends_after_the_samples(): void
    {
        $html = $this->page('/resource-hub')['html'];
        $main = substr($html, (int) strpos($html, 'id="samples"'), (int) strpos($html, '<footer') - (int) strpos($html, 'id="samples"'));
        $this->assertSame(0, substr_count($main, '<section'), 'nothing after the samples');
        foreach (['marketing.resources.engage.journey_title', 'marketing.module.how_title', 'marketing.resources.categories_title', 'marketing.home.cta_title'] as $k) {
            $this->assertStringNotContainsString('>' . self::copy($k) . '</h2>', $html, $k);
        }
        $this->assertStringNotContainsString('href="/faq#resources"', $html);
        $this->assertDoesNotMatchRegularExpression('#<a[^>]+href="https?://(?!(www\.)?iqskool)#', $main, 'no partner shop links');
    }
}
