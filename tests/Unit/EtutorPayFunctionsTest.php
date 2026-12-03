<?php
/**
 * IQSkool — Unit tests for includes/etutor_pay_functions.php: the default price list and shares (the agreed table), how a
 * month splits between teacher, registering educator and IQSkool, the fifth-month bonus, and the band map. No database.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class EtutorPayFunctionsTest extends TestCase
{
    /** Rows of an INSERT ... VALUES (...) in the reference seed, by first column. */
    private function seedRows(string $table): array
    {
        $sql = (string) file_get_contents(dirname(__DIR__, 2) . '/database/seeds/reference/etutor_pricing.sql');
        preg_match_all('/INSERT INTO ' . $table . ' \([^)]*\) VALUES \((.*)\)\s*\n\s*ON DUPLICATE/', $sql, $m);
        $out = [];
        foreach ($m[1] as $values) {
            $cells = str_getcsv($values, ',', "'", '\\');
            $cells = array_map('trim', $cells);
            $out[$cells[0]] = $cells;
        }
        return $out;
    }

    public function test_default_prices_match_the_price_list(): void
    {
        $p = $this->seedRows('en_etutor_prices');
        $naira = fn (string $code) => (int) $p[$code][3] / 100;
        $this->assertSame([10000, 12000, 12000, 15000, 15000, 20000], array_map($naira, ['jr-elem', 'mid-elem', 'sr-elem', 'jr-high', 'sr-high', 'a-level']));
        $this->assertSame(40000, $naira('private-elem'));
        $this->assertSame(60000, $naira('private-high'));
        $this->assertSame(20000, $naira('special'));
    }

    public function test_default_shares_match_the_tier_table(): void
    {
        $r = $this->seedRows('en_etutor_rates');
        // tier => [max students, own %, assigned %, registered-only plan %, registered-only add-on %, months]
        $expect = ['tier1' => [20, 50, 40, 11, 14, 2], 'tier2' => [16, 45, 35, 9, 12, 2], 'tier3' => [14, 40, 30, 7, 10, 2]];
        foreach ($expect as $tier => [$max, $own, $asg, $plan, $addon, $months]) {
            $this->assertSame([$max, $own, $asg, $plan, $addon, $months],
                [(int) $r[$tier][1], (int) $r[$tier][2] / 100, (int) $r[$tier][3] / 100, (int) $r[$tier][4] / 100, (int) $r[$tier][5] / 100, (int) $r[$tier][6]], $tier);
        }
    }

    public function test_a_month_splits_exactly(): void
    {
        // Tier 1 assigned student in a junior elementary class, registered by a Tier 3 educator, first month.
        $this->assertSame([400000, 100000, 500000], etutor_month_split(1000000, 4000, 1000, true));
        // Third month: the register share has ended and IQSkool keeps it.
        $this->assertSame([400000, 0, 600000], etutor_month_split(1000000, 4000, 1000, false));
        // Odd amounts never lose or create a kobo.
        foreach ([1, 999, 333333, 1234567] as $gross) {
            $this->assertSame($gross, array_sum(etutor_month_split($gross, 4500, 1200, true)));
        }
    }

    public function test_the_bonus_is_every_fifth_month_for_well_rated_educators(): void
    {
        $this->assertSame(['every_months' => 5, 'bonus_bps' => 5000, 'min_rating_pct' => 70, 'min_ratings' => 3], config('payments.etutor_bonus'));
        $this->assertSame(200000, etutor_bonus_amount(5, 400000, 70.0, 3));
        $this->assertSame(200000, etutor_bonus_amount(10, 400000, 92.5, 12));
        $this->assertSame(0, etutor_bonus_amount(6, 400000, 100.0, 12), 'not a fifth month');
        $this->assertSame(0, etutor_bonus_amount(5, 400000, 69.9, 12), 'rated under 70%');
        $this->assertSame(0, etutor_bonus_amount(5, 400000, 100.0, 2), 'too few ratings');
        $this->assertSame(0, etutor_bonus_amount(5, 400000, null, 0), 'no ratings');
    }

    public function test_bands_map_to_levels_and_private_prices(): void
    {
        $this->assertSame(['jr-elem', 'mid-elem', 'sr-elem', 'jr-high', 'sr-high', 'a-level'], array_keys(ETUTOR_BANDS));
        $this->assertSame('elementary', ETUTOR_BANDS['mid-elem']);
        $this->assertSame('middle-school', ETUTOR_BANDS['jr-high']);
        $this->assertSame('jr-high', etutor_price_code('jr-high', 'cohort'));
        $this->assertSame('private-elem', etutor_price_code('sr-elem', 'private'));
        $this->assertSame('private-high', etutor_price_code('a-level', 'special'));
        $this->assertSame(['platinum' => 'tier1', 'gold' => 'tier2', 'silver' => 'tier3'], ETUTOR_TIER_OF);
    }
}
