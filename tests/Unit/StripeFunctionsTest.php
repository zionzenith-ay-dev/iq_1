<?php
/**
 * IQSkool — Unit tests for includes/payments/stripe_functions.php: the Checkout Session form (amount in minor units,
 * our reference on the PaymentIntent), status mapping, Stripe-Signature checks (valid, wrong, stale, several v1),
 * and refusing references that could break the search query. Step 3.5
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class StripeFunctionsTest extends TestCase
{
    public function test_session_form(): void
    {
        $f = stripe_session_form(['checkout_ref' => 'iqs_abc', 'currency' => 'NGN', 'total_minor' => 1350000, 'number' => 'IQS-202611-AAAAAA'], 'a@example.com', 'https://iqskool.com/checkout/return');
        $this->assertSame('payment', $f['mode']);
        $this->assertSame(1350000, $f['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame('ngn', $f['line_items'][0]['price_data']['currency']);
        $this->assertSame('iqs_abc', $f['payment_intent_data']['metadata']['reference']);
        $this->assertStringContainsString('reference=iqs_abc', $f['success_url']);
    }

    public function test_status_mapping(): void
    {
        $this->assertSame('success', stripe_status('succeeded'));
        $this->assertSame('failed', stripe_status('canceled'));
        $this->assertSame('pending', stripe_status('requires_payment_method'));
    }

    public function test_signature(): void
    {
        $secret = 'whsec_test';
        $body = '{"id":"evt_1"}';
        $t = 1_800_000_000;
        $good = hash_hmac('sha256', "$t.$body", $secret);
        $this->assertTrue(stripe_signature_valid($body, "t=$t,v1=$good", $t + 10, $secret));
        $this->assertTrue(stripe_signature_valid($body, "t=$t,v1=bad,v1=$good", $t, $secret), 'any matching v1 is enough');
        $this->assertFalse(stripe_signature_valid($body . ' ', "t=$t,v1=$good", $t, $secret), 'body changed');
        $this->assertFalse(stripe_signature_valid($body, "t=$t,v1=$good", $t + 301, $secret), 'too old');
        $this->assertFalse(stripe_signature_valid($body, "v1=$good", $t, $secret), 'no timestamp');
        $this->assertFalse(stripe_signature_valid($body, "t=$t,v1=$good", $t, ''), 'no secret configured');
    }

    public function test_odd_references_never_reach_the_api(): void
    {
        $this->assertSame('failed', stripe_verify("x' OR metadata['a']:'b")['status']);
    }
}
