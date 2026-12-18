<?php
/**
 * IQSkool — Feature test for /verify-phone: phone verification is for signed-in adults: a visitor is sent to sign in first.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class VerifyPhonePageTest extends PageTestCase
{
    public function test_requires_sign_in(): void
    {
        $r = $this->page('/verify-phone');
        $this->assertSame(303, $r['status']);
        $this->assertStringStartsWith('/login', (string) $r['location']);
    }

    public function test_page_posts_codes_to_csrf_handlers(): void
    {
        $src = (string) file_get_contents(IQS_ROOT . '/public/verify-phone.php');
        $this->assertStringContainsString('require_login()', $src);
        $this->assertStringContainsString('csrf_field()', $src);
    }
}
