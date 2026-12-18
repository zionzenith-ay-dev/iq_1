<?php
/**
 * IQSkool — Unit tests for the special-kid onboarding (includes/mentoring_functions.php, PL-075): slots and needs are
 * validated, only approved special-needs mentors are specialists, and special-needs programmes need a completed onboarding.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class OnboardingFunctionsTest extends TestCase
{
    private const TOLU = '2461c84f-ba83-566a-882b-0a9db2d7a100';   // onboarding completed (demo seed)
    private const ADA = 'a76c91a4-d21e-50cb-86f7-7015496d4949';    // onboarding booked, not done yet

    public function test_slots_keep_only_known_days_and_parts(): void
    {
        $this->assertSame(['mon_morning', 'sat_evening'], onboarding_slots(['sat_evening', 'mon_morning', 'mon_midnight', 'xyz', 5, 'mon_morning']));
        $this->assertSame(['mon_morning'], onboarding_slots('mon_morning'), 'one slot as a string');
        $this->assertSame(21, count(ONBOARDING_DAYS) * count(ONBOARDING_PARTS));
        $this->assertContains('adhd', ONBOARDING_NEEDS);
        $this->assertContains('dyslexia', ONBOARDING_NEEDS);
        $this->assertContains('dyscalculia', ONBOARDING_NEEDS);
        $this->assertSame(['subject', 'general', 'both'], ONBOARDING_TRACKS);
    }

    public function test_every_need_and_track_has_copy(): void
    {
        foreach (ONBOARDING_NEEDS as $n) {
            $this->assertNotSame("onboarding.needs.$n", t("onboarding.needs.$n"), $n);
        }
        foreach (ONBOARDING_TRACKS as $tr) {
            $this->assertNotSame("onboarding.tracks.$tr", t("onboarding.tracks.$tr"), $tr);
        }
    }

    public function test_special_needs_programmes_need_onboarding_first(): void
    {
        if (!db_available() || db_one('SELECT 1 AS x FROM en_special_onboarding LIMIT 1') === null) {
            $this->markTestSkipped('Needs the demo seed (CI runs this with MariaDB)');
        }
        $this->assertTrue(onboarding_done(self::TOLU));
        $this->assertFalse(onboarding_done(self::ADA));
        $specialist = db_one("SELECT id FROM acc_users WHERE email = 'specialist@demo.iqskool.com'");
        $this->assertNotNull($specialist);
        $this->assertTrue(onboarding_is_specialist($specialist['id']));
        $parent = db_one("SELECT id FROM acc_users WHERE email = 'parent@demo.iqskool.com'");
        $this->assertFalse(onboarding_is_specialist($parent['id']));
        $offer = db_one("SELECT id FROM en_mentor_offers WHERE audience = 'special_needs' AND status = 'open' AND tutor_user_id = ? LIMIT 1", [$specialist['id']]);
        $this->assertNotNull($offer);
        $r = mentoring_subscribe(auth_find_user($parent['id']), $offer['id'], self::ADA, 4, 1);
        $this->assertFalse($r['ok']);
        $this->assertSame(t('onboarding.err_first'), $r['error']);
    }
}
