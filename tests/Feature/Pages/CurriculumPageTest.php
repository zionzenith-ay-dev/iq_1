<?php
/**
 * IQSkool — Feature test for /curriculum (PL-081): StudyMate subjects term by term for a chosen class, the MindGames
 * level paths (Chess 7 + 5, Scrabble® with its trademark line, IQ Ninja; the Olympiad is not a curriculum), and the
 * footer link right after Q-fit Academy.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class CurriculumPageTest extends PageTestCase
{
    public function test_studymate_subject_term_by_term(): void
    {
        $html = $this->assertHtmlPage($this->page('/curriculum', ['class' => 'elementary:p3-4', 'subject' => 'mathematics']), 200, self::copy('curriculum.meta.title'));
        $this->assertStringContainsString('aria-current="true">Primary 3–4</a>', $html);
        $this->assertSame(3, substr_count($html, 'class="cur-term cur-term--'), 'three terms');
        $this->assertStringContainsString('Addition and subtraction', $html);
        $this->assertStringNotContainsString('Counting and numbers to 100', $html, 'Primary 1–2 topics are not shown for Primary 3–4');
        $jss = $this->page('/curriculum', ['class' => 'middle-school', 'subject' => 'french'])['html'];
        $this->assertStringContainsString(self::copy('curriculum.scope_note'), $jss);
        $this->assertStringContainsString('aria-current="true">French</a>', $jss);
    }

    public function test_mindgames_curricula(): void
    {
        $chess = $this->page('/curriculum', ['tab' => 'mindgames', 'game' => 'chess'])['html'];
        $this->assertSame(12, substr_count($chess, 'class="cur-level"'), '7 professional + 5 extreme levels');
        $this->assertStringContainsString(self::copy('curriculum.olympiad_note'), $chess);
        $scr = $this->page('/curriculum', ['tab' => 'mindgames', 'game' => 'scrabble'])['html'];
        $this->assertStringContainsString(e(self::copy('curriculum.scrabble_tm')), $scr);
        $ninja = $this->page('/curriculum', ['tab' => 'mindgames', 'game' => 'iq-ninja'])['html'];
        $this->assertStringContainsString('Black belt', $ninja);
    }

    public function test_footer_link_after_qfit_and_public_url(): void
    {
        $html = $this->page('/')['html'];
        $footer = substr($html, (int) strpos($html, '<footer'));
        $q = strpos($footer, 'href="/q-fit-academy"');
        $c = strpos($footer, 'href="/curriculum"');
        $this->assertNotFalse($c);
        $this->assertGreaterThan($q, $c, 'Curriculum comes right after Q-fit Academy');
        $this->assertContains('/curriculum', site_public_urls());
    }
}
