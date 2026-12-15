<?php
/**
 * IQSkool — Feature test for /help/article: every help article renders its title and paragraphs, links back to the help centre and to contact; unknown slugs are 404.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Help_ArticlePageTest extends PageTestCase
{
    public function test_every_article_renders(): void
    {
        foreach (t_list('help.articles') as $slug => $a) {
            $html = $this->assertHtmlPage($this->page('/help/article', ['slug' => (string) $slug]));
            $this->assertStringContainsString(e($a['title']), $html, (string) $slug);
            foreach ($a['body'] as $p) {
                $this->assertStringContainsString(money_text($p), $html);
            }
            $this->assertStringContainsString('href="/help"', $html);
            $this->assertStringContainsString('href="/contact?topic=support"', $html);
        }
    }

    public function test_unknown_article_is_404(): void
    {
        $this->assertErrorPage($this->page('/help/article', ['slug' => 'nope']), 404);
    }
}
