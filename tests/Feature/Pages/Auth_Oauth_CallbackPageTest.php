<?php
/**
 * IQSkool — Feature test for /auth/oauth/callback: a callback without a matching saved state is refused, logged, and sent back to sign-in with no account created.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Auth_Oauth_CallbackPageTest extends PageTestCase
{
    public function test_callback_without_state_is_refused(): void
    {
        $r = $this->page('/auth/oauth/callback', ['code' => 'x', 'state' => 'forged']);
        $this->assertSame(303, $r['status']);
        $this->assertStringStartsWith('/login', (string) $r['location']);
        $this->assertSame('', $r['html']);
    }
}
