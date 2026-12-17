<?php
/**
 * IQSkool — Unit tests for includes/site_functions.php: the module list, safe data loading that never breaks a page,
 * contact tickets, public search (short queries, LIKE wildcards escaped, every result type has a real URL),
 * status checks, the public URL list used by the sitemap and smoke test, and the newsletter's double opt-in
 * (sign-up never reveals membership, confirm and unsubscribe only by token, retention). Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SiteFunctionsTest extends TestCase
{
    public function test_modules_have_a_page_copy_and_colour(): void
    {
        $modules = site_modules();
        $this->assertSame(['studymate', 'techkids', 'examprep', 'mindgames', 'ednet', 'resources'], array_keys($modules));
        $this->assertSame('mindgames', site_module('olympiad')['parent'], 'the Olympiad is part of MindGames');
        foreach ($modules as $code => $m) {
            $file = IQS_ROOT . '/public' . $m['url'];
            $this->assertTrue(is_file("$file.php") || is_file("$file/index.php"), "$code page exists");
            $this->assertNotSame("common.modules.$code.name", t("common.modules.$code.name"), "$code has a name");
            $this->assertStringContainsString('--c-' . $m['color'] . ':', (string) file_get_contents(IQS_ROOT . '/public/assets/css/tokens.css'), "$code colour token");
        }
    }

    public function test_safe_returns_the_default_when_the_loader_fails(): void
    {
        $this->assertSame(['fallback'], site_safe(static function (): array {
            throw new \RuntimeException('boom');
        }, ['fallback']));
        if (db_available()) {
            $this->assertSame(42, site_safe(static fn (): int => 42, 0));
        }
    }

    public function test_search_ignores_short_queries_and_escapes_wildcards(): void
    {
        $this->assertSame([], site_search(''));
        $this->assertSame([], site_search(' a '));
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $this->assertSame([], site_search('%%'), '% is a literal, not "match everything"');
        $this->assertSame([], site_search('__'), '_ is a literal');
    }

    public function test_search_results_point_at_real_pages(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $results = array_merge(site_search('Mathematics'), site_search('design'), site_search('WAEC'));
        $this->assertNotEmpty($results);
        $types = [];
        foreach ($results as $r) {
            $this->assertContains($r['type'], ['techkids', 'studymate', 'examprep', 'resources']);
            $this->assertNotSame('', $r['title']);
            $path = (string) parse_url($r['url'], PHP_URL_PATH);
            $this->assertTrue(is_file(IQS_ROOT . "/public$path.php") || is_file(IQS_ROOT . "/public$path/index.php")
                || is_file(IQS_ROOT . '/public' . dirname($path) . '/_level.php'), "{$r['url']} is served");
            $types[$r['type']] = true;
        }
        $this->assertGreaterThanOrEqual(2, count($types), 'searches several kinds of content');
    }

    public function test_status_reports_web_and_database(): void
    {
        $s = site_status();
        $this->assertTrue($s['web']);
        $this->assertSame(db_available(), $s['database']);
    }

    public function test_public_urls(): void
    {
        $urls = site_public_urls();
        $this->assertSame(count($urls), count(array_unique($urls)), 'no duplicates');
        foreach (['/', '/pricing-v2', '/legal/privacy', '/contact'] as $u) {
            $this->assertContains($u, $urls);
        }
        foreach ($urls as $u) {
            $this->assertStringStartsWith('/', $u);
            $this->assertDoesNotMatchRegularExpression('#^/(learn|parent|teach|admin|account|author|handlers|api|dev)\b#', $u, 'public only');
        }
        if (db_available()) {
            $this->assertContains('/studymate/elementary', $urls);
            $this->assertNotEmpty(preg_grep('#^/techkids/course\?slug=#', $urls));
        }
    }

    public function test_create_ticket(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $id = site_create_ticket('contact', ['name' => 'Unit Test', 'email' => 'unit@example.com', 'subject' => 'support', 'message' => 'Hello from the unit test']);
        try {
            $row = db_one('SELECT kind, name, email, message, request_id FROM sup_tickets WHERE id = ?', [$id]);
            $this->assertSame('contact', $row['kind']);
            $this->assertSame('unit@example.com', $row['email']);
            $this->assertNotEmpty($row['request_id']);
        } finally {
            db_exec('DELETE FROM sup_tickets WHERE id = ?', [$id]);
        }
    }

    public function test_newsletter_double_opt_in(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $email = 'nl-' . bin2hex(random_bytes(4)) . '@example.com';
        try {
            $raw = newsletter_subscribe(strtoupper($email));
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $raw);
            $row = newsletter_find($raw);
            $this->assertSame($email, $row['email'], 'stored lower-case');
            $this->assertSame('pending', $row['status'], 'nothing is sent until confirmed');
            $this->assertNull(newsletter_find(str_repeat('0', 64)));
            $this->assertNull(newsletter_find('not-a-token'));
            $this->assertFalse(newsletter_confirm(str_repeat('0', 64)));

            $again = newsletter_subscribe($email);
            $this->assertNull(newsletter_find($raw), 'a new sign-up replaces the old link');
            $this->assertTrue(newsletter_confirm($again));
            $this->assertSame('confirmed', newsletter_find($again)['status']);
            $this->assertSame('', newsletter_subscribe($email), 'a confirmed address is left alone (and no email is sent)');

            $this->assertTrue(newsletter_unsubscribe($again));
            $this->assertSame('unsubscribed', newsletter_find($again)['status']);
            $this->assertFalse(newsletter_confirm($again), 'an unsubscribed link cannot re-confirm');

            db_exec('UPDATE mkt_newsletter_subscribers SET unsubscribed_at = DATE_SUB(CURRENT_TIMESTAMP(3), INTERVAL 31 DAY) WHERE email = ?', [$email]);
            $this->assertGreaterThanOrEqual(1, newsletter_retention());
            $this->assertStringStartsWith('erased:', (string) newsletter_find($again)['email'], 'old unsubscribes are anonymised');
        } finally {
            db_exec("DELETE FROM mkt_newsletter_subscribers WHERE email = ? OR email = CONCAT('erased:', SHA2(?, 256))", [$email, $email]);
        }
    }

    public function test_newsletter_unconfirmed_signups_expire(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $email = 'nl-' . bin2hex(random_bytes(4)) . '@example.com';
        $raw = newsletter_subscribe($email);
        db_exec('UPDATE mkt_newsletter_subscribers SET created_at = DATE_SUB(CURRENT_TIMESTAMP(3), INTERVAL 31 DAY) WHERE email = ?', [$email]);
        $this->assertFalse(newsletter_confirm($raw), 'links expire after 30 days');
        newsletter_retention();
        $this->assertNull(newsletter_find($raw), 'and the sign-up is deleted');
    }
}
