<?php
/**
 * IQSkool — Feature test for (error 404): the 404 page sets status 404, uses the shared layout, is not indexed and links back home.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Errors_404PageTest extends PageTestCase
{
    public function test_error_page(): void
    {
        $this->assertErrorPage($this->page('/errors/404', [], [], IQS_ROOT . '/public/errors/404.php'), 404);
    }
}
