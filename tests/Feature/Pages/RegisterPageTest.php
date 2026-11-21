<?php
/**
 * IQSkool — Feature test for /register: the sign-up form asks for role, name, email, birth month and year (for learners), guardian email, password twice and the terms, and posts to the CSRF-protected handler with a honeypot.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class RegisterPageTest extends PageTestCase
{
    public function test_sign_up_form(): void
    {
        $html = $this->assertHtmlPage($this->page('/register'));
        $this->assertForm($html, '/handlers/register', ['role', 'name', 'email', 'birth_month', 'birth_year', 'guardian_email', 'password', 'password_confirm', 'terms', 'website']);
        $this->assertLabelsMatchFields($html);
        foreach ((array) config('auth.registerable_roles') as $role) {
            $this->assertStringContainsString('value="' . e($role) . '"', $html, "role $role");
        }
        $this->assertStringContainsString('href="/legal/terms"', $html);
        $this->assertStringContainsString('href="/legal/privacy"', $html);
    }

    public function test_role_from_the_link_is_preselected_and_bad_roles_ignored(): void
    {
        $html = $this->page('/register', ['role' => 'parent'])['html'];
        $this->assertMatchesRegularExpression('/value="parent"[^>]*(checked|selected)/', $html);
        $html = $this->page('/register', ['role' => '"><x>'])['html'];
        $this->assertStringNotContainsString('"><x>', $html);
    }
}
