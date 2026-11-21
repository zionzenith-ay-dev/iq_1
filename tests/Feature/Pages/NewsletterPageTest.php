<?php
/**
 * IQSkool — Feature test for /newsletter: without a link it shows the adults-only sign-up form (email, 18+ box,
 * honeypot, CSRF); a valid emailed link shows confirm and unsubscribe buttons but changes nothing on a visit; a bad
 * link says so. The handler only acts on POST. Renders the real page (tests/Support/PageClient.php). Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class NewsletterPageTest extends PageTestCase
{
    public function test_sign_up_form(): void
    {
        $html = $this->assertHtmlPage($this->page('/newsletter'), 200, self::copy('marketing.newsletter.meta.title'));
        $this->assertForm($html, '/handlers/newsletter-subscribe', ['action', 'email', 'adult', 'website']);
        $this->assertLabelsMatchFields($html);
        $this->assertStringNotContainsString('noindex', $html, 'the sign-up page may be indexed');
        foreach (t_list('marketing.newsletter.promises') as $p) {
            $this->assertStringContainsString(e($p), $html);
        }
    }

    public function test_bad_link(): void
    {
        $html = $this->assertHtmlPage($this->page('/newsletter', ['token' => str_repeat('0', 64)]));
        $this->assertStringContainsString(self::copy('marketing.newsletter.invalid'), $html);
        $this->assertStringContainsString('noindex', $html, 'personal links are never indexed');
        $this->assertStringNotContainsString('value="confirm"', $html);
    }

    public function test_valid_link_shows_buttons_and_changes_nothing(): void
    {
        $this->needsDatabase();
        $email = 'nl-page-' . bin2hex(random_bytes(4)) . '@example.com';
        $raw = newsletter_subscribe($email);
        try {
            $html = $this->assertHtmlPage($this->page('/newsletter', ['token' => $raw]));
            $this->assertStringContainsString(e($email), $html);
            $this->assertMatchesRegularExpression('/name="action" value="confirm"/', $html);
            $this->assertMatchesRegularExpression('/name="action" value="unsubscribe"/', $html);
            $this->assertSame('pending', newsletter_find($raw)['status'], 'visiting the link (or a mail scanner) confirms nothing');
        } finally {
            db_exec('DELETE FROM mkt_newsletter_subscribers WHERE email = ?', [$email]);
        }
    }

    public function test_handler_is_post_only_and_adults_only(): void
    {
        $src = (string) file_get_contents(IQS_ROOT . '/public/handlers/newsletter-subscribe.php');
        $this->assertStringContainsString('require_post()', $src);
        $this->assertStringContainsString("'adult' => 'required'", $src);
        $this->assertStringContainsString('rate_limit(', $src);
        $this->assertStringContainsString("['website']", $src, 'honeypot');
    }
}
