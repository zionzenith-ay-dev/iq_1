<?php
/**
 * IQSkool — Feature test for /blog/post: there are no posts yet, so every slug is a 404 with the shared error page (no empty article shell).
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Blog_PostPageTest extends PageTestCase
{
    public function test_unknown_post_is_404(): void
    {
        $this->assertErrorPage($this->page('/blog/post', ['slug' => 'anything']), 404);
        $this->assertErrorPage($this->page('/blog/post'), 404);
    }
}
