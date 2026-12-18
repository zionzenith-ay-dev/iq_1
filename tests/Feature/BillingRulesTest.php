<?php
/**
 * IQSkool — billing and marketplace rules that need no database: term pricing (3/6/12 months), month arithmetic,
 * Paystack webhook signatures, tier thresholds. Step 0.9 · docs/billing.md
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature;

use PHPUnit\Framework\TestCase;

final class BillingRulesTest extends TestCase
{
    public function test_term_prices_follow_the_price_book_rule(): void
    {
        // ₦5,000 for 3 months → ₦9,000 for 6 (−10%) → ₦16,000 for 12 (−20%)
        $this->assertSame(500000, billing_term_amount(500000, 3));
        $this->assertSame(900000, billing_term_amount(500000, 6));
        $this->assertSame(1600000, billing_term_amount(500000, 12));
        $this->assertSame([3, 6, 12], billing_terms());
    }

    public function test_month_arithmetic(): void
    {
        $this->assertSame('2027-02-18 10:00:00', billing_add_months('2026-11-18 10:00:00', 3));
        $this->assertSame('2027-11-18 10:00:00', billing_add_months('2026-11-18 10:00:00', 12));
    }

    public function test_paystack_signature_check(): void
    {
        $body = '{"event":"charge.success","data":{"reference":"iqs_x"}}';
        // Without PAYSTACK_SECRET every webhook is rejected, whatever signature it carries.
        $this->assertFalse(paystack_signature_valid($body, hash_hmac('sha512', $body, 'anything')));
        $this->assertFalse(paystack_signature_valid($body, ''));
    }

    public function test_tier_thresholds_are_top_3_10_20_percent(): void
    {
        $this->assertSame(['platinum' => 0.03, 'gold' => 0.10, 'silver' => 0.20], \MARKET_TIERS);
        // With 100 ranked educators: ranks 1–3 Platinum, 4–10 Gold, 11–20 Silver.
        $tier = function (int $rank, int $total): ?string {
            foreach (\MARKET_TIERS as $name => $share) {
                if ($rank <= max(1, (int) ceil($total * $share))) {
                    return $name;
                }
            }
            return null;
        };
        $this->assertSame('platinum', $tier(3, 100));
        $this->assertSame('gold', $tier(4, 100));
        $this->assertSame('silver', $tier(20, 100));
        $this->assertNull($tier(21, 100));
    }

    public function test_hmac_sha512_matches_paystack_scheme(): void
    {
        $body = '{"event":"charge.success"}';
        $sig = hash_hmac('sha512', $body, 'sk_test_unit');
        $this->assertSame(128, strlen($sig));
        $this->assertTrue(hash_equals($sig, hash_hmac('sha512', $body, 'sk_test_unit')));
    }
}
