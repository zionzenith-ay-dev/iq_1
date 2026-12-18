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

    public function test_development_areas_cover_skills_talent_careers_and_course_choice(): void
    {
        foreach (['academic', 'skills', 'talent', 'career', 'course_field', 'study_habits', 'character', 'wellbeing'] as $a) {
            $this->assertContains($a, MENTORING_AREAS);
        }
        foreach (MENTORING_AREAS as $a) {
            $area = t_list('mentoring.areas.' . $a);
            $this->assertNotEmpty($area['title'] ?? '', $a);
            $this->assertGreaterThanOrEqual(3, count($area['topics'] ?? []), "$a has topics");
        }
        foreach (MENTORING_STRENGTHS as $k) {
            $this->assertNotSame('mentoring.strengths.' . $k . '.title', t('mentoring.strengths.' . $k . '.title'));
        }
        $this->assertSame(DEV_ITEM_KINDS, array_keys(t_list('mentoring.kinds')));
        $this->assertSame(DEV_ITEM_STATUSES, array_keys(t_list('mentoring.item_statuses')));
    }

    public function test_offer_areas_and_plans_decode_safely(): void
    {
        $this->assertSame(['skills', 'career'], mentoring_offer_areas(['areas' => '["career","bogus","skills"]']));
        $this->assertSame([], mentoring_offer_areas(['areas' => 'not json']));
        $plan = dev_plan_decode(['strengths' => '{"analytical":5,"digital":"4","made_up":5,"creative":2}', 'focus_areas' => '["talent","nope"]']);
        $this->assertSame(['analytical' => 5, 'digital' => 4, 'creative' => 2], $plan['strengths']);
        $this->assertSame(['talent'], $plan['focus_areas']);
        $this->assertSame(['analytical', 'digital'], dev_top_strengths($plan));
        $this->assertNull(dev_plan_decode(null));
    }

    public function test_plan_progress_counts_done_steps(): void
    {
        $items = ['goal' => [['status' => 'done'], ['status' => 'doing']], 'training' => [['status' => 'missed']], 'opportunity' => [], 'milestone' => [['status' => 'done']]];
        $this->assertSame(['done' => 2, 'total' => 4], dev_plan_progress($items));
    }

    public function test_card_summary_is_short(): void
    {
        // PL-074: the EdNet card shows the summary, else the first sentence of the description, at most 140 characters.
        $this->assertSame('One line.', mentoring_offer_summary(['summary' => ' One line. ', 'description' => 'Long text. More.']));
        $this->assertSame('First sentence here.', mentoring_offer_summary(['summary' => null, 'description' => 'First sentence here. Second sentence.']));
        $long = mentoring_offer_summary(['summary' => '', 'description' => str_repeat('word ', 80)]);
        $this->assertLessThanOrEqual(140, mb_strwidth($long));
        $this->assertSame(['special_needs', 'gifted', 'exam_intensive', 'career', 'study_skills'], MENTORING_OFFER_AUDIENCES, 'the values en_mentor_offers.audience accepts');
    }
}
