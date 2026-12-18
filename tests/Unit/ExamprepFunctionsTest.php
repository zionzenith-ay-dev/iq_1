<?php
/**
 * IQSkool — Unit tests for includes/examprep_functions.php: which subjects feed a mock, blueprints, question references,
 * question picking and readiness bands. No database needed (exam rows are passed in).
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ExamprepFunctionsTest extends TestCase
{
    private const BECE = ['code' => 'bece', 'name' => 'BECE', 'level_code' => 'middle-school'];
    private const CE = ['code' => 'common-entrance', 'name' => 'Common Entrance (NCEE)', 'level_code' => 'elementary'];
    private const JAMB = ['code' => 'jamb-utme', 'name' => 'JAMB UTME (CBT)', 'level_code' => 'high-school'];
    private const SAT = ['code' => 'sat', 'name' => 'SAT', 'level_code' => 'high-school'];
    private const ALEVEL = ['code' => 'a-level', 'name' => 'A-Level', 'level_code' => 'a-level'];

    public function test_mock_subjects_match_level_and_exam_name(): void
    {
        $this->assertSame(['basic-science', 'basic-technology', 'business-studies', 'civic-education', 'computer-studies', 'english-language', 'french', 'mathematics', 'social-studies'],
            array_column(ep_mock_subjects(self::BECE), 'subject'), 'every Middle School subject prepares for BECE');
        $this->assertSame(['basic-science-technology', 'english-language', 'mathematics', 'quantitative-reasoning', 'social-studies', 'verbal-reasoning'],
            array_column(ep_mock_subjects(self::CE), 'subject'), 'JSS Mathematics also names Common Entrance but is the wrong level; Creative Arts is not a Common Entrance paper');
        $jamb = array_column(ep_mock_subjects(self::JAMB), 'subject');
        $this->assertContains('mathematics', $jamb, '"JAMB UTME (CBT)" matches the label "JAMB (UTME)"');
        $this->assertContains('physics', $jamb);
        $this->assertNotContains('civic-education', $jamb, 'Civic Education is not a JAMB subject');
        $this->assertSame([], ep_mock_subjects(self::SAT), 'no SAT subject has lessons yet');
        $this->assertCount(8, ep_mock_subjects(self::ALEVEL), 'every A-Level subject has lessons, so A-Level mocks are live');
    }

    public function test_blueprint(): void
    {
        $bp = ep_blueprint(self::BECE);
        $this->assertSame(10 * count(ep_mock_subjects(self::BECE)), $bp['items'], '10 questions from each prepared BECE subject');
        $this->assertSame($bp['items'], $bp['minutes'], 'one minute per question');
        $this->assertNull(ep_blueprint(self::SAT));
    }

    public function test_picked_questions_are_real_and_unique(): void
    {
        $refs = ep_pick_items(ep_blueprint(self::CE));
        $this->assertCount(60, $refs);
        $this->assertSame($refs, array_values(array_unique($refs)));
        foreach ($refs as $ref) {
            $this->assertNotNull(ep_item($ref), $ref);
        }
    }

    public function test_item_references(): void
    {
        $t = sm_subject('middle-school', 'mathematics')['topics'][0];
        $it = ep_item('middle-school/mathematics/' . $t['code'] . '#2');
        $this->assertSame($t['practice'][2], $it['q']);
        $this->assertSame('Mathematics', $it['subject']['title']);
        $this->assertNull(ep_item('middle-school/mathematics/' . $t['code'] . '#99'));
        $this->assertNull(ep_item('../etc/passwd#0'));
    }

    public function test_readiness_bands(): void
    {
        $this->assertSame('ready', ep_readiness(75));
        $this->assertSame('nearly', ep_readiness(74));
        $this->assertSame('nearly', ep_readiness(50));
        $this->assertSame('not_yet', ep_readiness(49));
    }

    public function test_blueprints_predictions_and_scheduling(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $staff = ['id' => '00000000-0000-0000-0000-0000000000e1', 'roles' => ['exam-manager']];
        $exam = null;
        foreach (em_exams() as $e) {
            if ($e['subjects'] !== []) {
                $exam = $e;
                break;
            }
        }
        if ($exam === null) {
            $this->markTestSkipped('No exam with prepared subjects');
        }
        $sub = $exam['subjects'][0]['subject'];
        $bad = em_blueprint_save($staff, $exam['code'], ['title' => 'x', 'minutes' => 2, 'items' => [$sub => 0]]);
        $this->assertFalse($bad['ok']);
        $this->assertEqualsCanonicalizing(['title', 'minutes', 'items'], array_keys($bad['errors']));
        $this->assertTrue(em_blueprint_save($staff, $exam['code'], ['title' => 'Unit test mock', 'minutes' => 15, 'items' => [$sub => 9999]])['ok']);
        $bp = ep_blueprint(examprep_exam($exam['code']) ?? $exam);
        $this->assertSame(15, $bp['minutes']);
        $this->assertLessThanOrEqual(ep_subject_pool($exam['subjects'][0]['level'], $sub), $bp['items'], 'capped by the pool');
        em_blueprint_reset($staff, $exam['code']);
        $this->assertFalse(ep_blueprint(examprep_exam($exam['code']) ?? $exam)['custom']);

        $teacher = auth_find_user_by_email('teacher@demo.iqskool.com') + ['roles' => ['teacher']];
        $r = ep_scheduled_create($teacher, ['exam_code' => $exam['code'], 'title' => 'x', 'opens_at' => '2030-01-02T10:00', 'closes_at' => '2030-01-01T10:00', 'class_id' => 'nope'], 'class');
        $this->assertFalse($r['ok']);
        $this->assertEqualsCanonicalizing(['title', 'closes_at', 'class_id'], array_keys($r['errors']));
    }

    public function test_prediction_weights_recent_sittings(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $p = db_one("SELECT p.* FROM prf_learner_profiles p JOIN acc_users u ON u.id = p.user_id WHERE u.email = 'learner@demo.iqskool.com'");
        if ($p === null) {
            $this->markTestSkipped('Demo data not loaded');
        }
        $code = (string) db_one('SELECT code FROM ep_exams ORDER BY sort_order DESC LIMIT 1')['code'];
        $existing = db_one("SELECT COUNT(*) AS n FROM ep_cbt_sessions WHERE learner_id = ? AND exam_code = ? AND status <> 'in_progress'", [$p['id'], $code]);
        if ((int) $existing['n'] > 0) {
            $this->markTestSkipped('The demo learner already has sittings for this exam');
        }
        $ids = [];
        foreach ([[30, 3], [60, 2], [90, 1]] as [$pct, $daysAgo]) {   // oldest 30, newest 90
            $ids[] = $id = uuid7();
            db_exec("INSERT INTO ep_cbt_sessions (id, org_id, learner_id, exam_code, item_refs, minutes, deadline_at, status, total, pct, submitted_at)
                     VALUES (?, ?, ?, ?, '[]', 10, UTC_TIMESTAMP(3), 'submitted', 10, ?, UTC_TIMESTAMP(3) - INTERVAL ? DAY)", [$id, $p['org_id'], $p['id'], $code, $pct, $daysAgo]);
        }
        $r = ep_predict($p, $code);
        $this->assertSame(70, $r['pct'], '(90×3 + 60×2 + 30×1) / 6 = 70');
        $this->assertSame('nearly', $r['band']);
        $this->assertSame(3, $r['sittings']);
        db_exec('DELETE FROM ep_cbt_sessions WHERE id IN (?, ?, ?)', $ids);
        db_exec('DELETE FROM ep_score_predictions WHERE learner_id = ? AND exam_code = ?', [$p['id'], $code]);
    }
}
