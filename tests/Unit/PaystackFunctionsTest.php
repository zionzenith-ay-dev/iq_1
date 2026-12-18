<?php
/**
 * IQSkool — Unit tests for includes/payments/paystack_functions.php: the mode switch and webhook signature checks
 * (HMAC-SHA512 of the raw body with the secret key; unsigned or tampered bodies are rejected).
 * Step 0.9 · docs/billing.md §6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class PaystackFunctionsTest extends TestCase
{
    public function test_mode_is_one_of_three(): void
    {
        $this->assertContains(paystack_mode(), ['live', 'mock', 'off']);
        if ((string) config('payments.paystack.secret') === '') {
            $this->assertNotSame('live', paystack_mode(), 'no key means no live payments');
        }
    }

    public function test_webhook_signatures(): void
    {
        $body = '{"event":"charge.success","data":{"reference":"abc"}}';
        $secret = (string) config('payments.paystack.secret');
        $this->assertFalse(paystack_signature_valid($body, ''), 'missing signature');
        $this->assertFalse(paystack_signature_valid($body, str_repeat('0', 128)), 'wrong signature');
        if ($secret === '') {
            $this->assertFalse(paystack_signature_valid($body, hash_hmac('sha512', $body, '')), 'without a secret nothing is trusted');
            return;
        }
        $sig = hash_hmac('sha512', $body, $secret);
        $this->assertTrue(paystack_signature_valid($body, $sig));
        $this->assertFalse(paystack_signature_valid($body . ' ', $sig), 'tampered body');
    }
}
