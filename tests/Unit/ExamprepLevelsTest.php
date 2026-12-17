<?php
/**
 * IQSkool — Unit tests for ExamPrep levels, mock dates and the end-of-term mock (PL-081): the difficulty bank
 * (Advanced from the topic quizzes, Genius and Super-kid authored), bank question references, one attempt per exam a
 * month, "Set date" rules, the learner's school year and terminal class, the school term, and the end-of-term mock.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ExamprepLevelsTest extends TestCase
{
    private const TOLU = '2461c84f-ba83-566a-882b-0a9db2d7a100';
    private array $made = [];

    protected function setUp(): void
    {
        if (!db_available() || db_one('SELECT 1 AS x FROM ep_items LIMIT 1') === null) {
            $this->markTestSkipped('needs the database with the ExamPrep bank (php scripts/db-seed.php)');
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->made as $id) {
            db_exec('DELETE FROM ep_cbt_responses WHERE session_id = ?', [$id]);
            db_exec('DELETE FROM ep_cbt_sessions WHERE id = ?', [$id]);
        }
        db_exec("DELETE FROM ep_mock_plans WHERE learner_id = ? AND exam_code IN ('a-level', 'bece')", [self::TOLU]);
    }

    public function test_bank_files_are_well_formed(): void
    {
        foreach (glob(IQS_ROOT . '/content/examprep/bank/*.json') ?: [] as $f) {
            $b = json_decode((string) file_get_contents($f), true);
            $s = sm_subject_raw($b['level'], $b['subject']);
            $this->assertNotNull($s, basename($f));
            $codes = array_column($s['topics'], 'code');
            foreach ($b['banks'] as $diff => $items) {
                $this->assertContains($diff, ['genius', 'super-kid']);
                $this->assertGreaterThanOrEqual(EP_BANK_MIN, count($items), "$diff has enough for a mock");
                $answers = [];
                foreach ($items as $q) {
                    $this->assertContains($q['topic'], $codes, $q['q']);
                    $this->assertCount(4, $q['options']);
                    $this->assertSame(count($q['options']), count(array_unique($q['options'])), $q['q']);
                    $this->assertArrayHasKey($q['answer'], $q['options']);
                    $this->assertNotSame('', $q['explain']);
                    $answers[] = $q['answer'];
                }
                $this->assertGreaterThan(1, count(array_unique($answers)), 'the right answer is not always in the same place');
            }
        }
    }

    public function test_levels_and_bank_items(): void
    {
        $exam = examprep_exam('common-entrance');
        $lv = ep_difficulties($exam);
        $this->assertSame(EP_DIFFICULTIES, array_keys($lv));
        foreach ($lv as $d => $x) {
            $this->assertTrue($x['ready'], "$d is ready for Common Entrance");
        }
        $this->assertFalse(ep_difficulties(examprep_exam('a-level'))['genius']['ready'], 'no Genius A-Level bank yet');
        $refs = ep_pick_for(ep_blueprint($exam)['sections'], 'genius');
        $this->assertNotEmpty($refs);
        foreach ($refs as $r) {
            $it = ep_item($r);
            $this->assertNotNull($it, $r);
            $this->assertSame('genius', $it['difficulty']);
            $this->assertSame('mathematics', $it['subject']['subject']);
        }
        $adv = ep_pick_for(ep_blueprint($exam)['sections'], 'adv');
        $this->assertSame(array_sum(array_column(ep_blueprint($exam)['sections'], 'items')), count($adv), 'Advanced is the same size as Standard');
        $this->assertNull(ep_item('bank:not-an-id'));
    }

    public function test_school_year_term_and_terminal_classes(): void
    {
        $this->assertSame(1, ep_school_term(gmmktime(0, 0, 0, 10, 1, 2026)));
        $this->assertSame(2, ep_school_term(gmmktime(0, 0, 0, 2, 1, 2027)));
        $this->assertSame(3, ep_school_term(gmmktime(0, 0, 0, 6, 1, 2027)));
        $dob = fn (int $age): array => ['birth_year' => (int) gmdate('Y') - $age, 'birth_month' => 1];
        $this->assertSame(['year' => 4, 'terminal' => false], ep_learner_year($dob(9), 'elementary'));
        $this->assertSame(['year' => 6, 'terminal' => true], ep_learner_year($dob(11), 'elementary'), 'Primary 6 is terminal');
        $this->assertTrue(ep_learner_year($dob(13), 'middle-school')['terminal'], 'JSS 3');
        $this->assertFalse(ep_learner_year($dob(14), 'high-school')['terminal'], 'SS 1');
        $this->assertTrue(ep_learner_year($dob(18), 'a-level')['terminal'], 'A-Level year 2');
    }

    public function test_end_of_term_mock_uses_this_terms_topics(): void
    {
        $p = db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [self::TOLU]);
        [$p['birth_year'], $p['birth_month']] = [(int) gmdate('Y') - 9, 1];   // Primary 4
        $p['studymate_level'] = 'elementary';
        $tm = ep_term_mock($p);
        $this->assertNotNull($tm);
        $this->assertSame('term-elementary', $tm['exam']['code']);
        $this->assertSame(4, $tm['year']);
        $this->assertSame('p3-4', $tm['stage']);
        $math = array_column($tm['sections'], null, 'subject')['mathematics'];
        $diary = [];
        foreach (sm_diary(sm_subject('elementary', 'mathematics'), 'p3-4')[ep_school_term()] as $w) {
            if ($w['kind'] === 'topic') {
                $diary[] = $w['topic']['code'];
            }
        }
        $this->assertSame($diary, $math['topics']);
        foreach (ep_pick_for($tm['sections'], 'std') as $ref) {
            $this->assertContains(explode('#', explode('/', $ref)[2])[0], array_merge(...array_column($tm['sections'], 'topics')), $ref);
        }
        $p['birth_year'] = (int) gmdate('Y') - 11;   // Primary 6: takes Common Entrance mocks instead
        $this->assertNull(ep_term_mock($p));
    }

    public function test_one_attempt_a_month_and_set_date(): void
    {
        $p = db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [self::TOLU]);
        if (ep_month_sitting($p, 'a-level') !== null) {
            $this->markTestSkipped('the demo learner already sat an A-Level mock this month');
        }
        $this->assertSame(gmdate('Y-m-d'), ep_next_allowed($p, 'a-level'));
        $this->assertTrue(ep_plan_set($p, 'a-level', gmdate('Y-m-d', strtotime('+3 days')), 'adv')['ok']);
        $this->assertSame('adv', ep_plan($p, 'a-level')['difficulty']);
        $this->assertFalse(ep_plan_set($p, 'a-level', '2020-01-01')['ok'], 'not in the past');
        $this->assertFalse(ep_plan_set($p, 'a-level', 'tomorrow')['ok']);
        // A sitting this month (starting through the CBT handler, signed in, is covered by scripts/auth-smoke.php).
        $id = uuid7();
        db_exec("INSERT INTO ep_cbt_sessions (id, org_id, learner_id, exam_code, difficulty, kind, item_refs, minutes, deadline_at, total, status)
                 VALUES (?, ?, ?, 'a-level', 'adv', 'mock', '[]', 10, UTC_TIMESTAMP(3), 0, 'submitted')", [$id, $p['org_id'], $p['id']]);
        $this->made[] = $id;
        $this->assertSame($id, ep_month_sitting($p, 'a-level')['id']);
        $this->assertSame(gmdate('Y-m-01', strtotime('first day of next month')), ep_next_allowed($p, 'a-level'), 'next attempt on the 1st of next month');
        db_exec('UPDATE ep_cbt_sessions SET scheduled_id = ? WHERE id = ?', [uuid7(), $id]);
        $this->assertNull(ep_month_sitting($p, 'a-level'), 'scheduled mocks do not count');
        db_exec('UPDATE ep_cbt_sessions SET scheduled_id = NULL WHERE id = ?', [$id]);
        $this->assertFalse(ep_plan_set($p, 'a-level', gmdate('Y-m-d'))['ok'], 'the date must be in a month with an attempt left');
        $this->assertTrue(ep_plan_set($p, 'a-level', gmdate('Y-m-01', strtotime('first day of next month')))['ok']);
        $this->assertTrue(ep_plan_set($p, 'a-level', '')['ok'], 'clearing');
    }
}
