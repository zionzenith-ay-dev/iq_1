<?php
/**
 * IQSkool — Unit tests for includes/content_functions.php: lesson text parsing, lab settings and answer checks, and
 * (with a database) the two-person review, publishing into StudyMate topics, and skill-graph cycle detection.
 * Uses throwaway rows it removes afterwards. Step 1.1 · docs/content-guide.md
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ContentFunctionsTest extends TestCase
{
    public function test_lesson_text_round_trip(): void
    {
        $text = "Fractions name parts of a whole.\n\n## Halves\nTwo equal parts.\nEach is one half.\n\nHalves of shapes.\n\n## Quarters\nFour equal parts.";
        $b = cnt_parse_lesson($text, 'Short version');
        $this->assertSame('Fractions name parts of a whole.', $b['intro']);
        $this->assertSame(['Halves', 'Quarters'], array_column($b['sections'], 'heading'));
        $this->assertSame(['Two equal parts. Each is one half.', 'Halves of shapes.'], $b['sections'][0]['body']);
        $this->assertSame('Short version', $b['low_data']);
        $this->assertSame($b['sections'], cnt_parse_lesson(cnt_lesson_text($b))['sections'], 'editing keeps the structure');
    }

    public function test_lab_settings_and_checks(): void
    {
        $this->assertSame(['parts' => 4, 'target_num' => 3, 'target_den' => 4], cnt_lab_config('fraction_bars', ['parts' => 5, 'target_num' => 3, 'target_den' => 4]), 'unreachable targets fix the parts');
        $this->assertSame(['min' => -10, 'max' => 10, 'target' => 3], cnt_lab_config('number_line', ['min' => 5, 'max' => 1, 'target' => 3, 'evil' => 1]), 'unknown keys dropped, bad range reset');
        $frac = ['engine' => 'fraction_bars', 'config' => ['parts' => 8, 'target_num' => 3, 'target_den' => 4]];
        $this->assertTrue(cnt_lab_check($frac, ['cells' => ['0', '1', '2', '3', '4', '5']]));
        $this->assertFalse(cnt_lab_check($frac, ['cells' => ['0', '1', '2', '2', '9']]), 'duplicates and out-of-range cells don’t count');
        $this->assertTrue(cnt_lab_check(['engine' => 'graph_plot', 'config' => ['m' => 2, 'c' => 1, 'range' => 10]], ['answer' => '5']));
        $this->assertTrue(cnt_lab_check(['engine' => 'circuit', 'config' => ['cells' => 2, 'bulbs' => 2, 'series' => 1]], ['answer' => '1,5']), 'decimal comma accepted');
        $this->assertTrue(cnt_lab_check(['engine' => 'circuit', 'config' => ['cells' => 2, 'bulbs' => 2, 'series' => 0]], ['answer' => '3']));
        $this->assertFalse(cnt_lab_check(['engine' => 'balance', 'config' => ['left' => 12]], ['answer' => 'twelve']));
        $this->assertNull(cnt_split_subject('../etc'));
    }

    public function test_review_publish_and_overlay(): void
    {
        if (!db_available() || sm_subject_raw('middle-school', 'basic-science') === null) {
            $this->markTestSkipped('database and content not available');
        }
        $a = ['id' => uuid7(), 'name' => 'Author A'];
        $b = ['id' => uuid7(), 'name' => 'Author B'];
        $raw = sm_subject_raw('middle-school', 'basic-science');
        $topic = $raw['topics'][count($raw['topics']) - 1]['code'];
        $existing = db_one("SELECT id FROM cnt_lessons WHERE level_code = 'middle-school' AND subject_code = 'basic-science' AND topic_code = ?", [$topic]);
        if ($existing !== null) {
            $this->markTestSkipped('topic already has a studio lesson');
        }
        $ids = [];
        try {
            $bad = cnt_lesson_save($a, ['subject' => 'middle-school/basic-science', 'topic' => $topic, 'title' => 'x', 'text' => 'short']);
            $this->assertSame(['title', 'text'], array_keys($bad['errors']));
            $r = cnt_lesson_save($a, ['subject' => 'middle-school/basic-science', 'topic' => $topic, 'title' => 'Unit test lesson', 'text' => "An introduction sentence.\n\n## Part one\nSome text."]);
            $this->assertTrue($r['ok']);
            $ids['lesson'] = $r['id'];
            $this->assertFalse(cnt_submit($b, 'lesson', $r['id']), 'only the author submits');
            $this->assertTrue(cnt_submit($a, 'lesson', $r['id']));
            $this->assertFalse(cnt_review($a, 'lesson', $r['id'], 'approve')['ok'], 'two-person rule');
            $this->assertFalse(cnt_review($b, 'lesson', $r['id'], 'changes', '')['ok'], 'changes need a note');
            $this->assertTrue(cnt_review($b, 'lesson', $r['id'], 'approve')['ok']);
            $item = cnt_item_save($a, ['subject' => 'middle-school/basic-science', 'topic' => $topic, 'q' => 'Unit test question?', 'options' => ['Yes', 'No', ''], 'answer' => 0, 'hint' => 'Think', 'explain' => 'Because yes.']);
            $this->assertTrue($item['ok']);
            $ids['item'] = $item['id'];
            cnt_submit($a, 'item', $item['id']);
            cnt_review($b, 'item', $item['id'], 'approve');
            $merged = cnt_overlay_subject($raw);
            [, $t] = sm_topic($merged, $topic);
            $this->assertSame('An introduction sentence.', $t['lesson']['intro'], 'the published lesson reaches learners');
            $this->assertSame('Unit test question?', end($t['practice'])['q']);
            $this->assertTrue(sm_topic_has_content($t));
            cnt_lesson_save($a, ['title' => 'Unit test lesson v2', 'text' => "A changed introduction.\n\n## Part one\nMore."], $r['id']);
            [, $t2] = sm_topic(cnt_overlay_subject($raw), $topic);
            $this->assertSame('An introduction sentence.', $t2['lesson']['intro'], 'a new draft doesn’t change what learners see');
        } finally {
            if (isset($ids['lesson'])) {
                db_exec('DELETE FROM cnt_lessons WHERE id = ?', [$ids['lesson']]);
            }
            if (isset($ids['item'])) {
                db_exec('DELETE FROM cnt_items WHERE id = ?', [$ids['item']]);
            }
        }
    }

    public function test_skill_graph_refuses_cycles(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $u = ['id' => uuid7()];
        $sub = 'middle-school/basic-science';
        $codes = ['UNIT.A' . random_int(100, 999), 'UNIT.B' . random_int(100, 999), 'UNIT.C' . random_int(100, 999)];
        $ids = [];
        try {
            foreach ($codes as $c) {
                $r = cnt_skill_save($u, ['subject' => $sub, 'code' => $c, 'title' => "Skill $c"]);
                $this->assertTrue($r['ok']);
                $ids[] = $r['id'];
            }
            $this->assertFalse(cnt_skill_save($u, ['subject' => $sub, 'code' => $codes[0], 'title' => 'Again'])['ok'], 'codes are unique in a subject');
            $this->assertNull(cnt_skill_link($u, $ids[1], $ids[0]));   // B needs A
            $this->assertNull(cnt_skill_link($u, $ids[2], $ids[1]));   // C needs B
            $this->assertNotNull(cnt_skill_link($u, $ids[0], $ids[2]), 'A needs C would be a circle');
            $this->assertNotNull(cnt_skill_link($u, $ids[0], $ids[0]));
            $this->assertTrue(cnt_skill_unlink($u, $ids[2], $codes[1]));
        } finally {
            foreach ($ids as $id) {
                db_exec('DELETE FROM cur_skills WHERE id = ?', [$id]);
            }
        }
    }
}
