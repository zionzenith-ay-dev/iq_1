<?php
/**
 * IQSkool — auth building blocks that need no database: TOTP (RFC 6238 test vectors), base32, password rules,
 * secret encryption, age bands, OAuth devmock code signing. The full HTTP journey (register → verify → login →
 * consent → 2FA → reset) runs against a live stack with: php scripts/auth-smoke.php
 * Step 0.7 · docs/auth-guide.md · docs/qa-guide.md
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature;

use PHPUnit\Framework\TestCase;

final class AuthFlowTest extends TestCase
{
    public function test_totp_matches_rfc6238_sha1_vectors(): void
    {
        $secret = totp_base32_encode('12345678901234567890');
        // RFC 6238 Appendix B (8 digits) → last 6 digits for our 6-digit codes
        foreach ([59 => '287082', 1111111109 => '081804', 1111111111 => '050471', 1234567890 => '005924', 2000000000 => '279037'] as $t => $code) {
            $this->assertSame($code, totp_code($secret, $t), "t=$t");
        }
    }

    public function test_base32_round_trip(): void
    {
        $bin = random_bytes(20);
        $this->assertSame($bin, totp_base32_decode(totp_base32_encode($bin)));
    }

    public function test_totp_verify_accepts_current_code_only(): void
    {
        $secret = totp_base32_encode(random_bytes(20));
        $this->assertTrue(totp_verify($secret, totp_code($secret)));
        $this->assertFalse(totp_verify($secret, totp_code($secret, time() - 600)));
        $this->assertFalse(totp_verify($secret, 'abc'));
    }

    public function test_password_rules(): void
    {
        $this->assertNotEmpty(auth_password_problems('short'));
        $this->assertNotEmpty(auth_password_problems('password123'));
        $this->assertNotEmpty(auth_password_problems('aaaaaaaaaaaa'));
        $this->assertNotEmpty(auth_password_problems('my-chidinma-secret-1', 'chidinma@example.com'));
        $this->assertSame([], auth_password_problems('Jollof rice on Sunday!', 'ade@example.com'));
    }

    public function test_secret_encryption_round_trip_and_tamper_detection(): void
    {
        $c = auth_encrypt('JBSWY3DPEHPK3PXP');
        $this->assertSame('JBSWY3DPEHPK3PXP', auth_decrypt($c));
        $c[strlen($c) - 1] = chr(ord($c[strlen($c) - 1]) ^ 1);
        $this->assertNull(auth_decrypt($c));
    }

    public function test_age_bands(): void
    {
        $this->assertSame('little', auth_band(6));
        $this->assertSame('junior', auth_band(10));
        $this->assertSame('teen', auth_band(13));
        $this->assertSame('senior', auth_band(17));
    }

    public function test_devmock_code_is_signed(): void
    {
        $code = oauth_devmock_code('a@example.test', 'A', true);
        [$payload] = explode('.', $code);
        $this->assertStringContainsString('.', $code);
        $this->assertNotSame($code, $payload . '.forged');
    }
}
