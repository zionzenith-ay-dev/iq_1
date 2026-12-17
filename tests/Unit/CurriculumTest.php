<?php
/**
 * IQSkool — Unit tests for the Curriculum page and manager (PL-081): classes, term placement from the subject diary,
 * staff moving and hiding topics (cur_topic_settings) as learners see it through sm_subject(), switching a subject off,
 * and the MindGames curricula (Chess 7 + 5 levels, Scrabble®, IQ Ninja; no Olympiad).
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CurriculumTest extends TestCase
{
    private const STAFF = ['id' => '00000000-0000-0000-0000-0000000000c1'];

    protected function tearDown(): void
    {
        if (db_available()) {
            db_exec("DELETE FROM cur_topic_settings WHERE level_code = 'middle-school' AND subject_code = 'mathematics'");
            db_exec("UPDATE cur_subjects SET active = 1 WHERE level_code = 'middle-school' AND code = 'french'");
            cur_topic_settings_all(true);
        }
    }

    public function test_classes_cover_every_category_and_elementary_groups(): void
    {
        $this->assertSame(['elementary:p1-2', 'elementary:p3-4', 'elementary:p5-6', 'middle-school', 'high-school', 'a-level'], array_keys(curriculum_classes()));
        $this->assertSame('Primary 3–4', curriculum_classes()['elementary:p3-4']['label']);
    }

    public function test_terms_follow_the_subject_diary(): void
    {
        $v = curriculum_subject_terms('elementary', 'mathematics', 'p3-4');
        $this->assertSame([1, 2, 3], array_keys($v['terms']));
        $this->assertSame(8, $v['count'], 'Primary 3–4 Mathematics has 8 topics');
        $this->assertSame('addition-and-subtraction', $v['terms'][1][0]['code']);
        $this->assertNull(curriculum_subject_terms('elementary', 'no-such-subject', null));
    }

    public function test_staff_can_move_and_hide_topics_for_learners(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('needs the database');
        }
        $before = curriculum_subject_terms('middle-school', 'mathematics', null);
        $first = $before['terms'][1][0]['code'];
        $second = $before['terms'][1][1]['code'];
        $this->assertTrue(cur_topics_save(self::STAFF, 'middle-school', 'mathematics', [$first => '3'], [$second]));
        $admin = array_column(cur_admin_topics('middle-school', 'mathematics', null)['topics'], null, 'code');
        $this->assertSame(3, $admin[$first]['term']);
        $this->assertTrue($admin[$second]['hidden']);
        // A fresh read of the subject (sm_subject caches per request) as the learner and the public page see it.
        $s = cur_apply_settings(cnt_overlay_subject(sm_subject_raw('middle-school', 'mathematics')));
        $terms = [];
        foreach (sm_diary($s, null) as $term => $weeks) {
            foreach ($weeks as $w) {
                if ($w['kind'] === 'topic') {
                    $terms[$w['topic']['code']] = $term;
                }
            }
        }
        $this->assertSame(3, $terms[$first], 'moved to term 3');
        $this->assertArrayNotHasKey($second, $terms, 'hidden from learners');
        $this->assertCount($before['count'] - 1, $terms);
        // Back to "as reviewed": no row is kept.
        cur_topics_save(self::STAFF, 'middle-school', 'mathematics', [], []);
        $this->assertNull(db_one("SELECT 1 AS x FROM cur_topic_settings WHERE level_code = 'middle-school' AND subject_code = 'mathematics'"));
    }

    public function test_subject_switch_off_hides_it(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('needs the database');
        }
        $this->assertTrue(cur_subject_set_active(self::STAFF, 'middle-school', 'french', false));
        $this->assertNotContains('french', array_column(sm_subjects('middle-school'), 'code'));
        $this->assertContains('french', array_column(cur_admin_subjects('middle-school'), 'code'), 'the manager still lists it');
        cur_subject_set_active(self::STAFF, 'middle-school', 'french', true);
        $this->assertContains('french', array_column(sm_subjects('middle-school'), 'code'));
    }

    public function test_mindgames_curricula(): void
    {
        $chess = curriculum_mindgame('chess');
        $this->assertSame(['professional', 'extreme'], array_column($chess['tracks'], 'code'));
        $this->assertCount(7, $chess['tracks'][0]['levels'], '7 professional levels');
        $this->assertCount(5, $chess['tracks'][1]['levels'], '5 extreme levels');
        $this->assertTrue(curriculum_mindgame('scrabble')['licensed']);
        $this->assertCount(7, curriculum_mindgame('iq-ninja')['tracks'][0]['levels'], 'white to black belt');
        $this->assertNull(curriculum_mindgame('olympiad'), 'the Olympiad is a competition, not a curriculum');
        foreach (CUR_MG_GAMES as $g) {
            $copy = json_encode([curriculum_mindgame($g)['summary'], curriculum_mindgame($g)['tracks']], JSON_UNESCAPED_UNICODE);
            $this->assertStringNotContainsStringIgnoringCase('scrabble', (string) $copy, 'the licensed name lives only in lang/en/curriculum.php');
            foreach (curriculum_mindgame($g)['tracks'] as $tr) {
                foreach ($tr['levels'] as $lv) {
                    $this->assertNotEmpty($lv['topics'], "$g {$lv['code']} has topics");
                    $this->assertNotEmpty($lv['outcome']);
                }
            }
        }
    }
}
