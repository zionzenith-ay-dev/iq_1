<?php
/**
 * IQSkool — Unit tests for includes/progress_functions.php: who may see a report, report periods, the study report's
 * shape, share links (valid, wrong token, revoked) and the nightly summaries (daily activity, question statistics,
 * streaks). Step 1.4 / 1.5
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ProgressFunctionsTest extends TestCase
{
    private function tolu(): array
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $p = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id'] ?? '']);
        $this->assertNotNull($p, 'demo data loaded');
        return authz_profile((string) $p['id']);
    }

    public function test_report_since_and_types(): void
    {
        $this->assertSame(['study', 'mindgames', 'olympiad'], REPORT_TYPES);
        $since = strtotime(report_since(7) . ' UTC');
        $this->assertEqualsWithDelta(time() - 7 * 86400, $since, 5);
    }

    public function test_study_report_shape(): void
    {
        $r = report_study($this->tolu(), 30);
        foreach (['minutes', 'active_days', 'streak', 'questions', 'accuracy', 'lessons', 'mastered'] as $k) {
            $this->assertArrayHasKey($k, $r['totals']);
        }
        $this->assertIsArray($r['subjects']);
        $this->assertLessThanOrEqual(2, count($r['strengths']));
    }

    public function test_only_related_adults_see_a_report(): void
    {
        $tolu = $this->tolu();
        $parent = auth_find_user_by_email('parent@demo.iqskool.com');
        $teacher = auth_find_user_by_email('teacher@demo.iqskool.com');
        $this->assertTrue(report_can_view(['id' => $parent['id'], 'roles' => ['parent']] + $parent, (string) $tolu['id']));
        $stranger = auth_find_user_by_email('sponsor@demo.iqskool.com');
        $this->assertFalse(report_can_view(['id' => $stranger['id'], 'roles' => ['sponsor']] + $stranger, (string) $tolu['id']));
        $this->assertNotNull($teacher);
    }

    public function test_share_links(): void
    {
        $tolu = $this->tolu();
        $parent = auth_find_user_by_email('parent@demo.iqskool.com');
        $token = report_share_create($parent, $tolu, 'study', 30, 7, 'Unit test');
        try {
            $share = report_share_open($token);
            $this->assertNotNull($share);
            $this->assertNull(report_share_open($token . 'x'));
            $this->assertTrue(report_share_revoke($parent, (string) $share['id']));
            $this->assertNull(report_share_open($token), 'revoked links stop working');
        } finally {
            db_exec('DELETE FROM rpt_share_links WHERE token_hash = ?', [hash('sha256', $token, true)]);
        }
    }

    public function test_nightly_summaries(): void
    {
        $tolu = $this->tolu();
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Africa/Lagos')))->format('Y-m-d');
        learning_event($tolu, 'studymate', 'attempted', 'item', 'unit:test:0', true, null, 120000, ['subject' => 'unit']);
        $this->assertGreaterThan(0, analytics_daily_build($today, $today));
        $row = db_one("SELECT minutes, questions, correct FROM an_daily_learner_activity WHERE subject_pseudo_id = ? AND activity_date = ? AND module = 'studymate'", [$tolu['pseudo_id'], $today]);
        $this->assertGreaterThanOrEqual(2, (int) $row['minutes']);
        $this->assertGreaterThanOrEqual(1, (int) $row['correct']);
        $this->assertSame($row, db_one("SELECT minutes, questions, correct FROM an_daily_learner_activity WHERE subject_pseudo_id = ? AND activity_date = ? AND module = 'studymate'", [$tolu['pseudo_id'], $today]));
        analytics_daily_build($today, $today);
        $this->assertSame((int) $row['questions'], (int) db_one("SELECT questions FROM an_daily_learner_activity WHERE subject_pseudo_id = ? AND activity_date = ? AND module = 'studymate'", [$tolu['pseudo_id'], $today])['questions'], 'rebuilding a day is idempotent');
        $this->assertGreaterThan(0, analytics_streaks($today));
        $streak = db_one('SELECT current_days, longest_days, last_active_on FROM gm_streaks WHERE learner_id = ?', [$tolu['id']]);
        $this->assertGreaterThanOrEqual(1, (int) $streak['current_days']);
        $this->assertGreaterThanOrEqual((int) $streak['current_days'], (int) $streak['longest_days']);
        $this->assertSame($today, $streak['last_active_on']);
        $this->assertIsInt(analytics_item_stats());
    }
}
