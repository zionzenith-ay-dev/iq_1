<?php
/**
 * IQSkool — Feature test for /verify-email: shows "check your inbox" with a resend form; an invalid link redirects back here with an error instead of signing anyone in.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class VerifyEmailPageTest extends PageTestCase
{
    public function test_check_inbox_and_resend(): void
    {
        $html = $this->assertHtmlPage($this->page('/verify-email'));
        $this->assertForm($html, '/handlers/verify-email', ['email']);
    }

    public function test_invalid_link_redirects_back(): void
    {
        $this->needsDatabase();
        $this->assertRedirect($this->page('/verify-email', ['token' => str_repeat('0', 64)]), '/verify-email');
    }
}
