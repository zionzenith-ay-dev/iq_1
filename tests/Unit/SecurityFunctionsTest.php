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
}
