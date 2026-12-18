<?php
/**
 * IQSkool — data-driven checks for every dashboard page in config/dashboards.json (one test instead of one
 * placeholder file per page): page file exists and calls dashboard_page() with its own path, icons exist in the
 * sprite, every role has a home page, labels and summaries are present, no duplicate paths within a role.
 * Step 0.8 · docs/qa-guide.md
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DashboardPagesTest extends TestCase
{
    /** @return iterable<string, array{string, array}> */
    public static function items(): iterable
    {
        $cfg = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/config/dashboards.json'), true);
        $seen = [];
        foreach (array_merge($cfg['roles'], ['account' => $cfg['account']]) as $role => $def) {
            foreach ($def['groups'] as $g) {
                foreach ($g['items'] as $item) {
                    if (!isset($seen[$item['path']])) {
                        $seen[$item['path']] = true;
                        yield $item['path'] => [$item['path'], $item];
                    }
                }
            }
        }
    }

    public static function pageFile(string $url): string
    {
        $root = dirname(__DIR__, 2) . '/public';
        return is_file("$root$url/index.php") ? "$root$url/index.php" : "$root$url.php";
    }

    #[DataProvider('items')]
    public function test_page_file_renders_its_dashboard_entry(string $path, array $item): void
    {
        $file = self::pageFile($path);
        $this->assertFileExists($file, 'Run: python3 scaffold.py');
        $src = (string) file_get_contents($file);
        $this->assertStringContainsString("dashboard_page('$path'", $src, "$file must call dashboard_page('$path')");
        $this->assertNotSame('', trim($item['label']));
        $this->assertNotSame('', trim($item['summary']));
        $this->assertMatchesRegularExpression('/^(\d\.\d+|\d\.x|L\.1)$/', $item['step']);
    }

    #[DataProvider('items')]
    public function test_icon_exists_in_sprite(string $path, array $item): void
    {
        static $sprite = null;
        $sprite ??= (string) file_get_contents(dirname(__DIR__, 2) . '/public/assets/img/icons.svg');
        $this->assertStringContainsString('id="i-' . $item['icon'] . '"', $sprite, "Missing icon {$item['icon']} for $path");
    }

    public function test_every_role_has_a_home_page_in_its_sidebar(): void
    {
        foreach (dashboard_roles() as $role => $def) {
            $this->assertNotNull(dashboard_find($def['home']), "Home of $role");
            $this->assertContains($role, dashboard_find($def['home'])['roles'], "Home of $role belongs to $role");
            $paths = [];
            foreach ($def['groups'] as $g) {
                foreach ($g['items'] as $i) {
                    $this->assertNotContains($i['path'], $paths, "Duplicate {$i['path']} in $role");
                    $paths[] = $i['path'];
                }
            }
        }
    }

    public function test_learners_never_see_adult_only_items(): void
    {
        foreach (dashboard_nav('learner') as $group) {
            foreach (array_merge($group['items'], ...array_column($group['items'], 'children')) as $item) {
                $this->assertEmpty($item['adult'] ?? false, $item['path']);
            }
        }
    }
}
