<?php
/**
 * IQSkool — Feature test for /search: an empty search shows the box; a query lists matching pages, courses and subjects with their type, escapes what was typed, and says so when nothing matches.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class SearchPageTest extends PageTestCase
{
    public function test_empty_search_shows_the_box(): void
    {
        $html = $this->assertHtmlPage($this->page('/search'), 200, self::copy('marketing.search.meta.title'));
        $this->assertForm($html, '/search', ['q'], 'get');
        $this->assertStringNotContainsString('noindex', $html, 'the empty search page itself may be indexed');
    }

    public function test_results_and_escaping(): void
    {
        $this->needsDatabase();
        $results = site_search('Mathematics');
        $this->assertNotEmpty($results);
        $html = $this->assertHtmlPage($this->page('/search', ['q' => 'Mathematics']));
        $this->assertStringContainsString(e($results[0]['title']), $html);
        $this->assertStringContainsString('href="' . e($results[0]['url']) . '"', $html);
        $this->assertStringContainsString('noindex', $html, 'result pages are not indexed');
    }

    public function test_no_results_and_hostile_input(): void
    {
        $html = $this->assertHtmlPage($this->page('/search', ['q' => '<b>zzqqxx</b>']));
        $this->assertStringContainsString(e(t('marketing.search.none', ['q' => '<b>zzqqxx</b>'])), $html);
        $this->assertStringNotContainsString('<b>zzqqxx', $html);
    }
}
