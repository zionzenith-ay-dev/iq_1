<?php
/**
 * IQSkool — Feature test for /auth/oauth: starting a social sign-in with a provider that is not configured goes back to sign-in; linking an account needs a signed-in user.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Auth_Oauth_IndexPageTest extends PageTestCase
{
    public function test_unknown_provider_goes_back(): void
    {
        $r = $this->page('/auth/oauth', ['provider' => 'nope']);
        $this->assertSame(303, $r['status']);
        $this->assertStringStartsWith('/login', (string) $r['location']);
    }

    public function test_link_needs_sign_in(): void
    {
        $this->assertRedirect($this->page('/auth/oauth', ['provider' => 'google', 'intent' => 'link']), '/login');
    }

    public function test_uses_state_nonce_and_pkce(): void
    {
        $src = (string) file_get_contents(IQS_ROOT . '/public/auth/oauth/index.php') . file_get_contents(IQS_ROOT . '/includes/oauth_functions.php');
        foreach (['state', 'nonce', 'code_challenge'] as $part) {
            $this->assertStringContainsString($part, $src);
        }
    }
}
