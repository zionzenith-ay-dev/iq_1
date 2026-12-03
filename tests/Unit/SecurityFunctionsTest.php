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
}
