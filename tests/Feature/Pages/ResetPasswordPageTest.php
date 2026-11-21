<?php
/**
 * IQSkool — Feature test for /reset-password: a missing, malformed or used link shows the "link expired" message and a way to ask again; a valid emailed link shows the new-password form.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ResetPasswordPageTest extends PageTestCase
{
    public function test_invalid_link(): void
    {
        foreach ([[], ['token' => 'abc'], ['token' => str_repeat('a', 64)]] as $q) {
            $html = $this->assertHtmlPage($this->page('/reset-password', $q));
            $this->assertStringContainsString(self::copy('auth.reset.invalid'), $html);
            $this->assertStringContainsString('href="/forgot-password"', $html);
            $this->assertStringNotContainsString('name="password"', $html);
        }
    }

    public function test_valid_link_shows_the_form(): void
    {
        $this->needsDatabase();
        $user = auth_find_user_by_email('parent@demo.iqskool.test');
        $this->assertNotNull($user, 'demo data loaded');
        $raw = auth_issue_token('reset_password', $user['id'], $user['email']);
        try {
            $html = $this->assertHtmlPage($this->page('/reset-password', ['token' => $raw]));
            $this->assertForm($html, '/handlers/reset-password', ['token', 'password']);
            $this->assertStringNotContainsString(self::copy('auth.reset.invalid'), $html);
            $this->assertStringContainsString('autocomplete="new-password"', $html);
        } finally {
            auth_consume_token((string) auth_find_token('reset_password', $raw)['id']);
        }
    }
}
