<?php
/**
 * IQSkool — Feature test for /auth/social-complete: finishing a social sign-up needs a pending social profile; without one the visitor goes to the normal sign-up page.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Auth_SocialCompletePageTest extends PageTestCase
{
    public function test_without_pending_profile_goes_to_register(): void
    {
        $this->assertRedirect($this->page('/auth/social-complete'), '/register');
    }
}
