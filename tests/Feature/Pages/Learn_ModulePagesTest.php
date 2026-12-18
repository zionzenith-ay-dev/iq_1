<?php
/**
 * IQSkool — PL-086 module pages: ExamPrep, eTutoring and MindGames share one header band each; the ExamPrep Overview
 * page (key concepts, formulas, subtopics, practicals, key points, tips), sample questions (IQSkool practice items, not
 * past papers), performance figures (own, anonymous platform totals from EP_PLATFORM_MIN sittings, last real exam only
 * with a cited source), the 1st/2nd/3rd term mock choice, lesson colour boxes and lesson media, and the larger Yoruba,
 * Hausa and Igbo Sqrabble word lists. Renders the real public exam page (tests/Support/PageClient.php). Step 2.1
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Learn_ModulePagesTest extends PageTestCase
{
    private static function src(string $file): string
    {
        return (string) file_get_contents(dirname(__DIR__, 3) . '/' . $file);
    }

    public function test_module_pages_use_their_header_band(): void
    {
        $uses = [
            'ep-head' => ['public/learn/examprep/index.php', 'public/learn/examprep/overview.php', 'public/learn/examprep/mocks.php', 'public/learn/examprep/report.php'],
            'etutor-head' => ['public/learn/etutoring.php', 'public/learn/studymate/tutor-subjects.php', 'public/parent/etutoring.php',
                              'public/teach/etutor/index.php', 'public/teach/etutor/classroom.php', 'public/teach/etutor/lesson.php'],
            'mg-head' => ['public/play/index.php', 'public/play/chess/index.php', 'public/play/wordduel.php', 'public/play/ninja.php',
                          'public/play/leagues.php', 'public/play/tournaments.php', 'public/play/lab.php'],
        ];
        foreach ($uses as $partial => $files) {
            $this->assertStringContainsString("view('partials/mod-head'", self::src("templates/partials/$partial.php"), "$partial builds on mod-head");
            foreach ($files as $f) {
                $this->assertStringContainsString("view('partials/$partial'", self::src($f), "$f shows the $partial band");
            }
        }
        $ep = self::src('templates/partials/ep-head.php');
        foreach (['/learn/examprep', '/learn/examprep/overview', '/learn/examprep/mocks'] as $href) {
            $this->assertStringContainsString("'$href", $ep);
        }
    }

    public function test_overview_sits_under_examprep_in_the_sidebar(): void
    {
        $cfg = json_decode(self::src('config/dashboards.json'), true);
        $paths = [];
        foreach ($cfg['roles']['learner']['groups'] as $g) {
            foreach ($g['items'] as $it) {
                $paths[$it['path']] = $it['parent'] ?? null;
            }
        }
        $this->assertArrayHasKey('/learn/examprep/overview', $paths);
        $this->assertStringContainsString("dashboard_page('/learn/examprep/overview'", self::src('public/learn/examprep/overview.php'));
    }

    public function test_overview_brings_one_subject_together(): void
    {
        $exam = examprep_exam('waec-wassce');
        $this->assertNotNull($exam);
        $ov = ep_overview($exam, 'physics');
        $this->assertNotNull($ov);
        $this->assertNotEmpty($ov['topics'], 'subtopics come from the lessons');
        $this->assertNotEmpty($ov['formulas'], 'curated formula sheet');
        $this->assertNotEmpty($ov['practicals'], 'physics has practicals');
        foreach ($ov['practicals'] as $p) {
            $this->assertNotSame('', (string) $p['title']);
            $this->assertNotEmpty($p['steps']);
        }
        foreach ($ov['formulas'] as $f) {
            $this->assertNotSame('', trim((string) $f['formula']));
        }
    }

    public function test_sample_questions_are_valid_and_stable(): void
    {
        $a = ep_samples('high-school', 'physics');
        $this->assertNotEmpty($a);
        $this->assertLessThanOrEqual(6, count($a));
        $this->assertSame($a, ep_samples('high-school', 'physics'), 'the same questions on every visit');
        foreach ($a as $q) {
            $this->assertArrayHasKey($q['answer'], $q['options'], 'the answer is one of the options');
            $this->assertGreaterThanOrEqual(2, count($q['options']));
        }
        $this->assertCount(2, ep_samples('high-school', 'mathematics', 2));
        $this->assertSame([], ep_samples('high-school', 'no-such-subject'));
        $this->assertStringContainsString('not past papers', self::copy('examprep.samples_lead'));
    }

    public function test_real_results_always_cite_a_source(): void
    {
        $data = json_decode(self::src('content/examprep/real-results.json'), true);
        foreach ($data as $code => $rows) {
            if (str_starts_with((string) $code, '_')) {
                continue;
            }
            foreach (ep_real_results((string) $code) as $r) {
                $this->assertMatchesRegularExpression('#^https://#', (string) $r['url'], "$code {$r['year']} links its source");
                $this->assertNotSame('', trim((string) $r['source']));
                $this->assertGreaterThan(0, (float) $r['pct']);
                $this->assertLessThanOrEqual(100, (float) $r['pct']);
            }
        }
        $waec = ep_real_results('waec-wassce');
        $this->assertSame(62.96, (float) $waec[0]['pct'], 'WAEC 2025 corrected release');
        $this->assertSame([], ep_real_results('no-such-exam'));
    }

    public function test_platform_figures_need_enough_sittings(): void
    {
        $this->needsDatabase();
        $this->assertGreaterThanOrEqual(5, EP_PLATFORM_MIN);
        $this->assertNull(ep_platform_stats('no-such-exam'), 'nothing shown under the minimum');
    }

    public function test_learner_can_choose_the_term_mock(): void
    {
        $this->needsDatabase();
        $user = auth_find_user_by_email('learner@demo.iqskool.com');
        $this->assertNotNull($user);
        $profile = db_one('SELECT * FROM prf_learner_profiles WHERE user_id = ?', [$user['id']]);
        $this->assertNotNull($profile);
        $profile['birth_year'] = (int) gmdate('Y') - 12;   // a JSS 2 learner: not an exam class
        $found = 0;
        foreach ([1, 2, 3] as $n) {
            $tm = ep_term_mock($profile, $n);
            if ($tm !== null) {
                $this->assertSame($n, (int) $tm['term'], "term $n mock covers term $n");
                $found++;
            }
        }
        $this->assertGreaterThan(0, $found);
        $this->assertSame(ep_term_mock($profile)['term'] ?? null, ep_term_mock($profile, 9)['term'] ?? null, 'an unknown term means this term');
        $this->assertStringContainsString('name="term"', self::src('public/learn/examprep/index.php'));
        $this->assertStringContainsString("\$_POST['term']", self::src('public/handlers/examprep-cbt-start.php'));
    }

    public function test_public_exam_page_shows_samples_and_a_cited_result(): void
    {
        $this->needsDatabase();
        $html = $this->assertHtmlPage($this->page('/examprep/exam', ['slug' => 'waec-wassce']));
        $this->assertStringContainsString(e(self::copy('examprep.samples_lead')), $html);
        $this->assertStringContainsString('class="ep-sample"', $html);
        $this->assertStringContainsString('href="https://www.thisdaylive.com/', $html);
        $this->assertStringContainsString('<details class="ep-sample__ans">', $html, 'answers stay hidden until asked for');
    }

    public function test_lesson_media_keeps_only_safe_files(): void
    {
        $ok = '/assets/lessons/studymate/middle-school/mathematics/place-value-bases.svg';
        $got = lesson_media([
            ['type' => 'image', 'src' => $ok, 'title' => 'Place value'],
            ['type' => 'image', 'src' => '/assets/lessons/missing.png', 'title' => 'Missing'],
            ['type' => 'image', 'src' => 'https://example.com/x.png', 'title' => 'Remote image'],
            ['type' => 'pdf', 'src' => 'https://example.com/a.pdf', 'title' => 'A PDF'],
            ['type' => 'link', 'src' => 'http://example.com', 'title' => 'Plain http'],
            ['type' => 'flash', 'src' => $ok, 'title' => 'Unknown type'],
            ['type' => 'image', 'src' => $ok, 'title' => ''],
            ['type' => 'image', 'src' => '/assets/lessons/../img/icons.svg', 'title' => 'Escape'],
            'junk',
        ]);
        $this->assertSame([$ok, 'https://example.com/a.pdf'], array_column($got, 'src'));
        $this->assertSame([false, true], array_column($got, 'external'));
        $this->assertSame([], lesson_media(null), 'no media, no section');
        $partial = self::src('templates/partials/lesson-media.php');
        $this->assertStringContainsString('if ($media === []) {', $partial, 'the section only shows when a lesson has files');
    }

    public function test_lesson_pages_use_colour_boxes_and_media(): void
    {
        foreach (['public/learn/studymate/lesson.php', 'public/learn/techkids/course.php'] as $f) {
            $src = self::src($f);
            $this->assertStringContainsString('lesson-map', $src, "$f has a lesson map");
            $this->assertStringContainsString('lesson-box--', $src, "$f has colour boxes");
            $this->assertStringContainsString('data-lesson-step', $src, "$f marks steps");
            $this->assertStringContainsString("view('partials/lesson-media'", $src, "$f shows lesson files when there are any");
        }
        $this->assertSame(0, count(sm_validate_content()), 'StudyMate content (with media) is valid');
        $this->assertSame(0, count(techkids_validate_content()), 'TechKids content (with media) is valid');
    }

    public function test_african_word_lists_were_extended(): void
    {
        foreach (['yo' => 200, 'ha' => 200, 'ig' => 200] as $lang => $min) {
            $this->assertGreaterThanOrEqual($min, count(sq_pack($lang)['words']), "$lang word list");
        }
    }
}
