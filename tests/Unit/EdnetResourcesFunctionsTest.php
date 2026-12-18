<?php
/**
 * IQSkool — Unit tests for includes/ednet_resources_functions.php: lesson-plan drafts from StudyMate topics and the
 * generated worksheets. No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class EdnetResourcesFunctionsTest extends TestCase
{
    public function test_a_plan_drafted_from_a_topic_fills_every_section(): void
    {
        $t = sm_subject('middle-school', 'mathematics')['topics'][0];
        $d = en_lp_from_topic('middle-school', 'mathematics', $t['code']);
        $this->assertSame($t['title'], $d['topic']);
        $this->assertSame('middle-school/mathematics/' . $t['code'], $d['source']);
        foreach (EN_LP_SECTIONS as $sec) {
            $this->assertNotSame('', trim($d['body'][$sec]), "$sec is drafted");
            $this->assertLessThanOrEqual(EN_LP_SECTION_MAX, mb_strlen($d['body'][$sec]), "$sec fits the limit");
        }
        $this->assertStringContainsString($t['lesson']['example']['answer'], $d['body']['main'], 'the worked example is in the main activity');
        $this->assertStringContainsString('Exit ticket', $d['body']['assessment']);
        $this->assertNull(en_lp_from_topic('high-school', 'physics', 'anything'), 'no lesson, no draft');
    }

    public function test_every_lesson_topic_has_a_worksheet(): void
    {
        $ws = en_worksheets();
        $live = 0;
        foreach (sm_live_subjects() as $level => $subjects) {
            foreach (array_keys($subjects) as $code) {
                $live += count(array_filter(sm_subject($level, $code)['topics'], 'sm_topic_has_content'));
            }
        }
        $this->assertCount($live, $ws);
        foreach ($ws as $ref => $w) {
            $this->assertNotNull(en_worksheet($ref), $ref);
        }
        $this->assertNull(en_worksheet('../../etc/passwd'));
        $this->assertNull(en_worksheet('middle-school/mathematics/no-such-topic'));
    }
}
