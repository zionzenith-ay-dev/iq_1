<?php
/**
 * IQSkool — Unit tests for includes/payments/flutterwave_functions.php: kobo ↔ naira conversion, status mapping,
 * webhook hash check, off without a key, and the provider dispatcher falling back to Paystack. Step 2.5
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class FlutterwaveFunctionsTest extends TestCase
{
    public function test_amounts_are_sent_in_naira(): void
    {
        $this->assertSame(13500.0, flutterwave_amount(1350000));
        $this->assertSame(0.99, flutterwave_amount(99));
    }

    public function test_status_mapping(): void
    {
        $this->assertSame('success', flutterwave_status('successful'));
        $this->assertSame('failed', flutterwave_status('failed'));
        $this->assertSame('failed', flutterwave_status('cancelled'));
        $this->assertSame('pending', flutterwave_status('pending'));
        $this->assertSame('pending', flutterwave_status(''));
    }

    public function test_webhook_hash(): void
    {
        $this->assertTrue(flutterwave_signature_valid('s3cret-hash', 's3cret-hash'));
        $this->assertFalse(flutterwave_signature_valid('wrong', 's3cret-hash'));
        $this->assertFalse(flutterwave_signature_valid('', ''), 'no hash configured: refuse');
    }

    public function test_off_without_key_and_dispatcher_falls_back(): void
    {
        if ((string) config('payments.flutterwave.secret') !== '') {
            $this->markTestSkipped('A Flutterwave key is configured here');
        }
        $this->assertSame('off', flutterwave_mode());
        $this->assertSame('off', payment_mode('flutterwave'));
        $this->assertContains(payment_provider(), PAYMENT_PROVIDERS);
        $this->assertNotSame('flutterwave', payment_provider());
    }
}
