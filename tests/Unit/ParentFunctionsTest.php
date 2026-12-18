<?php
/**
 * IQSkool — Unit tests for includes/parent_functions.php: a parent only reaches their own children; the child page
 * data; wellbeing settings (limits, bedtime pairs, chat only 13+) and the time check; class approvals (approve records
 * consent, decline removes the child); consent withdrawal; AI helper ages; the weekly report and its once-a-week rule.
 * Step 1.5
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ParentFunctionsTest extends TestCase
{
    private array $parent;
    private array $child;

    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $p = auth_find_user_by_email('parent@demo.iqskool.com');
        $this->assertNotNull($p, 'demo data loaded');
        $this->parent = $p + ['roles' => ['parent']];
        $kids = child_list_for_guardian($p['id']);
        $this->assertNotEmpty($kids);
        $this->child = $kids[0];
    }

    public function test_only_own_children(): void
    {
        $this->assertSame($this->child['id'], parent_child($this->parent, (string) $this->child['id'])['id'] ?? null);
        $teacher = auth_find_user_by_email('teacher@demo.iqskool.com');
        $this->assertNull(parent_child($teacher, (string) $this->child['id']));
        $this->assertNull(parent_child($this->parent, 'not-a-uuid'));
    }

    public function test_child_overview(): void
    {
        $o = parent_child_overview($this->child);
        foreach (['plan', 'week', 'subjects', 'courses', 'mocks', 'olympiad', 'rewards'] as $k) {
            $this->assertArrayHasKey($k, $o);
        }
        $this->assertArrayHasKey('minutes', $o['week']);
    }

    public function test_wellbeing_rules_and_time_check(): void
    {
        $id = (string) $this->child['id'];
        $before = db_one('SELECT * FROM prf_wellbeing_settings WHERE learner_id = ?', [$id]);
        try {
            $bad = parent_wellbeing_save($this->parent, $id, ['daily_minutes_limit' => '37', 'bedtime_start' => '21:00']);
            $this->assertFalse($bad['ok']);
            $this->assertArrayHasKey('daily_minutes_limit', $bad['errors']);
            $this->assertArrayHasKey('bedtime_start', $bad['errors'], 'both bedtime times or neither');
            $this->assertTrue(parent_wellbeing_save($this->parent, $id, ['daily_minutes_limit' => '60', 'bedtime_start' => '21:00', 'bedtime_end' => '06:30', 'leaderboards_visible' => '1', 'chat_enabled' => '1'])['ok']);
            $w = parent_wellbeing($id);
            $this->assertSame(60, $w['daily_minutes_limit']);
            $this->assertSame('21:00', $w['bedtime_start']);
            $age = auth_age((int) $this->child['birth_year'], (int) $this->child['birth_month']);
            $this->assertSame($age >= 13, $w['chat_enabled'], 'chat only for 13 and over');
            $lagos = new \DateTimeZone('Africa/Lagos');
            $night = (new \DateTimeImmutable('today 22:30', $lagos))->getTimestamp();
            $this->assertSame('bedtime', parent_time_check($id, $night)['reason'] ?? null, 'overnight bedtime window');
            $early = (new \DateTimeImmutable('today 05:00', $lagos))->getTimestamp();
            $this->assertSame('bedtime', parent_time_check($id, $early)['reason'] ?? null);
            $this->assertFalse(parent_wellbeing_save(auth_find_user_by_email('teacher@demo.iqskool.com'), $id, ['daily_minutes_limit' => ''])['ok'], 'not their child');
        } finally {
            db_exec('DELETE FROM prf_wellbeing_settings WHERE learner_id = ?', [$id]);
            if ($before !== null) {
                db_exec('INSERT INTO prf_wellbeing_settings (learner_id, daily_minutes_limit, bedtime_start, bedtime_end, chat_enabled, ai_tutor_enabled, leaderboards_visible) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$id, $before['daily_minutes_limit'], $before['bedtime_start'], $before['bedtime_end'], $before['chat_enabled'], $before['ai_tutor_enabled'], $before['leaderboards_visible']]);
            }
        }
    }

    public function test_class_approval(): void
    {
        $teacher = auth_find_user_by_email('teacher@demo.iqskool.com');
        $class = classes_for($teacher['id'])[0] ?? null;
        if ($class === null) {
            $this->markTestSkipped('No demo class');
        }
        $id = (string) $this->child['id'];
        db_exec("DELETE FROM cls_class_members WHERE class_id = ? AND member_id = ? AND member_type = 'learner'", [$class['id'], $id]);
        db_exec("INSERT INTO cls_class_members (class_id, member_type, member_id, guardian_approved) VALUES (?, 'learner', ?, 0)", [$class['id'], $id]);
        try {
            $this->assertContains($class['id'], array_column(parent_approvals($this->parent), 'class_id'));
            $this->assertFalse(parent_approval_decide($teacher, (string) $class['id'], $id, true), 'only the parent decides');
            $this->assertTrue(parent_approval_decide($this->parent, (string) $class['id'], $id, true));
            $this->assertSame(1, (int) db_one("SELECT guardian_approved FROM cls_class_members WHERE class_id = ? AND member_id = ? AND member_type = 'learner'", [$class['id'], $id])['guardian_approved']);
            $this->assertNotNull(consent_active($id, 'class_link'));
            $this->assertNotContains($class['id'], array_column(parent_approvals($this->parent), 'class_id'));
            db_exec("UPDATE cls_class_members SET guardian_approved = 0 WHERE class_id = ? AND member_id = ? AND member_type = 'learner'", [$class['id'], $id]);
            $this->assertTrue(parent_approval_decide($this->parent, (string) $class['id'], $id, false));
            $this->assertNull(db_one("SELECT 1 AS x FROM cls_class_members WHERE class_id = ? AND member_id = ? AND member_type = 'learner'", [$class['id'], $id]), 'declining removes the child');
            $consent = consent_active($id, 'class_link');
            $this->assertTrue(parent_consent_withdraw($this->parent, (string) $consent['id']));
            $this->assertNull(consent_active($id, 'class_link'));
            $this->assertFalse(parent_consent_withdraw($this->parent, (string) $consent['id']), 'already withdrawn');
        } finally {
            db_exec("DELETE FROM cls_class_members WHERE class_id = ? AND member_id = ? AND member_type = 'learner' AND guardian_approved = 0", [$class['id'], $id]);
        }
    }

    public function test_ai_children_are_12_to_17(): void
    {
        foreach (parent_ai_children($this->parent) as $k) {
            $this->assertContains($k['child']['band'], ['teen', 'senior']);
            $this->assertLessThan(18, $k['age']);
        }
    }

    public function test_weekly_report_once_a_week(): void
    {
        $r = parent_weekly_report($this->parent);
        $this->assertSame(gm_week(), $r['week']);
        $this->assertNotEmpty($r['children']);
        foreach ($r['children'] as $c) {
            $this->assertArrayHasKey('minutes', $c['totals']);
        }
        $key = 'weekly:' . gm_week() . ':' . $this->parent['id'];
        db_exec('DELETE FROM ntf_deliveries WHERE dedupe_key = ?', [$key]);
        $first = parent_weekly_send_due();
        $this->assertGreaterThanOrEqual(1, $first);
        $this->assertSame(0, parent_weekly_send_due(), 'never twice in a week');
        $msg = require_email_template('weekly-report', $r + ['url' => 'https://iqskool.com/parent/reports']);
        $this->assertStringContainsString(gm_week(), $msg['subject']);
        $this->assertStringContainsString($r['children'][0]['name'], $msg['text']);
    }
}
