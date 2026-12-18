<?php
/**
 * IQSkool — Feature test for (error 500): the 500 page sets status 500, uses the shared layout, is not indexed and links back home.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Errors_500PageTest extends PageTestCase
{
    public function test_error_page(): void
    {
        $this->assertErrorPage($this->page('/errors/500', [], [], IQS_ROOT . '/public/errors/500.php'), 500);
    }
}
