<?php
/**
 * IQSkool — Unit tests for includes/olympiad_functions.php: the daily challenge is the same for everyone each day,
 * and (with a database and the demo contest) secure mode — one attempt, answers hidden while running, server marking,
 * rank and award. Step 3.1
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class OlympiadFunctionsTest extends TestCase
{
    public function test_daily_question_is_shared_and_stable(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $a = ol_daily_question('middle-school', '2026-12-01');
        $this->assertNotNull($a);
        $this->assertSame($a, ol_daily_question('middle-school', '2026-12-01'));
        $this->assertArrayHasKey('answer', $a);
    }

    public function test_secure_contest(): void
    {
        $c = db_available() ? db_one("SELECT id FROM ol_contests WHERE name = 'December Maths Challenge (demo)'") : null;
        $p = $c ? db_one("SELECT * FROM prf_learner_profiles WHERE band = 'teen' LIMIT 1") : null;
        if ($c === null || $p === null) {
            $this->markTestSkipped('demo contest or teen profile not seeded');
        }
        $contest = ol_contest((string) $c['id']);
        db_exec('DELETE FROM ol_submissions WHERE contest_id = ? AND learner_id = ?', [$c['id'], $p['id']]);
        db_exec('DELETE FROM ol_results WHERE contest_id = ? AND learner_id = ?', [$c['id'], $p['id']]);
        db_exec('DELETE FROM ol_registrations WHERE contest_id = ? AND learner_id = ?', [$c['id'], $p['id']]);
        foreach (ol_problems((string) $c['id']) as $pr) {
            $this->assertArrayNotHasKey('answer', $pr, 'answers never reach the runner');
        }
        $this->assertFalse(ol_save($p, $contest, [], true)['ok'], 'not started');
        $this->assertTrue(ol_register($p, (string) $c['id']));
        $this->assertTrue(ol_start($p, $contest));
        $answers = [];
        foreach (ol_problems((string) $c['id'], true) as $pr) {
            $answers[$pr['position']] = (string) $pr['answer'];
        }
        $answers[1] = '0';   // one wrong (1 point)
        $r = ol_save($p, $contest, $answers, true);
        $this->assertTrue($r['finished']);
        $this->assertSame(8, $r['score']);
        $res = ol_my_result($p, (string) $c['id']);
        $this->assertSame('silver', $res['award'], '8 of 9 = 89% → silver');
        $this->assertNotNull($res['rank_position']);
        $this->assertFalse(ol_save($p, $contest, $answers, true)['ok'], 'one attempt only');
        db_exec('DELETE FROM ol_submissions WHERE contest_id = ? AND learner_id = ?', [$c['id'], $p['id']]);
        db_exec('DELETE FROM ol_results WHERE contest_id = ? AND learner_id = ?', [$c['id'], $p['id']]);
        db_exec('DELETE FROM ol_registrations WHERE contest_id = ? AND learner_id = ?', [$c['id'], $p['id']]);
    }

    public function test_awards_public_names_and_paper_codes(): void
    {
        $this->assertSame('gold', ol_award(0.9));
        $this->assertSame('silver', ol_award(0.75));
        $this->assertSame('bronze', ol_award(0.5));
        $this->assertSame('merit', ol_award(0.3));
        $this->assertNull(ol_award(0.29));
        $this->assertSame('Ada', ol_public_name('Ada Okafor'));
        $this->assertSame('—', ol_public_name('  '));
        $code = ol_paper_code('c1', 'l1');
        $this->assertMatchesRegularExpression('/^P-[0-9A-F]{8}$/', $code);
        $this->assertSame($code, ol_paper_code('c1', 'l1'), 'stable');
        $this->assertNotSame($code, ol_paper_code('c1', 'l2'));
        $this->assertNotSame($code, ol_paper_code('c2', 'l1'), 'a learner gets a different code in each contest');
    }

    public function test_judging_rules(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $judge = auth_find_user_by_email('judge@demo.iqskool.com');
        $teacher = auth_find_user_by_email('teacher@demo.iqskool.com');
        $c = db_one("SELECT * FROM ol_contests WHERE slug = 'problem-solving-round-demo'");
        if ($c === null || $judge === null) {
            $this->markTestSkipped('Demo data not loaded');
        }
        $this->assertSame('head', ol_judge_role($judge, $c['id']));
        $this->assertNull(ol_judge_role($teacher, $c['id']));
        $this->assertNull(ol_papers($teacher, $c['id']), 'only assigned judges see papers');
        $this->assertNull(ol_paper($judge, $c['id'], 'P-00000000'), 'unknown codes reveal nothing');
        $this->assertFalse(ol_mark_save($judge, $c['id'], 'P-00000000', 3, 2, '')['ok']);
        $this->assertTrue(ol_has_written($c['id']));
        $this->assertFalse(ol_publish($teacher, $c['id'])['ok'], 'head judge only');
        $this->assertFalse(ol_flag_review($teacher, '00000000-0000-0000-0000-000000000000', 'cleared'));
        $this->assertNull(ol_public_contest('no-such-contest'));
        $this->assertNull(ol_public_contest('../etc'));
        $pub = ol_public_contest('problem-solving-round-demo');
        $this->assertSame($c['id'], $pub['id']);
        foreach ($pub['leaderboard'] as $row) {
            $this->assertSame(['rank', 'name', 'score', 'award'], array_keys($row), 'public rows carry no ids');
        }
    }

    public function test_appeals_need_a_guardian_and_a_result(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $teacher = auth_find_user_by_email('teacher@demo.iqskool.com');
        $c = db_one("SELECT id FROM ol_contests WHERE slug = 'problem-solving-round-demo'");
        $learner = db_one("SELECT p.id FROM prf_learner_profiles p JOIN acc_users u ON u.id = p.user_id WHERE u.email = 'learner@demo.iqskool.com'");
        if ($c === null || $learner === null) {
            $this->markTestSkipped('Demo data not loaded');
        }
        $this->assertFalse(ol_appeal_submit($teacher, $learner['id'], $c['id'], null, str_repeat('Please look again. ', 3))['ok'], 'not their child');
    }
}
