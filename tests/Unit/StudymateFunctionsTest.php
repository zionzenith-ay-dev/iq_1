<?php
/**
 * IQSkool — Unit tests for includes/studymate_functions.php: content files, level mapping and the plan rule.
 * No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class StudymateFunctionsTest extends TestCase
{
    public function test_every_subject_json_is_valid(): void
    {
        $this->assertSame([], sm_validate_content());
    }

    public function test_every_subject_folder_has_a_subject_json(): void
    {
        $missing = [];
        foreach (glob(IQS_ROOT . '/content/studymate/*/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (!is_file("$dir/subject.json")) {
                $missing[] = basename(dirname($dir)) . '/' . basename($dir);
            }
        }
        $this->assertSame([], $missing);
        $this->assertCount(38, glob(IQS_ROOT . '/content/studymate/*/*/subject.json'));
    }

    public function test_at_least_four_full_subjects_with_lessons_and_practice(): void
    {
        $full = [];
        foreach (glob(IQS_ROOT . '/content/studymate/*/*/subject.json') ?: [] as $f) {
            $d = json_decode((string) file_get_contents($f), true);
            if ($d['status'] === 'full') {
                $full[] = $d['level'] . '/' . $d['subject'];
                foreach ($d['topics'] as $t) {
                    $this->assertTrue(sm_topic_has_content($t), $t['code']);
                    $this->assertGreaterThanOrEqual(5, count($t['practice']));
                    $this->assertNotEmpty($t['lesson']['example']['steps']);
                }
            }
        }
        $this->assertGreaterThanOrEqual(4, count($full));
        $this->assertContains('middle-school/mathematics', $full);
        $this->assertContains('elementary/english-language', $full);
    }

    public function test_outline_subjects_have_subscription_information(): void
    {
        foreach (glob(IQS_ROOT . '/content/studymate/*/*/subject.json') ?: [] as $f) {
            $d = json_decode((string) file_get_contents($f), true);
            $this->assertGreaterThan(60, mb_strlen($d['summary']), $f);
            $this->assertGreaterThanOrEqual(3, count($d['outcomes']), $f);
            $this->assertNotEmpty($d['exams'], $f);
            $this->assertGreaterThanOrEqual(5, count($d['topics']), $f);
        }
    }

    public function test_subject_loader_validates_codes(): void
    {
        $this->assertNull(sm_subject('../etc', 'passwd'));
        $this->assertNull(sm_subject('elementary', 'no-such-subject'));
        $this->assertSame('Mathematics', sm_subject('elementary', 'mathematics')['title']);
        [$i, $t] = sm_topic(sm_subject('elementary', 'mathematics'), 'time');
        $this->assertSame(11, $i, 'Time is the fourth Primary 3–4 topic, after the eight Primary 1–2 topics');
        $this->assertSame('Time', $t['title']);
    }

    public function test_class_category_for_age_and_level_lock(): void
    {
        $this->assertSame('elementary', sm_level_for_age(4));
        $this->assertSame('elementary', sm_level_for_age(10));
        $this->assertSame('middle-school', sm_level_for_age(11));
        $this->assertSame('high-school', sm_level_for_age(16));
        $this->assertSame('a-level', sm_level_for_age(19));
        $this->assertNull(sm_level_param('university'));
        $this->assertSame('a-level', sm_level_param('a-level'));
        $teen = ['band' => 'teen', 'studymate_level' => null];
        $this->assertSame('middle-school', sm_learner_level($teen), 'no choice: the band decides');
        $chosen = ['band' => 'teen', 'studymate_level' => 'high-school'];
        $this->assertSame('high-school', sm_learner_level($chosen), 'the category bought with the plan wins');
        $this->assertTrue(sm_level_open($chosen, 'high-school'));
        $this->assertFalse(sm_level_open($chosen, 'middle-school'), 'other categories are locked');
        $this->assertTrue(sm_level_open(null, 'a-level'), 'staff previews have no profile');
    }

    public function test_band_to_level(): void
    {
        $this->assertSame('elementary', sm_level_for_band('little'));
        $this->assertSame('elementary', sm_level_for_band('junior'));
        $this->assertSame('middle-school', sm_level_for_band('teen'));
        $this->assertSame('high-school', sm_level_for_band('senior'));
        $this->assertSame('elementary', sm_level_for_band(null));
    }

    public function test_free_plan_shows_outlines_only(): void
    {
        // PL-079: the Free onboarding plan has the curriculum and subject outlines, but no lessons, practice or quizzes.
        $this->assertFalse(sm_can_open(null, 0));
    }

    public function test_next_step_reads_then_practises(): void
    {
        $s = sm_subject('middle-school', 'basic-science');
        $first = $s['topics'][0]['code'];
        $this->assertNull(sm_next_step($s, [], null), 'PL-079: the Free plan has no activities');
        $paid = ['id' => '2461c84f-ba83-566a-882b-0a9db2d7a100'];   // demo learner on Elite
        try {
            $isPaid = learner_has_tier($paid['id'], 'pro');
        } catch (\Throwable) {
            $isPaid = false;
        }
        if (!$isPaid) {
            $this->markTestIncomplete('needs the demo database (a paid learner)');
        }
        $this->assertSame(['lesson', 0], [sm_next_step($s, [], $paid)['action'], sm_next_step($s, [], $paid)['index']]);
        $read = [$first => ['lesson_done_at' => '2026-11-01 10:00:00', 'mastered_at' => null]];
        $this->assertSame('practice', sm_next_step($s, $read, $paid)['action']);
        $mastered = [$first => ['lesson_done_at' => '2026-11-01 10:00:00', 'mastered_at' => '2026-11-01 10:10:00']];
        $this->assertSame((int) round(100 / count($s['topics'])), sm_subject_pct($s, $mastered));   // 1 topic mastered
    }
    public function test_leitner_boxes(): void
    {
        $this->assertSame([2, 3], sm_srs_next(1, true));
        $this->assertSame([5, 30], sm_srs_next(5, true), 'box 5 is the top');
        $this->assertSame([1, 0], sm_srs_next(4, false, 'practice'), 'a wrong practice answer is due straight away');
        $this->assertSame([1, 1], sm_srs_next(4, false, 'review'), 'a wrong review answer comes back tomorrow');
        $this->assertSame([2, 3], sm_srs_next(0, true), 'a new card answered right starts in box 2');
        $this->assertSame('middle-school/mathematics/ratio#2', sm_item_ref('middle-school', 'mathematics', 'ratio', 2));
    }

    public function test_placement_test_takes_one_question_per_lesson_topic(): void
    {
        $s = sm_subject('middle-school', 'mathematics');
        $items = sm_diagnostic_items($s);
        $live = array_filter($s['topics'], 'sm_topic_has_content');
        $this->assertCount(min(SM_DIAGNOSTIC_MAX, count($live)), $items);
        $this->assertSame(array_values(array_unique(array_column(array_column($items, 'topic'), 'code'))), array_column(array_column($items, 'topic'), 'code'));
        foreach ($items as $it) {
            $this->assertSame($it['topic']['practice'][$it['item_index']], $it['q']);
        }
        $big = sm_subject_raw('elementary', 'mathematics');
        $idx = array_column(sm_diagnostic_items($big), 'topic_index');
        $this->assertCount(SM_DIAGNOSTIC_MAX, $idx);
        $this->assertSame(0, $idx[0]);
        $this->assertGreaterThan(count($big['topics']) * 3 / 4, end($idx), 'a long subject is sampled across all its topics, not just the first ones');
        $outline = ['level' => 'a-level', 'topics' => [['code' => 'x', 'title' => 'X', 'summary' => 'Outline only']]];
        $this->assertSame([], sm_diagnostic_items($outline), 'no lessons, no placement test');
    }

    public function test_roadmap_step_state_follows_progress(): void
    {
        $lesson = ['kind' => 'lesson', 'topic_code' => 'a', 'status' => 'todo'];
        $practice = ['kind' => 'practice', 'topic_code' => 'a', 'status' => 'todo'];
        $this->assertSame('todo', sm_step_state($lesson, []));
        $read = ['a' => ['lesson_done_at' => '2026-11-19 10:00:00', 'mastered_at' => null]];
        $this->assertSame('done', sm_step_state($lesson, $read));
        $this->assertSame('todo', sm_step_state($practice, $read));
        $this->assertSame('done', sm_step_state($practice, ['a' => ['lesson_done_at' => null, 'mastered_at' => '2026-11-19 10:00:00']]));
        $this->assertSame('skipped', sm_step_state(['status' => 'skipped'] + $practice, []));
    }

    public function test_elementary_class_groups(): void
    {
        $this->assertSame(['p1-2', 'p3-4', 'p5-6'], sm_stages('elementary'));
        $this->assertSame([], sm_stages('middle-school'), 'only Elementary has class groups');
        $this->assertSame('p1-2', sm_stage_for_age(6));
        $this->assertSame('p3-4', sm_stage_for_age(8));
        $this->assertSame('p5-6', sm_stage_for_age(11));
        $this->assertNull(sm_stage_param('elementary', 'p7-8'));
        $this->assertNull(sm_stage_param('high-school', 'p1-2'));
        foreach (array_map(fn ($f) => basename(dirname($f)), glob(IQS_ROOT . '/content/studymate/elementary/*/subject.json')) as $code) {
            $s = sm_subject_raw('elementary', $code);
            $groups = array_keys(sm_topics_by_stage($s));
            $this->assertSame(['p1-2', 'p3-4', 'p5-6'], $groups, "$code covers every class group, youngest first");
            foreach (sm_topics_by_stage($s) as $group) {
                $this->assertGreaterThanOrEqual(3, count($group), "$code has at least 3 topics per class group");
            }
        }
        $s = sm_subject_raw('elementary', 'mathematics');
        $firsts = array_keys(array_filter(array_keys($s['topics']), fn ($i) => sm_first_of_stage($s, $i)));
        $this->assertCount(3, $firsts, 'one first topic per class group');
        $p34 = array_key_first(sm_topics_by_stage($s)['p3-4']);
        $this->assertFalse(sm_can_open(null, $p34, $s), 'PL-079: no Free taster topics any more (outlines only)');
        $this->assertFalse(sm_first_of_stage(sm_subject_raw('middle-school', 'mathematics'), 0), 'no class groups outside Elementary');
    }

    public function test_gap_check_tests_the_group_and_earlier_groups_only(): void
    {
        $s = sm_subject_raw('elementary', 'mathematics');
        $count = fn (array $items): array => array_count_values(array_map(fn ($it) => $it['topic']['stage'], $items));
        $this->assertSame(['p1-2' => count(sm_topics_by_stage($s)['p1-2'])], $count(sm_diagnostic_items($s, 'p1-2')), 'the youngest group checks all its own topics');
        $c = $count(sm_diagnostic_items($s, 'p5-6'));
        $this->assertLessThanOrEqual(SM_GAP_EARLIER, $c['p1-2']);
        $this->assertLessThanOrEqual(SM_GAP_EARLIER, $c['p3-4']);
        $this->assertSame(count(sm_topics_by_stage($s)['p5-6']), $c['p5-6'], 'every topic of the chosen group is tested');
        $this->assertArrayNotHasKey('p5-6', $count(sm_diagnostic_items($s, 'p3-4')));
    }

    public function test_live_subjects_are_those_with_lessons(): void
    {
        $live = sm_live_subjects();
        $this->assertArrayHasKey('mathematics', $live['elementary']);
        $this->assertArrayHasKey('basic-science', $live['middle-school']);
        $this->assertArrayHasKey('mathematics', $live['high-school']);
        $this->assertArrayHasKey('geography', $live['high-school'], 'every High School subject now has lessons');
        $this->assertArrayHasKey('physics', $live['a-level'], 'every A-Level subject now has lessons');
        foreach (glob(IQS_ROOT . '/content/studymate/*/*/subject.json') ?: [] as $f) {
            $this->assertSame('full', json_decode((string) file_get_contents($f), true)['status'], "$f has lessons and practice");
        }
    }

    public function test_practice_is_split_into_rounds_of_five(): void
    {
        $q = fn (int $i): array => ['q' => "Q$i", 'options' => ['a', 'b'], 'answer' => 0, 'hint' => '', 'explain' => ''];
        $topic = ['lesson' => [], 'practice' => array_map($q, range(0, 14))];
        $this->assertSame(3, sm_practice_rounds($topic));
        $this->assertSame([5, 6, 7, 8, 9], array_keys(sm_round_items($topic, 2)), 'a round keeps the item indexes (spaced review uses them)');
        $this->assertSame([10, 11, 12, 13, 14], array_keys(sm_round_items($topic, 9)), 'a round past the end is the last round');
        $this->assertSame(1, sm_practice_rounds(['practice' => array_map($q, range(0, 4))]));
    }

    public function test_quiz_needs_eight_to_ten_questions(): void
    {
        $q = fn (int $i): array => ['q' => "Q$i", 'options' => ['a', 'b'], 'answer' => 0, 'hint' => '', 'explain' => ''];
        $topic = ['lesson' => [], 'practice' => array_map($q, range(0, 4))];
        $this->assertFalse(sm_topic_has_quiz($topic));
        $this->assertFalse(sm_topic_has_quiz($topic + ['quiz' => array_map($q, range(20, 26))]));
        $this->assertTrue(sm_topic_has_quiz($topic + ['quiz' => array_map($q, range(20, 27))]));
    }

    public function test_quiz_questions_never_repeat_practice_questions(): void
    {
        foreach (glob(IQS_ROOT . '/content/studymate/*/*/subject.json') ?: [] as $f) {
            foreach (json_decode((string) file_get_contents($f), true)['topics'] as $t) {
                if (!isset($t['quiz'])) {
                    continue;
                }
                $this->assertGreaterThanOrEqual(8, count($t['quiz']), "$f {$t['code']}");
                $this->assertSame([], array_intersect(array_column($t['quiz'], 'q'), array_column($t['practice'], 'q')), "$f {$t['code']}");
            }
        }
    }
}
