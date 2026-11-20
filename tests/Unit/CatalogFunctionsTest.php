<?php
/**
 * IQSkool — Unit tests for includes/catalog_functions.php: picking a price from a plan, and (with a database) the
 * seeded price book — every learner plan sells for 3, 6 and 12 months with the term discounts.
 * Step 0.9 · docs/billing.md §1
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CatalogFunctionsTest extends TestCase
{
    public function test_catalog_price_picks_the_interval_or_falls_back(): void
    {
        $plan = ['prices' => [['interval' => 'month', 'interval_count' => 1, 'amount_minor' => 4500_00],
                              ['interval' => 'month', 'interval_count' => 3, 'amount_minor' => 13500_00]]];
        $this->assertSame(13500_00, catalog_price($plan, 'month', 3)['amount_minor']);
        $this->assertSame(4500_00, catalog_price($plan)['amount_minor']);
        $this->assertSame(4500_00, catalog_price($plan, 'year', 1)['amount_minor'], 'falls back to the first price');
        $this->assertNull(catalog_price(['prices' => []]));
    }

    public function test_seeded_plans_sell_for_every_term(): void
    {
        if (!db_available() || catalog_plans() === []) {
            $this->markTestSkipped('database with reference seeds not available');
        }
        $plans = array_column(catalog_plans(), null, 'code');
        foreach (['plan.pro', 'plan.elite', 'plan.genius'] as $code) {
            $this->assertArrayHasKey($code, $plans);
            $base = billing_price($code, 3);
            $this->assertNotNull($base, "$code sells for 3 months");
            foreach ([6, 12] as $m) {
                $p = billing_price($code, $m);
                $this->assertNotNull($p, "$code sells for $m months");
                $this->assertSame(billing_term_amount((int) $base['amount_minor'], $m), (int) $p['amount_minor'], "$code $m-month price uses the term discount");
            }
        }
        $this->assertNull(billing_price('plan.pro', 4));
        $this->assertSame(catalog_plans(), catalog_plans_safe());
    }
}
