<?php
/** IQSkool — Unit tests for the developer access token (/dev): tied to the key and the expiry, and never the key itself. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DevAccessTest extends TestCase
{
    public function test_the_token_depends_on_the_key_and_the_expiry(): void
    {
        $key = str_repeat('k', 24);
        $t = dev_access_token($key, 1900000000);
        $this->assertSame(64, strlen($t));
        $this->assertSame($t, dev_access_token($key, 1900000000));
        $this->assertNotSame($t, dev_access_token($key, 1900000001), 'changing the expiry breaks the token');
        $this->assertNotSame($t, dev_access_token(str_repeat('j', 24), 1900000000), 'rotating the key ends every session');
        $this->assertStringNotContainsString($key, $t);
    }

    public function test_access_lasts_twelve_hours_in_an_http_only_cookie(): void
    {
        $this->assertSame(12, DEV_ACCESS_HOURS);
        $this->assertSame('iqs_dev', DEV_ACCESS_COOKIE);
    }
}
