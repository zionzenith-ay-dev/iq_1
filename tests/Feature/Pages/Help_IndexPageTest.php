<?php
/**
 * IQSkool — Feature test for /help: lists every help category and links to every article, with a search box that goes to /search.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Help_IndexPageTest extends PageTestCase
{
    public function test_categories_articles_and_search(): void
    {
        $html = $this->assertHtmlPage($this->page('/help'), 200, self::copy('help.meta.title'));
        $this->assertStringContainsString(self::copy('help.intro'), $html);
        foreach (t_list('help.categories') as $label) {
            $this->assertStringContainsString(e($label), $html);
        }
        foreach (array_keys(t_list('help.articles')) as $slug) {
            $this->assertStringContainsString('/help/article?slug=' . rawurlencode((string) $slug), $html);
        }
        $this->assertForm($html, '/search', ['q'], 'get');
    }
}
