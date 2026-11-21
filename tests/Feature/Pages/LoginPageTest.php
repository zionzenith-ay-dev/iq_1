<?php
/**
 * IQSkool — Feature test for /login: the sign-in form posts email and password to the CSRF-protected handler; social buttons appear only for configured providers; other ways to sign in are linked.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class LoginPageTest extends PageTestCase
{
    public function test_sign_in_form(): void
    {
        $html = $this->assertHtmlPage($this->page('/login'));
        $this->assertForm($html, '/handlers/login', ['email', 'password']);
        $this->assertLabelsMatchFields($html);
        $this->assertMatchesRegularExpression('/name="password"[^>]*autocomplete="current-password"|autocomplete="current-password"[^>]*name="password"/', $html);
        $this->assertStringContainsString('href="/forgot-password"', $html);
        $this->assertStringContainsString('href="/register"', $html);
        $this->assertStringContainsString('noindex', $html, 'sign-in pages are not indexed');
    }

    public function test_only_configured_providers_are_offered(): void
    {
        $html = $this->page('/login')['html'];
        foreach (['google', 'facebook', 'linkedin'] as $p) {
            $shown = str_contains($html, '/auth/oauth?provider=' . $p);
            $this->assertSame(isset(oauth_providers()[$p]), $shown, $p);
        }
    }
}
