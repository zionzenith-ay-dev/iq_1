<?php
/**
 * IQSkool — Feature test for /2fa: the two-step page is only reachable half-way through a staff sign-in: without a pending sign-in it sends the visitor to /login.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Page2faPageTest extends PageTestCase
{
    public function test_without_pending_sign_in_goes_to_login(): void
    {
        $this->assertRedirect($this->page('/2fa'), '/login');
    }

    public function test_form_posts_the_code_with_csrf(): void
    {
        $src = (string) file_get_contents(IQS_ROOT . '/public/2fa.php');
        $this->assertStringContainsString('/handlers/two-factor', $src);
        $this->assertStringContainsString('csrf_field()', $src);
        $this->assertStringContainsString('one-time-code', $src, 'the code field lets phones fill it in');
    }
}
