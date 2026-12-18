<?php
/** IQSkool — Unit tests for includes/auth_functions.php: passwords, ages and bands, TOTP, phone numbers. No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AuthFunctionsTest extends TestCase
{
    public function test_phone_numbers_normalise_to_e164(): void
    {
        $this->assertSame('+2348031234567', phone_normalise('0803 123 4567'));
        $this->assertSame('+2348031234567', phone_normalise('+234 803 123 4567'));
        $this->assertSame('+2348031234567', phone_normalise('2348031234567'));
        $this->assertSame('+447700900123', phone_normalise('+44 7700 900123'));
        $this->assertNull(phone_normalise('12345'));
        $this->assertNull(phone_normalise('+234 803 123'));
        $this->assertNull(phone_normalise('call me'));
    }

    public function test_phone_hash_and_mask(): void
    {
        $this->assertSame(32, strlen(phone_hash('+2348031234567')));
        $this->assertNotSame(phone_hash('+2348031234567'), phone_hash('+2348031234568'));
        $this->assertStringEndsWith(' 4567', phone_mask('+2348031234567'));
        $this->assertStringNotContainsString('803123', phone_mask('+2348031234567'));
    }

    public function test_password_rules(): void
    {
        $this->assertNotSame([], auth_password_problems('short'));
        $this->assertSame([], auth_password_problems('Plantain and eggs at 7am'));
        $this->assertTrue(password_verify('Plantain and eggs at 7am', auth_hash_password('Plantain and eggs at 7am')));
    }

    public function test_age_bands(): void
    {
        $this->assertSame('little', auth_band(6));
        $this->assertSame('junior', auth_band(9));
        $this->assertSame('teen', auth_band(13));
        $this->assertSame('senior', auth_band(17));
    }

    public function test_totp_codes_round_trip(): void
    {
        $secret = totp_base32_encode(random_bytes(20));
        $this->assertSame(32, strlen($secret));
        $code = totp_code($secret);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertNotNull(totp_match($secret, $code));
        $this->assertNull(totp_match($secret, $code === '000000' ? '111111' : '000000'));
    }

    public function test_encryption_round_trip(): void
    {
        $c = auth_encrypt('+2348031234567');
        $this->assertNotSame('+2348031234567', $c);
        $this->assertSame('+2348031234567', auth_decrypt($c));
        $this->assertNull(auth_decrypt('not-cipher-text'));
    }

    public function test_phone_codes_only_go_to_allowed_countries(): void
    {
        $this->assertTrue(otp_country_allowed('+2348031234567'));
        $this->assertFalse(otp_country_allowed('+447700900123'), 'not on the list (SMS pumping)');
        $this->assertFalse(otp_country_allowed('+881612345678'), 'premium satellite ranges are refused');
    }
}
