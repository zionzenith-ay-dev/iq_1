<?php
/** IQSkool — Unit tests for includes/mentoring_functions.php: who may mentor, the premium rate band, plans and copy. No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MentoringFunctionsTest extends TestCase
{
    public function test_only_top_tiers_can_mentor_and_pay_the_lower_fees(): void
    {
        $this->assertSame(['platinum', 'gold'], config('payments.mentoring_tiers'));
        $fees = config('payments.mentoring_fee_bps');
        $this->assertSame(['platinum', 'gold'], array_keys($fees));
        $this->assertLessThan($fees['gold'], $fees['platinum'] + 1);
    }

    public function test_the_hourly_rate_band_is_premium(): void
    {
        $min = (int) config('payments.mentoring_rate_min_minor');
        $max = (int) config('payments.mentoring_rate_max_minor');
        $this->assertGreaterThan($min, $max);
        // The cheapest mentoring hour costs more than an hour of entry-level live tutoring (monthly rate ÷ ~9 sessions).
        $this->assertGreaterThan(intdiv((int) config('payments.tutoring_rate_min_minor'), 9), $min);
    }

    public function test_plans_and_sessions_use_set_choices(): void
    {
        $this->assertSame([1, 3], config('payments.mentoring_months'));
        foreach ((array) config('payments.mentoring_hours') as $h) {
            $this->assertGreaterThanOrEqual(1, $h);
            $this->assertLessThanOrEqual(20, $h);   // en_mentor_subscriptions.hours_per_month CHECK
        }
        $this->assertSame([30, 45, 60, 90, 120], MENTORING_MINUTES);
        $this->assertSame(240, mentoring_minutes_bought(['hours_per_month' => 4, 'months' => 1]));
        $this->assertSame(720, mentoring_minutes_bought(['hours_per_month' => 4, 'months' => 3]));
    }

    public function test_every_audience_has_copy(): void
    {
        foreach (MENTORING_AUDIENCES as $a) {
            $this->assertNotSame('mentoring.audiences.' . $a, t('mentoring.audiences.' . $a));
        }
        $this->assertSame(MENTORING_AUDIENCES, array_keys(t_list('mentoring.audiences')));
    }
}
