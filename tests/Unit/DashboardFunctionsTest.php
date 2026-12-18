<?php
/**
 * IQSkool — Unit tests for includes/dashboard_functions.php: config/dashboards.json is the one list of roles, homes
 * and menus (docs/roles.md §5, build map RL-01). No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DashboardFunctionsTest extends TestCase
{
    public function test_every_role_has_a_home_label_and_a_menu(): void
    {
        $roles = dashboard_roles();
        foreach (['learner', 'parent', 'teacher', 'tutor', 'school', 'admin'] as $r) {
            $this->assertArrayHasKey($r, $roles, "role $r in config/dashboards.json");
        }
        foreach ($roles as $role => $def) {
            $this->assertStringStartsWith('/', dashboard_home_url($role), "$role home");
            $this->assertNotSame('', dashboard_role_label($role));
            $this->assertNotEmpty(dashboard_nav($role), "$role has a sidebar");
        }
    }

    public function test_every_page_path_is_unique_within_a_role_and_resolves(): void
    {
        foreach (dashboard_roles() as $role => $def) {
            $paths = [];
            foreach ($def['groups'] as $g) {
                foreach ($g['items'] as $item) {
                    $this->assertNotContains($item['path'], $paths, "$role lists {$item['path']} twice");
                    $paths[] = $item['path'];
                    $found = dashboard_find($item['path']);
                    $this->assertNotNull($found, "{$item['path']} resolves");
                    $this->assertContains($role, $found['roles'], "$role may open {$item['path']}");
                }
            }
        }
    }

    public function test_account_pages_are_shared_and_unknown_paths_are_not_found(): void
    {
        $found = dashboard_find('/account/security');
        $this->assertNotNull($found);
        $this->assertTrue($found['account']);
        $this->assertSame(array_keys(dashboard_roles()), $found['roles']);
        $this->assertNull(dashboard_find('/no/such/page'));
    }

    public function test_the_sidebar_is_a_short_classic_menu_with_sub_links_under_each_area(): void
    {
        $nav = dashboard_nav('learner');
        $top = array_merge(...array_map(fn ($g) => array_column($g['items'], 'path'), $nav));
        $this->assertSame(['/learn', '/learn/progress', '/learn/studymate', '/learn/techkids', '/learn/examprep',
            '/learn/etutoring', '/play', '/play/chess', '/play/wordduel', '/play/ninja', '/learn/olympiad', '/library'], $top, 'one link per area');
        // PL-084: Assignments, Rewards, My growth plan and My reports sit in the My progress dropdown
        $this->assertSame(['/learn/assignments', '/learn/rewards', '/learn/growth', '/learn/reports'], array_column($nav[0]['items'][1]['children'], 'path'));
        $studymate = array_values(array_filter($nav[1]['items'], fn ($i) => $i['path'] === '/learn/studymate'))[0];
        // PL-080: My Studybox replaces My roadmap in the menu (the roadmap is a tab of it); tutor subjects sit under eTutoring
        $this->assertContains('/learn/studybox', array_column($studymate['children'], 'path'));
        $this->assertNotContains('/learn/studymate/roadmap', array_column($studymate['children'], 'path'));
        $this->assertNotContains('/learn/studymate/tutor-subjects', array_column($studymate['children'], 'path'));
        $etutor = array_values(array_filter($nav[1]['items'], fn ($i) => $i['path'] === '/learn/etutoring'))[0];
        $this->assertContains('/learn/studymate/tutor-subjects', array_column($etutor['children'], 'path'));
        $games = array_values(array_filter($nav[2]['items'], fn ($i) => $i['path'] === '/play'))[0];
        // PL-081: Chess and Sqrabble are their own links; the weekly league sits under Olympiad
        $olympiad = array_values(array_filter($nav[2]['items'], fn ($i) => $i['path'] === '/learn/olympiad'))[0];
        $this->assertContains('/play/leagues', array_column($olympiad['children'], 'path'));
        $this->assertNotContains('/play/wordduel', array_column($games['children'], 'path'));
        // PL-076: the IQ Ninja games sit under IQ Ninja, so the MindGames entry stays short
        $ninja = array_values(array_filter($nav[2]['items'], fn ($i) => $i['path'] === '/play/ninja'))[0];
        $this->assertSame(['/play/qmaths', '/play/qcode', '/play/words', '/play/wordgrid'], array_column($ninja['children'], 'path'));
        $this->assertNotContains('/play/qmaths', array_column($games['children'], 'path'));
        $this->assertNotContains('/play/qlang', array_merge(array_column($games['children'], 'path'), array_column($ninja['children'], 'path')), 'Q-Lang is out of IQ Ninja');
        foreach (dashboard_roles() as $role => $def) {
            foreach (dashboard_nav($role) as $g) {
                $this->assertLessThanOrEqual(8, count($g['items']), "$role: section {$g['label']} stays short");
                foreach ($g['items'] as $i) {
                    $this->assertNotSame('/account/profile', $i['path'], 'account pages live in the account menu');
                    foreach ($i['children'] as $c) {
                        $this->assertTrue(($c['parent'] ?? null) === $i['path'] || str_starts_with($c['path'], $i['path'] . '/'), "{$c['path']} sits under {$i['path']}");
                        $this->assertSame([], $c['children'] ?? [], 'two levels at most');
                    }
                }
            }
        }
        $this->assertContains('/account/profile', array_column(dashboard_account_nav('learner'), 'path'));
        $this->assertNotContains('/account/billing', array_column(dashboard_account_nav('learner'), 'path'), 'adults only');
        $this->assertContains('/account/billing', array_column(dashboard_account_nav('parent'), 'path'));
    }

    public function test_learners_never_see_adult_only_items(): void
    {
        foreach (dashboard_nav('learner') as $g) {
            foreach (array_merge($g['items'], ...array_column($g['items'], 'children')) as $item) {
                $this->assertEmpty($item['adult'] ?? false, "{$item['path']} is adults-only but shown to learners");
                $this->assertEmpty($item['hidden'] ?? false, "{$item['path']} is a detail page but in the sidebar");
            }
        }
    }

    public function test_current_page_marking(): void
    {
        $this->assertTrue(dashboard_is_current('/learn/studymate', '/learn/studymate', '/learn'));
        $this->assertTrue(dashboard_is_current('/learn/studymate', '/learn/studymate/lesson', '/learn'));
        $this->assertFalse(dashboard_is_current('/learn', '/learn/studymate', '/learn'), 'home is not marked for child pages');
    }

    public function test_page_scripts_exist_and_are_progressive(): void
    {
        foreach (DASH_PAGE_SCRIPTS as $path => $scripts) {
            foreach ($scripts as $js) {
                $file = IQS_ROOT . '/public/assets/js/' . $js;
                $this->assertFileExists($file, "$path loads $js");
                $src = (string) file_get_contents($file);
                $this->assertStringNotContainsString('PLACEHOLDER', $src, $js);
                $this->assertDoesNotMatchRegularExpression('/\beval\s*\(|new Function\s*\(|innerHTML\s*=/', $src, "$js avoids eval and innerHTML");
            }
        }
        $this->assertSame(['cbt.js'], dashboard_page_scripts('/learn/examprep/cbt'));
        $this->assertSame([], dashboard_page_scripts('/learn'));
    }

    public function test_storage_paths_come_from_config(): void
    {
        $this->assertSame(IQS_ROOT . '/storage/packs', storage_path('packs'));
        $this->assertSame(IQS_ROOT . '/storage/mail', storage_path('mail'));
    }
}
