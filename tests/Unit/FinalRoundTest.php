<?php
/**
 * IQSkool — Unit tests for the StudyMate Final Round (PL-080): a term's topics come from the subject diary, two
 * questions per topic with different questions on attempt 2, it opens only once every lesson of the term is read,
 * and a learner gets at most two attempts. Uses the demo seed (Tolu, Elite) in Tolu's own class category.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class FinalRoundTest extends TestCase
{
    private const TOLU = '2461c84f-ba83-566a-882b-0a9db2d7a100';
    private array $profile = [];
    private array $added = [];
    private string $level = '';
    private string $subject = '';

    protected function setUp(): void
    {
        if (!db_available() || ($p = db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [self::TOLU])) === null) {
            $this->markTestSkipped('needs the database with the demo seed');
        }
        $this->profile = $p;
        $this->level = sm_learner_level($p);   // the learner's own class category (the only one they can open)
        $full = array_values(array_filter(sm_subjects($this->level), fn ($x) => $x['status'] === 'full'));
        if ($full === [] || sm_stage_for($p, $this->level) !== null) {
            $this->markTestSkipped('needs a non-Elementary category with full subjects');
        }
        $this->subject = $full[0]['code'];
        db_exec('DELETE FROM sm_final_rounds WHERE learner_id = ?', [self::TOLU]);
    }

    protected function tearDown(): void
    {
        if ($this->profile === []) {
            return;
        }
        db_exec('DELETE FROM sm_final_rounds WHERE learner_id = ?', [self::TOLU]);
        foreach ($this->added as $code) {
            db_exec('DELETE FROM sm_topic_progress WHERE learner_id = ? AND level_code = ? AND subject_code = ? AND topic_code = ?', [self::TOLU, $this->level, $this->subject, $code]);
        }
    }

    public function testTermItemsDifferBetweenAttempts(): void
    {
        $s = sm_subject($this->level, $this->subject);
        $topics = sm_final_topics($s, null, 1);
        $this->assertNotEmpty($topics);
        $a1 = sm_final_items($topics, 1);
        $a2 = sm_final_items($topics, 2);
        $this->assertCount(count($topics) * SM_FINAL_PER_TOPIC, $a1);
        $this->assertNotSame(array_column(array_column($a1, 'q'), 'q'), array_column(array_column($a2, 'q'), 'q'));
        $all = array_merge(...array_map(fn ($n) => array_keys(sm_final_topics($s, null, $n)), [1, 2, 3]));
        $this->assertSame(count($all), count(array_unique($all)), 'each topic is in one term only');
    }

    public function testOpensAfterLessonsAndAllowsTwoAttempts(): void
    {
        $s = sm_subject($this->level, $this->subject);
        $topics = sm_final_topics($s, null, 2);
        $progress = sm_progress(self::TOLU, $this->level, $this->subject);
        $unread = array_filter($topics, fn ($t) => ($progress[$t['code']]['lesson_done_at'] ?? null) === null);
        if ($unread === []) {
            $this->markTestSkipped('term 2 is already fully read in the demo data');
        }
        $this->assertFalse(sm_final_submit($this->profile, $this->level, $this->subject, 2, [])['ok'], 'closed until every lesson is read');
        foreach ($unread as $t) {
            if (!isset($progress[$t['code']])) {
                $this->added[] = $t['code'];
            }
            db_exec('INSERT INTO sm_topic_progress (learner_id, org_id, level_code, subject_code, topic_code, lesson_done_at) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP(3))
                     ON DUPLICATE KEY UPDATE lesson_done_at = COALESCE(lesson_done_at, CURRENT_TIMESTAMP(3))', [self::TOLU, $this->profile['org_id'], $this->level, $this->subject, $t['code']]);
        }
        $this->assertTrue(sm_final_status($this->profile, $this->level, $s, 2)['open']);

        $this->assertFalse(sm_final_submit($this->profile, $this->level, $this->subject, 2, [0 => 1])['ok'], 'every question must be answered');
        $wrong = [];
        foreach (sm_final_items($topics, 1) as $n => $it) {
            $wrong[$n] = ((int) $it['q']['answer'] + 1) % count($it['q']['options']);
        }
        $r1 = sm_final_submit($this->profile, $this->level, $this->subject, 2, $wrong);
        $this->assertTrue($r1['ok']);
        $this->assertSame(0, $r1['pct']);
        $this->assertFalse($r1['passed']);

        $right = array_map(fn ($it) => (int) $it['q']['answer'], sm_final_items($topics, 2));
        $r2 = sm_final_submit($this->profile, $this->level, $this->subject, 2, $right);
        $this->assertTrue($r2['passed']);
        $this->assertSame(2, $r2['attempt']);

        $st = sm_final_status($this->profile, $this->level, $s, 2);
        $this->assertTrue($st['passed']);
        $this->assertSame(0, $st['left']);
        $this->assertSame(100, $st['best']);
        $this->assertFalse(sm_final_submit($this->profile, $this->level, $this->subject, 2, $right)['ok'], 'no third attempt');
    }
}
