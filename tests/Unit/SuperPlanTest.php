<?php
/**
 * IQSkool — Unit tests for the Super plan (PL-083): sold for 12 months only, in the cart at its annual price, and a
 * running Super plan opens every StudyMate class category (learner_plan()['all_levels'] → sm_level_open()).
 * docs/billing.md
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SuperPlanTest extends TestCase
{
    private const LEARNER = '00000000-0000-7000-8000-0000000083a1';
    private const ORG = '00000000-0000-7000-8000-0000000083b1';

    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available (CI runs this with MariaDB)');
        }
        $_COOKIE[(string) config('security.session_name')] = 'test';   // cart() reads the session only when a session cookie exists
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        if (db_available()) {
            db_exec('DELETE FROM bil_entitlements WHERE learner_id = ?', [self::LEARNER]);
        }
        unset($_COOKIE[(string) config('security.session_name')]);
        $_SESSION = [];
    }

    public function test_super_is_annual_only(): void
    {
        $this->assertContains('plan.super', billing_plan_codes());
        $this->assertContains('plan.super', CART_PLANS);
        $this->assertSame([12], billing_plan_terms('plan.super'));
        $this->assertSame([3, 6, 12], billing_plan_terms('plan.elite'));
        $this->assertSame([3, 6, 12], billing_plan_terms(null));
        $year = billing_price('plan.super', 12);
        $this->assertNotNull($year);
        $this->assertSame(34925000, (int) $year['amount_minor'], '$250 at 1,397 naira per dollar');
        $this->assertSame('genius', $year['tier'], 'everything in Genius');
        $this->assertTrue((bool) (json_decode((string) $year['features'], true)['studymate.all_levels'] ?? false));
        $this->assertNull(billing_price('plan.super', 3));
        $this->assertNull(billing_price('plan.super', 6));
        $adult = ['id' => '00000000-0000-7000-8000-000000000001', 'is_child' => false];
        $this->assertFalse(billing_quote($adult, ['type' => 'plan', 'code' => 'plan.super', 'months' => 3])['ok'], 'no 3-month Super');
    }

    public function test_cart_prices_super_for_a_year(): void
    {
        $this->assertTrue(cart_set_plan('plan.super'));
        $s = cart_summary(3);   // the cart's default term is moved to 12 for an annual plan
        $this->assertSame(12, $s['plan']['months']);
        $this->assertSame(34925000, $s['plan']['amount']);
        $this->assertSame(34925000, $s['total']);
    }

    public function test_super_opens_every_class_category(): void
    {
        $profile = ['id' => self::LEARNER, 'studymate_level' => 'elementary'];
        $this->assertFalse(learner_plan(self::LEARNER)['all_levels']);
        $this->assertFalse(learner_plan(null)['all_levels']);
        $this->assertFalse(sm_level_open(['studymate_level' => 'elementary'], 'a-level'), 'no plan: only the own category');
        db_exec("INSERT INTO bil_entitlements (id, org_id, learner_id, feature, limits, source, starts_at, expires_at) VALUES (?, ?, ?, 'plan', ?, 'purchase', UTC_TIMESTAMP(3) - INTERVAL 1 DAY, UTC_TIMESTAMP(3) + INTERVAL 1 YEAR)",
            [uuid7(), self::ORG, self::LEARNER, json_encode(['product' => 'plan.super', 'name' => 'Super', 'tier' => 'genius', 'modules' => [], 'tutor_subjects' => true, 'all_levels' => true])]);
        $plan = learner_plan(self::LEARNER);
        $this->assertSame('genius', $plan['tier']);
        $this->assertSame('Super', $plan['name']);
        $this->assertTrue($plan['all_levels']);
        foreach (['elementary', 'middle-school', 'high-school', 'a-level'] as $level) {
            $this->assertTrue(sm_level_open($profile, $level), "Super opens $level");
        }
    }
}
