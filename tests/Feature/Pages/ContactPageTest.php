<?php
/**
 * IQSkool — Feature test for /contact: the contact form posts to the CSRF-protected handler with a honeypot, offers every topic, preselects the topic from the link, and shows the contact mailbox.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ContactPageTest extends PageTestCase
{
    public function test_form_and_topics(): void
    {
        $html = $this->assertHtmlPage($this->page('/contact'), 200, self::copy('marketing.contact.meta.title'));
        $this->assertForm($html, '/handlers/contact-submit', ['name', 'email', 'phone', 'topic', 'message', 'website']);
        $this->assertLabelsMatchFields($html);
        foreach (array_keys(t_list('marketing.contact.topics')) as $topic) {
            $this->assertStringContainsString('value="' . e($topic) . '"', $html, "topic $topic");
        }
        $this->assertStringContainsString(e((string) config('app.support_email')), $html, 'contact mailbox (D-13)');
        $this->assertStringContainsString('href="https://wa.me/2348030660006"', $html, 'WhatsApp is the support line 08030660006 (PL-068)');
    }

    public function test_topic_from_the_link_is_selected(): void
    {
        $html = $this->page('/contact', ['topic' => 'waitlist'])['html'];
        $this->assertMatchesRegularExpression('/<option value="waitlist"[^>]*selected/', $html);
    }

    public function test_unknown_topic_is_ignored(): void
    {
        $html = $this->page('/contact', ['topic' => '"><script>x</script>'])['html'];
        $this->assertStringNotContainsString('<script>x', $html);
    }
}
