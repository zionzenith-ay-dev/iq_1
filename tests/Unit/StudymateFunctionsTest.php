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
        $this->assertSame(5, $i);
        $this->assertSame('Time', $t['title']);
    }

    public function test_band_to_level(): void
    {
        $this->assertSame('elementary', sm_level_for_band('little'));
        $this->assertSame('elementary', sm_level_for_band('junior'));
        $this->assertSame('middle-school', sm_level_for_band('teen'));
        $this->assertSame('high-school', sm_level_for_band('senior'));
        $this->assertSame('elementary', sm_level_for_band(null));
    }

    public function test_first_topic_is_open_on_every_plan(): void
    {
        $this->assertTrue(sm_can_open(null, 0));
    }

    public function test_next_step_reads_then_practises(): void
    {
        $s = sm_subject('middle-school', 'basic-science');
        $first = $s['topics'][0]['code'];
        $this->assertSame(['lesson', 0], [sm_next_step($s, [], null)['action'], sm_next_step($s, [], null)['index']]);
        $read = [$first => ['lesson_done_at' => '2026-11-01 10:00:00', 'mastered_at' => null]];
        $this->assertSame('practice', sm_next_step($s, $read, null)['action']);
        $mastered = [$first => ['lesson_done_at' => '2026-11-01 10:00:00', 'mastered_at' => '2026-11-01 10:10:00']];
        $this->assertSame(14, sm_subject_pct($s, $mastered));   // 1 of 7 topics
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
        $this->assertSame([], sm_diagnostic_items(sm_subject('high-school', 'geography') ?? ['topics' => []]), 'no lessons, no placement test');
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

    public function test_live_subjects_are_those_with_lessons(): void
    {
        $live = sm_live_subjects();
        $this->assertArrayHasKey('mathematics', $live['elementary']);
        $this->assertArrayHasKey('basic-science', $live['middle-school']);
        $this->assertArrayHasKey('mathematics', $live['high-school']);
        $this->assertArrayNotHasKey('geography', $live['high-school'], 'subjects with only described topics are not live');
        $this->assertArrayNotHasKey('a-level', $live, 'no A-Level subject has lessons yet');
    }
}
