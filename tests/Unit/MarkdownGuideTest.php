<?php
/**
 * IQSkool — Unit test for md_html() (includes/view_functions.php), the Markdown renderer of the developer guides:
 * escapes raw HTML, keeps only safe links, opens linked guides inside the dev dashboard, and renders headings,
 * lists, tables and code.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MarkdownGuideTest extends TestCase
{
    public function test_raw_html_and_unsafe_links_are_neutralised(): void
    {
        $html = md_html("<script>alert(1)</script>\n\n[bad](javascript:alert(1)) [ok](https://example.org) [img](\" onerror=x)");
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        preg_match_all('/<a [^>]*>/', $html, $tags);
        $this->assertSame(['<a href="https://example.org" rel="noopener noreferrer">'], $tags[0], 'only the safe link becomes a link');
    }

    public function test_structure_and_guide_links(): void
    {
        $html = md_html("## Set up\n\nSee [local setup](local-setup.md) and [other](not-a-guide.md).\n\n- one\n- **two**\n\n| A | B |\n|---|---|\n| `x` | y |\n\n```\n<b>code</b>\n```");
        $this->assertStringContainsString('<h3 id="set-up">Set up</h3>', $html);
        $this->assertStringContainsString('<a href="/dev/guides?doc=local-setup">local setup</a>', $html);
        $this->assertStringContainsString('and other.', $html, 'a link to a file that is not a guide becomes plain text');
        $this->assertStringContainsString('<ul><li>one</li><li><strong>two</strong></li></ul>', $html);
        $this->assertStringContainsString('<th scope="col">A</th>', $html);
        $this->assertStringContainsString('<td><code>x</code></td>', $html);
        $this->assertStringContainsString('<pre><code>&lt;b&gt;code&lt;/b&gt;</code></pre>', $html);
    }
}
