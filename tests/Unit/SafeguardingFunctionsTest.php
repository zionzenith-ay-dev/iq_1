<?php
/**
 * IQSkool — Unit tests for includes/safeguarding_functions.php: risk levels and response times follow the policy
 * (harm is always urgent, 1 h / 4 h / 24 h), every category and action has copy, and (with a database) bad input
 * is refused and an urgent report opens an escalated case at once.
 * Step 0.10 · docs/safeguarding-and-child-safety.md §7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SafeguardingFunctionsTest extends TestCase
{
    public function test_response_times_follow_the_policy(): void
    {
        $this->assertSame(['urgent' => 1, 'high' => 4, 'normal' => 24], SG_SLA_HOURS);
        foreach (['harm', 'self_harm', 'grooming'] as $c) {
            $this->assertSame('urgent', SG_CATEGORIES[$c], "$c is a possible risk of harm");
        }
        $this->assertSame([], array_diff(array_values(SG_CATEGORIES), array_keys(SG_SLA_HOURS)));
    }

    public function test_every_category_action_and_outcome_has_copy(): void
    {
        $lang = require dirname(__DIR__, 2) . '/lang/en/safety.php';
        $this->assertSame(array_keys(SG_CATEGORIES), array_keys($lang['categories']));
        $this->assertSame(SG_ACTIONS, array_keys($lang['actions']));
        $this->assertSame(SG_OUTCOMES, array_keys($lang['outcomes']));
        $this->assertSame(['user', 'learner', 'system', 'ai'], array_keys($lang['reporter_types']), 'matches the sg_reports CHECK');
    }

    public function test_with_database(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $this->assertFalse(sg_report_create(null, 'not-a-category', 'other', null, 'x')['ok']);
        $this->assertFalse(sg_report_create(null, 'other', 'other', null, '')['ok'], 'say what happened for "other"');
        $r = sg_report_create(null, 'harm', 'other', 'not-a-uuid', 'Unit test: automatic check');
        $this->assertTrue($r['ok']);
        $this->assertSame('urgent', $r['risk']);
        $report = sg_report($r['id']);
        $this->assertSame('escalated', $report['case_status'], 'urgent reports open an escalated case at once');
        $this->assertNull($report['target_id'], 'malformed IDs are dropped');
        $this->assertLessThanOrEqual(60, (int) $report['minutes_left']);
        $staff = ['id' => '00000000-0000-7000-8000-00000000abcd'];
        $this->assertFalse(sg_action($staff, $r['id'], 'not-an-action')['ok']);
        $this->assertFalse(sg_action($staff, $r['id'], 'close')['ok'], 'closing needs an outcome');
        $this->assertFalse(sg_action($staff, $r['id'], 'suspend')['ok'], 'only a reported adult account can be suspended');
        $this->assertTrue(sg_action($staff, $r['id'], 'close', 'unit test', 'no_concern')['ok']);
        $this->assertFalse(sg_action($staff, $r['id'], 'note', 'after close')['ok'], 'closed cases are read-only');
        $this->assertFalse(sg_consent_revoke($staff, 'missing', 'short')['ok']);
        $this->assertFalse(sg_consent_revoke($staff, 'missing', 'a long enough reason')['ok']);
        $this->assertSame([], sg_consent_lookup($staff, ''));
    }
}
