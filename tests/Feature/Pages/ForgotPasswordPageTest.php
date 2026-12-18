<?php
/**
 * IQSkool — Feature test for /forgot-password: asks for an email and posts to the CSRF-protected handler; the reply never says whether the account exists.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ForgotPasswordPageTest extends PageTestCase
{
    public function test_form(): void
    {
        $html = $this->assertHtmlPage($this->page('/forgot-password'));
        $this->assertForm($html, '/handlers/forgot-password', ['email']);
        $this->assertLabelsMatchFields($html);
        $this->assertStringContainsString('href="/login"', $html);
    }
}
