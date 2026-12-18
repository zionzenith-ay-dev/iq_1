<?php
/** IQSkool — Unit tests for includes/etutor_functions.php: link codes and checks, local months and payout arithmetic. No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class EtutorFunctionsTest extends TestCase
{
    public function test_codes_are_normalised_from_what_people_type_or_paste(): void
    {
        $this->assertSame('ABCDEFGHJK', etutor_code_normalise(' abcde-fghjk '));
        $this->assertSame('ABCDEFGHJK', etutor_code_normalise('ABCDEFGHJKLMN'), 'cut to the code length');
        $this->assertSame('', etutor_code_normalise('!!!'));
    }

    public function test_the_code_alphabet_avoids_look_alike_characters(): void
    {
        foreach (['0', 'O', '1', 'I'] as $c) {
            $this->assertStringNotContainsString($c, ETUTOR_CODE_ALPHABET);
        }
        $this->assertSame(10, ETUTOR_CODE_LENGTH);
    }

    public function test_link_problems(): void
    {
        $ok = ['active' => 1, 'expires_at' => null, 'max_uses' => null, 'uses' => 3];
        $this->assertNull(etutor_link_problem($ok));
        $this->assertSame('not_found', etutor_link_problem(null));
        $this->assertSame('off', etutor_link_problem(['active' => 0] + $ok));
        $this->assertSame('expired', etutor_link_problem(['expires_at' => gmdate('Y-m-d H:i:s', time() - 60)] + $ok));
        $this->assertNull(etutor_link_problem(['expires_at' => gmdate('Y-m-d H:i:s', time() + 3600)] + $ok));
        $this->assertSame('full', etutor_link_problem(['max_uses' => 3] + $ok));
        $this->assertNull(etutor_link_problem(['max_uses' => 4] + $ok));
    }

    public function test_months_are_local_calendar_months(): void
    {
        $this->assertSame('2026-12', etutor_period('2026-12'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}$/', etutor_period('2026-13'), 'an invalid month falls back to this month');
        $this->assertSame('2026-11', etutor_period_shift('2026-12', -1));
        $this->assertSame('2027-01', etutor_period_shift('2026-12', 1));
        // Lagos is UTC+1: a December lesson at 00:30 on the 1st is still in December.
        $this->assertSame(['2026-11-30 23:00:00', '2026-12-31 23:00:00'], etutor_period_range('2026-12'));
        $this->assertSame('2027-03-15', etutor_add_months('2026-12-15', 3));
    }

    public function test_settings_are_sane(): void
    {
        $this->assertSame([1, 3, 6], config('payments.etutor_months'));
        $this->assertGreaterThan(0, (int) config('payments.etutor_fee_bps'));
        $this->assertLessThan(10000, (int) config('payments.etutor_referral_bps'));
        $this->assertLessThan((int) config('payments.etutor_price_max_minor'), (int) config('payments.etutor_price_min_minor'));
        $this->assertContains('middle-school', ETUTOR_LEVELS);
        $this->assertSame(['present', 'late', 'absent'], ETUTOR_ATTENDANCE);
    }
}
