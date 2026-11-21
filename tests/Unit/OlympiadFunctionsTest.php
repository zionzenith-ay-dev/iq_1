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
}
