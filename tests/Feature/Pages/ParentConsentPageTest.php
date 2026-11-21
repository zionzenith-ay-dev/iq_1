<?php
/**
 * IQSkool — Feature test for /parent-consent: without a valid link the page explains it has expired; with a valid guardian link it names the child, explains what IQSkool collects, and posts approval to the CSRF-protected handler.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ParentConsentPageTest extends PageTestCase
{
    public function test_invalid_link(): void
    {
        $html = $this->assertHtmlPage($this->page('/parent-consent', ['token' => 'bad']));
        $this->assertStringContainsString(self::copy('auth.consent.invalid'), $html);
        $this->assertStringNotContainsString('/handlers/parent-consent', $html);
    }

    public function test_valid_link_shows_the_approval_form(): void
    {
        $this->needsDatabase();
        $child = auth_find_user_by_email('learner@demo.iqskool.test');
        $this->assertNotNull($child, 'demo data loaded');
        $raw = auth_issue_token('guardian_consent', $child['id'], 'guardian-test@example.com');
        try {
            $html = $this->assertHtmlPage($this->page('/parent-consent', ['token' => $raw]));
            $this->assertStringContainsString(e($child['display_name']), $html);
            $this->assertStringContainsString('action="/handlers/parent-consent"', $html);
            $this->assertStringContainsString('href="/legal/children-privacy"', $html);
        } finally {
            auth_consume_token((string) auth_find_token('guardian_consent', $raw)['id']);
        }
    }
}
