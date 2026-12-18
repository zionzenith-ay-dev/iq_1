<?php
/** IQSkool — Unit tests for the StudyMate subject diary (PL-071): three terms, strict lesson order (PL-072), topics in order, revision and test weeks, class groups and overrides. No database needed. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SubjectDiaryTest extends TestCase
{
    private function subject(int $n, ?array $stages = null): array
    {
        $topics = [];
        for ($i = 0; $i < $n; $i++) {
            $topics[] = ['code' => "t$i", 'title' => "Topic $i"] + ($stages ? ['stage' => $stages[$i]] : []);
        }
        return ['topics' => $topics];
    }

    public function test_topics_are_spread_over_three_terms_in_order_with_revision_and_test_weeks(): void
    {
        $d = sm_diary($this->subject(25));
        $this->assertSame([1, 2, 3], array_keys($d));
        $topicWeeks = fn (array $weeks) => array_values(array_filter($weeks, fn ($w) => $w['kind'] === 'topic'));
        $this->assertCount(9, $topicWeeks($d[1]));   // 25 = 9 + 8 + 8
        $this->assertCount(8, $topicWeeks($d[2]));
        $this->assertCount(8, $topicWeeks($d[3]));
        $order = [];
        foreach ($d as $weeks) {
            $this->assertSame('revision', $weeks[count($weeks) - 2]['kind']);
            $this->assertSame('test', $weeks[count($weeks) - 1]['kind']);
            $this->assertSame(range(1, count($weeks)), array_column($weeks, 'week'));
            $order = array_merge($order, array_column($topicWeeks($weeks), 'index'));
        }
        $this->assertSame(range(0, 24), $order);
    }

    public function test_class_groups_get_their_own_diary(): void
    {
        $s = $this->subject(6, ['p1-2', 'p1-2', 'p1-2', 'p3-4', 'p3-4', 'p3-4']);
        $d = sm_diary($s, 'p3-4');
        $this->assertSame(3, $d[1][0]['index']);
        $this->assertSame(['term' => 2, 'week' => 1, 'stage' => 'p3-4'], array_intersect_key(sm_diary_position($s, 4), array_flip(['term', 'week', 'stage'])));
        $pos = sm_diary_position($s, 4);
        $this->assertSame(3, $pos['prev']['index']);
        $this->assertSame(5, $pos['next']['index']);
        $this->assertNull(sm_diary_position($s, 3)['prev']);   // the first week of a class group has no earlier lesson
    }

    public function test_a_subject_can_set_its_own_split(): void
    {
        $s = $this->subject(5) + ['diary' => ['terms' => [['t0', 't2'], ['t1'], ['t3', 'missing']]]];
        $d = sm_diary($s);
        $idx = fn (int $term) => array_column(array_filter($d[$term], fn ($w) => $w['kind'] === 'topic'), 'index');
        $this->assertSame([0, 2], $idx(1));
        $this->assertSame([1], $idx(2));
        $this->assertSame([3, 4], $idx(3));   // t4 was left out, so it goes at the end of term 3
    }

    public function test_every_real_subject_has_a_full_diary(): void
    {
        foreach (glob(IQS_ROOT . '/content/studymate/*/*/subject.json') ?: [] as $f) {
            [$level, $subject] = array_slice(explode('/', $f), -3, 2);
            $s = sm_subject($level, $subject);
            $this->assertNotNull($s, "$level/$subject");
            $stages = sm_stages($level) ?: [null];
            $count = 0;
            foreach ($stages as $stage) {
                foreach (sm_diary($s, $stage) as $weeks) {
                    $count += count(array_filter($weeks, fn ($w) => $w['kind'] === 'topic'));
                }
            }
            $this->assertSame(count($s['topics']), $count, "$level/$subject: every topic is in the diary once");
        }
    }

    public function test_lessons_open_strictly_in_diary_order(): void
    {
        $s = $this->subject(5);
        foreach ($s['topics'] as $i => $t) {
            $s['topics'][$i] += ['lesson' => ['intro' => 'x'], 'practice' => [['q' => 'x']]];
        }
        $s['topics'][1] = ['code' => 't1', 'title' => 'Topic 1'];   // no content yet: it never blocks the lessons after it
        $read = fn (array $codes) => array_fill_keys($codes, ['lesson_done_at' => '2026-12-16 09:00:00']);
        $this->assertTrue(sm_order_ok($s, 0, []), 'the first lesson is always open');
        $this->assertFalse(sm_order_ok($s, 2, []));
        $this->assertSame(0, sm_order_blocker($s, 2, [])['index']);
        $this->assertSame(['term' => 1, 'week' => 1], array_intersect_key(sm_order_blocker($s, 4, []), ['term' => 0, 'week' => 0]));
        $this->assertTrue(sm_order_ok($s, 2, $read(['t0'])), 'topic 1 has no content, so topic 2 follows topic 0');
        $this->assertFalse(sm_order_ok($s, 3, $read(['t0'])));
        $this->assertTrue(sm_order_ok($s, 4, $read(['t0', 't2', 't3'])));
        $this->assertSame('t2', sm_order_blocker($s, 4, $read(['t0', 't3']))['topic']['code'], 'reading ahead does not skip an unread lesson');
    }
}
