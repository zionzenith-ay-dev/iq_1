<?php
/**
 * IQSkool — TechKids learner pages (PL-085): every TechKids page shares one header with the Courses · Code lab ·
 * Project board · Portfolio · Activity tabs; the course overview and "what you will learn" fold away as accordions (on the
 * learner and the public course page); the Activity page sits under TechKids in the sidebar; activity is built from the
 * learner's own records, newest first. Step 1.3
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Techkids_LearnerPagesTest extends PageTestCase
{
    private const PAGES = ['index', 'course', 'lab', 'project', 'portfolio', 'activity'];

    public function test_every_learner_page_uses_the_techkids_header(): void
    {
        $root = dirname(__DIR__, 3);
        foreach (self::PAGES as $p) {
            $src = (string) file_get_contents("$root/public/learn/techkids/$p.php");
            $this->assertStringContainsString("view('partials/tk-head'", $src, "$p.php shows the TechKids header");
        }
        $head = (string) file_get_contents("$root/templates/partials/tk-head.php");
        foreach (['/learn/techkids', '/learn/techkids/lab', '/learn/techkids/project', '/learn/techkids/portfolio', '/learn/techkids/activity'] as $href) {
            $this->assertStringContainsString("'$href'", $head);
        }
    }

    public function test_overview_and_outcomes_are_accordions(): void
    {
        $root = dirname(__DIR__, 3);
        foreach (['public/learn/techkids/course.php', 'public/techkids/course.php'] as $f) {
            $src = (string) file_get_contents("$root/$f");
            $this->assertMatchesRegularExpression('/<details class="tk-acc"[^>]*><summary>.*learner\.tk_overview/', $src, $f);
            $this->assertMatchesRegularExpression('/<details class="tk-acc"><summary>.*learner\.what_you_learn/', $src, $f);
        }
        $this->needsDatabase();
        $html = $this->assertHtmlPage($this->page('/techkids/course', ['slug' => 'python']));
        $this->assertSame(1, substr_count($html, '<details class="tk-acc" open>'), 'only the overview starts open');
        $this->assertStringContainsString(e(self::copy('learner.what_you_learn')), $html);
    }

    public function test_activity_sits_under_techkids_in_the_sidebar(): void
    {
        $cfg = json_decode((string) file_get_contents(dirname(__DIR__, 3) . '/config/dashboards.json'), true);
        $paths = [];
        foreach ($cfg['roles']['learner']['groups'] as $g) {
            foreach ($g['items'] as $it) {
                $paths[] = $it['path'];
            }
        }
        $this->assertContains('/learn/techkids/activity', $paths);
        $this->assertSame(array_search('/learn/techkids/portfolio', $paths, true) + 1, array_search('/learn/techkids/activity', $paths, true));
    }

    public function test_activity_is_newest_first_from_the_learners_records(): void
    {
        $this->needsDatabase();
        $user = auth_find_user_by_email('learner@demo.iqskool.com');
        $profile = db_one('SELECT * FROM prf_learner_profiles WHERE user_id = ?', [$user['id']]);
        $this->assertNotNull($profile);
        $rows = tk_activity($profile);
        $this->assertNotEmpty($rows, 'the demo learner has TechKids activity');
        $kinds = array_keys((array) trans_raw('learner.tk_act'));
        $prev = null;
        foreach ($rows as $r) {
            $this->assertContains($r['kind'], $kinds);
            $this->assertNotSame('', $r['title']);
            if ($prev !== null) {
                $this->assertLessThanOrEqual($prev, $r['at']);
            }
            $prev = $r['at'];
        }
        $stats = tk_stats($profile);
        $this->assertGreaterThan(0, $stats['courses'] + $stats['completed']);
        $view = tk_portfolio_view($profile);
        $this->assertSame($stats['portfolio'], count($view['items']));
    }
}
