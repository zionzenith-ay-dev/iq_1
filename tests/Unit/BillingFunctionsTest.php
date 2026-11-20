<?php
/**
 * IQSkool — Unit tests for includes/billing_functions.php: term prices, date arithmetic, plan tiers, reminder schedule,
 * the downloadable receipt, and (with a database) quotes, plan access and reconciliation.
 * Step 0.9 · docs/billing.md
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BillingFunctionsTest extends TestCase
{
    public function test_term_prices_apply_the_discounts(): void
    {
        $this->assertSame([3, 6, 12], billing_terms());
        $this->assertSame(13500_00, billing_term_amount(13500_00, 3), '3 months is the base price');
        $this->assertSame(24300_00, billing_term_amount(13500_00, 6), '6 months: 2× base −10%');
        $this->assertSame(43200_00, billing_term_amount(13500_00, 12), '12 months: 4× base −20%');
    }

    public function test_vat_is_the_included_part_of_the_total(): void
    {
        $this->assertSame(750, (int) config('payments.vat_bps'));
        $this->assertSame(94186, billing_vat_included(1350000), '₦13,500 includes ₦941.86 VAT');
        $this->assertSame(0, billing_vat_included(0));
        foreach ([100, 999, 1350000, 4050000] as $total) {
            $vat = billing_vat_included($total);
            $this->assertEqualsWithDelta($total * 0.075 / 1.075, $vat, 0.5, "rounded to the nearest kobo for $total");
        }
    }

    public function test_months_are_added_in_utc(): void
    {
        $this->assertSame('2027-02-20 10:00:00', billing_add_months('2026-11-20 10:00:00', 3));
        $this->assertSame('2027-11-20 10:00:00', billing_add_months('2026-11-20 10:00:00', 12));
    }

    public function test_tiers_rank_upwards_and_reminders_go_14_then_3_days_out(): void
    {
        $this->assertSame(['free', 'pro', 'elite', 'genius'], array_keys(BILLING_TIER_RANK));
        $this->assertSame([0, 1, 2, 3], array_values(BILLING_TIER_RANK));
        $this->assertSame([14, 3], BILLING_REMINDER_DAYS);
        $this->assertContains('plan.pro', billing_plan_codes());
        $this->assertNotContains('plan.free', billing_plan_codes(), 'Free is never sold');
    }

    public function test_receipt_document_is_escaped_and_self_contained(): void
    {
        $doc = billing_receipt_document(['number' => 'IQS-1', 'status' => 'paid', 'paid_at' => '2026-11-20 10:00:00', 'issued_at' => '2026-11-20 09:00:00',
            'total_minor' => 1350000, 'lines' => [['description' => 'Pro <b>plan</b>', 'amount_minor' => 1350000], ['description' => 'Covers Ada', 'amount_minor' => 0]]], 'Bisi & Co');
        $this->assertStringContainsString('Receipt IQS-1', $doc);
        $this->assertStringContainsString('Pro &lt;b&gt;plan&lt;/b&gt;', $doc);
        $this->assertStringContainsString('Bisi &amp; Co', $doc);
        $this->assertStringContainsString('₦13,500', $doc);
        $this->assertStringNotContainsString('<script', $doc);
        $this->assertStringNotContainsString('src=', $doc);
    }

    public function test_quotes_plan_access_and_reconciliation(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $adult = ['id' => '00000000-0000-7000-8000-000000000001', 'is_child' => false];
        $this->assertFalse(billing_quote($adult, ['type' => 'plan', 'code' => 'plan.pro', 'months' => 4])['ok'], 'only 3, 6 or 12 months');
        $this->assertFalse(billing_quote($adult, ['type' => 'plan', 'code' => 'plan.free', 'months' => 3])['ok'], 'Free is not for sale');
        $this->assertFalse(billing_quote($adult, ['type' => 'plan', 'code' => 'plan.pro', 'months' => 3, 'learners' => ['not-my-child']])['ok'], 'only your own children');
        $this->assertFalse(billing_quote($adult, ['type' => 'nonsense'])['ok']);
        $this->assertSame('free', learner_plan(null)['tier']);
        $this->assertFalse(learner_has_tier(null, 'pro'));
        $this->assertTrue(learner_has_tier(null, 'free'));
        $this->assertSame([], billing_plan_periods($adult['id']));
        $this->assertNull(billing_change_url($adult, 'missing', 'plan.elite', 6), 'only your own plan periods');
        $this->assertFalse(billing_reminders_set($adult, 'missing', false));
        $r = billing_reconcile(1);
        $this->assertSame(['checked', 'confirmed', 'failed', 'problems'], array_keys($r));
        $this->assertSame([], array_values(array_filter($r['problems'], fn ($p) => str_contains($p, 'out of balance'))), 'every ledger transaction balances');
    }
}
