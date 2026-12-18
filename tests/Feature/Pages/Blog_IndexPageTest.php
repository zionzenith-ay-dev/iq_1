<?php
/**
 * IQSkool — Feature test for /blog: no posts yet, so the page explains that and offers the waitlist.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Blog_IndexPageTest extends PageTestCase
{
    public function test_renders(): void
    {
        $html = $this->assertHtmlPage($this->page('/blog'), 200, self::copy('marketing.blog.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.blog.title'), $html);
        $this->assertStringContainsString(self::copy('marketing.blog.empty'), $html);
    }

    public function test_offers_the_waitlist(): void
    {
        $this->assertStringContainsString('/contact?topic=waitlist', $this->page('/blog')['html']);
    }
}
