<?php
/** IQSkool — Unit tests for includes/security_functions.php. Escaping, CSRF and flash messages (CLI: the session is a plain array). */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SecurityFunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        $_POST = [];
    }

    public function test_escape_html(): void
    {
        $this->assertSame('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
        $this->assertSame('O&#039;Brien &amp; Co', e("O'Brien & Co"));
        $this->assertSame('42', e(42));
        $this->assertSame('', e(null));
    }

    public function test_csrf_token_and_verify(): void
    {
        $token = csrf_token();
        $this->assertSame(64, strlen($token));
        $this->assertSame($token, csrf_token(), 'one token per session');
        $this->assertStringContainsString('name="_csrf" value="' . $token . '"', csrf_field());
        $this->assertFalse(csrf_verify(), 'missing token');
        $_POST['_csrf'] = 'wrong';
        $this->assertFalse(csrf_verify());
        $_POST['_csrf'] = $token;
        $this->assertTrue(csrf_verify());
    }

    public function test_flash_messages_are_read_once(): void
    {
        flash('success', 'Saved');
        flash('error', 'Oops');
        $_COOKIE[(string) config('security.session_name')] = 'x';
        $this->assertSame([['type' => 'success', 'message' => 'Saved'], ['type' => 'error', 'message' => 'Oops']], flash_take());
        $this->assertSame([], flash_take());
        unset($_COOKIE[(string) config('security.session_name')]);
    }

    public function test_rate_limit_counts_within_the_window(): void
    {
        $key = 'test:' . bin2hex(random_bytes(4));
        $this->assertTrue(rate_limit($key, 2, 3600));
        $this->assertTrue(rate_limit($key, 2, 3600));
        $this->assertFalse(rate_limit($key, 2, 3600));
    }

    public function test_client_ip_is_hashed(): void
    {
        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
        $h = client_ip_hash();
        $this->assertSame(32, strlen($h));
        $this->assertStringNotContainsString('203.0.113.7', $h);
    }

    public function test_csv_cells_cannot_start_a_formula(): void
    {
        foreach (['=SUM(A1)', '+1', '-2+3', '@cmd', "\tx", "\rx"] as $bad) {
            $this->assertSame("'" . $bad, csv_safe($bad));
        }
        $this->assertSame('Ada', csv_safe('Ada'));
        $this->assertSame('', csv_safe(''));
        $this->assertSame(-5, csv_safe(-5), 'numbers stay numbers');
        $fh = fopen('php://memory', 'w+');
        csv_put($fh, ['=HYPERLINK("http://x")', 'ok']);
        rewind($fh);
        $this->assertSame("\"'=HYPERLINK(\"\"http://x\"\")\",ok\n", stream_get_contents($fh));
    }

    public function test_rate_hit_counts_per_window_and_can_peek(): void
    {
        $key = 'test-rl:' . bin2hex(random_bytes(4));
        $this->assertSame(0, rate_hit($key, 60, 0), 'peeking does not count');
        $this->assertSame(1, rate_hit($key, 60));
        $this->assertTrue(rate_limit($key, 3, 60));
        $this->assertTrue(rate_limit($key, 3, 60));
        $this->assertFalse(rate_limit($key, 3, 60), 'the fourth use is over the limit');
        $this->assertSame('session', rate_limit_store(), 'tests and local machines count in the session');
    }

    public function test_bot_check_honeypot_and_timing(): void
    {
        $this->assertStringContainsString('name="website"', bot_fields('login'));
        $this->assertStringContainsString('aria-hidden="true"', bot_fields('login'));
        $this->assertStringNotContainsString('cf-turnstile', bot_fields('register'), 'no challenge without keys');
        $this->assertTrue(bot_check('login'), 'an empty honeypot passes when no minimum time is set');
        $_POST['website'] = 'http://spam.example';
        $this->assertFalse(bot_check('login'), 'a filled honeypot fails');
        $this->assertFalse(turnstile_enabled());
        $this->assertFalse(turnstile_verify(''), 'an empty token never passes');
    }

    /** Load config/security.php with some environment values set, then put them back. */
    private function securityConfigWith(array $vars): array
    {
        $saved = [];
        foreach ($vars as $k => $v) {
            $saved[$k] = [$_ENV[$k] ?? null, getenv($k)];
            $_ENV[$k] = $v;
            putenv("$k=$v");
        }
        $config = require IQS_ROOT . '/config/security.php';
        foreach ($saved as $k => [$env, $get]) {
            if ($env === null) {
                unset($_ENV[$k]);
            } else {
                $_ENV[$k] = $env;
            }
            putenv($get === false ? $k : "$k=$get");
        }
        return $config;
    }

    public function test_session_cookie_gets_the_host_prefix_on_https(): void
    {
        $this->assertStringStartsWith('__Host-', $this->securityConfigWith(['APP_URL' => 'https://iqskool.com'])['session_name']);
        $this->assertStringStartsNotWith('__Host-', $this->securityConfigWith(['APP_URL' => 'http://localhost:8080'])['session_name']);
    }

    public function test_bot_minimum_time_defaults_by_environment(): void
    {
        $this->assertSame(3, $this->securityConfigWith(['APP_ENV' => 'production', 'BOT_MIN_SECONDS' => ''])['bot']['min_seconds'], 'an empty setting still means 3 seconds in production');
        $this->assertSame(0, $this->securityConfigWith(['APP_ENV' => 'local', 'BOT_MIN_SECONDS' => ''])['bot']['min_seconds']);
        $this->assertSame(5, $this->securityConfigWith(['APP_ENV' => 'local', 'BOT_MIN_SECONDS' => '5'])['bot']['min_seconds']);
    }

    public function test_client_ip_uses_forwarded_for_only_behind_a_trusted_proxy(): void
    {
        $lb = ['10.0.0.0/8'];
        // Nothing trusted, or not from the proxy: the connecting address, whatever the header says.
        $this->assertSame('203.0.113.9', client_ip_from('203.0.113.9', '198.51.100.1', []));
        $this->assertSame('203.0.113.9', client_ip_from('203.0.113.9', '198.51.100.1', $lb));
        // From the load balancer: the right-most address that isn't a proxy (a spoofed left entry is ignored).
        $this->assertSame('198.51.100.7', client_ip_from('10.1.2.3', '6.6.6.6, 198.51.100.7', $lb));
        $this->assertSame('198.51.100.7', client_ip_from('10.1.2.3', '198.51.100.7, 10.9.9.9', $lb));
        // A broken header falls back to the proxy's own address.
        $this->assertSame('10.1.2.3', client_ip_from('10.1.2.3', 'not-an-ip', $lb));
        $this->assertSame('10.1.2.3', client_ip_from('10.1.2.3', '', $lb));
    }

    public function test_ip_ranges_match_ipv4_and_ipv6(): void
    {
        $this->assertTrue(ip_in_ranges('172.31.5.6', ['172.16.0.0/12']));
        $this->assertFalse(ip_in_ranges('172.32.0.1', ['172.16.0.0/12']));
        $this->assertTrue(ip_in_ranges('192.0.2.10', ['192.0.2.10']));
        $this->assertTrue(ip_in_ranges('2001:db8::1', ['2001:db8::/32']));
        $this->assertFalse(ip_in_ranges('2001:db9::1', ['2001:db8::/32']));
        $this->assertFalse(ip_in_ranges('192.0.2.10', ['2001:db8::/32']));
        $this->assertFalse(ip_in_ranges('nonsense', ['0.0.0.0/0']));
        $this->assertTrue(ip_in_ranges('8.8.8.8', ['0.0.0.0/0']));
    }

    public function test_redis_urls_become_session_paths_with_tls_and_password(): void
    {
        $this->assertSame('tcp://redis:6379', redis_session_path('tcp://redis:6379'));
        $this->assertSame('tls://cache.example.net:6380?auth=s%2Fecret', redis_session_path('rediss://:s%2Fecret@cache.example.net:6380'));
        $this->assertSame('tls://cache.example.net:6380?auth[]=app&auth[]=pw', redis_session_path('tls://app:pw@cache.example.net:6380'));
    }

    public function test_database_tls_is_off_unless_a_ca_file_is_set(): void
    {
        $this->assertSame([], db_tls_options());
    }
    public function test_same_origin_and_back_path_only_trust_this_host(): void
    {
        // PL-078: a stale token from one of our own pages goes back to that page; anything else still gets a 419
        $keep = $_SERVER;
        try {
            $_SERVER['HTTP_HOST'] = 'localhost:8080';
            unset($_SERVER['HTTP_ORIGIN']);
            $_SERVER['HTTP_REFERER'] = 'http://localhost:8080/pricing?age=8';
            $this->assertTrue(request_same_origin());
            $this->assertSame('/pricing?age=8', request_back_path());
            $_SERVER['HTTP_REFERER'] = 'http://localhost:8080/handlers/cart';
            $this->assertSame('/', request_back_path(), 'never back to a handler');
            $_SERVER['HTTP_ORIGIN'] = 'https://evil.example';
            $this->assertFalse(request_same_origin(), 'Origin wins over Referer');
            $this->assertSame('/', request_back_path());
            unset($_SERVER['HTTP_ORIGIN'], $_SERVER['HTTP_REFERER']);
            $this->assertFalse(request_same_origin(), 'no Origin or Referer: not trusted');
            $_SERVER['HTTP_REFERER'] = 'http://localhost:9999/x';
            $this->assertFalse(request_same_origin(), 'another port is another site');
        } finally {
            $_SERVER = $keep;
        }
    }
}
