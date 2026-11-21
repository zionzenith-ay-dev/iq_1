<?php
/**
 * IQSkool — Feature test for /legal/refunds: the refunds page shows its title, the draft notice (pending legal review), the plain-language summary and every section.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Legal_RefundsPageTest extends PageTestCase
{
    public function test_legal_page(): void
    {
        $content = t_list('legal.pages')['refunds'];
        $html = $this->assertHtmlPage($this->page('/legal/refunds'), 200, e($content['title']));
        $this->assertStringContainsString(self::copy('legal.draft'), $html, 'marked as a draft until legal review');
        foreach ($content['summary'] as $line) {
            $this->assertStringContainsString(e($line), $html);
        }
        foreach ($content['sections'] as $s) {
            $this->assertStringContainsString(e($s['h']), $html);
            $this->assertStringContainsString(e($s['p']), $html);
        }
    }
}
