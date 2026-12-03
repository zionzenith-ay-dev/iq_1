<?php
/** IQSkool — Unit tests for includes/escrow_functions.php: escrow arithmetic (cumulative rounding, fees), terms and payout settings. No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class EscrowFunctionsTest extends TestCase
{
    public function test_a_quarter_is_thirteen_weeks(): void
    {
        $this->assertSame(13, escrow_weeks(3));
        $this->assertSame(26, escrow_weeks(6));
        $this->assertSame(4, escrow_weeks(1));
    }

    public function test_releases_fees_and_refunds_always_add_up_to_what_was_paid(): void
    {
        foreach ([[7500000, 26, 1500], [2400000, 6, 1500], [6000000, 240, 2000], [1000001, 7, 2500], [99, 26, 1500]] as [$total, $units, $fee]) {
            $gross = 0;
            $tutor = 0;
            $fees = 0;
            $done = 0;
            foreach ([1, 3, 2, 1, 5, 4, 3, 100, 1000] as $step) {   // uneven chunks, the last ones capped
                $n = min($step, $units - $done);
                if ($n <= 0) {
                    break;
                }
                [$g, $t, $f] = escrow_split($total, $units, $fee, $done, $n);
                $this->assertSame($g, $t + $f);
                $this->assertGreaterThanOrEqual(0, $f);
                $gross += $g;
                $tutor += $t;
                $fees += $f;
                $done += $n;
            }
            $this->assertSame($units, $done);
            $this->assertSame($total, $gross, "total $total over $units units");
            $this->assertSame(intdiv($total * $fee, 10000), $fees, 'the fee overall is exactly the fee rate of the total');
            $this->assertSame($total - intdiv($total * $fee, 10000), $tutor);
        }
    }

    public function test_one_session_is_worth_its_share(): void
    {
        [$g, $t, $f] = escrow_split(7500000, 26, 1500, 0, 1);
        $this->assertSame(288461, $g);   // ₦75,000 ÷ 26 sessions, rounded down
        $this->assertSame(43269, $f);
        $this->assertSame($g - $f, $t);
        $this->assertSame(0, escrow_value(7500000, 26, 0));
        $this->assertSame(7500000, escrow_value(7500000, 26, 99), 'never more than was paid');
    }

    public function test_money_still_held_is_what_was_not_released_or_refunded(): void
    {
        $hold = ['total_minor' => 1000000, 'released_minor' => 255000, 'fee_minor' => 45000, 'refunded_minor' => 100000,
                 'units_total' => 10, 'units_released' => 3, 'units_refunded' => 1];
        $this->assertSame(600000, escrow_held_minor($hold));
        $this->assertSame(6, escrow_units_left($hold));
    }

    public function test_settings_are_safe_defaults(): void
    {
        $this->assertSame(['booking', 'etutoring', 'mentoring'], ESCROW_SOURCES);
        $this->assertGreaterThanOrEqual(24, (int) config('payments.escrow.dispute_hours'));
        $this->assertContains(payout_provider(), ['paystack', 'kuda', 'manual']);
        $this->assertGreaterThan(0, (int) config('payments.payout_min_minor'));
    }
}
