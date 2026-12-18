<?php
/**
 * IQSkool — Unit tests for config/removed_files.php and scripts/stale-files.php (PL-085): every listed path is gone
 * from the codebase, and the web servers try path/index.php before path.php, so a stale page left on a server by an
 * upload that does not delete files (an old public/q-fit-academy.php) cannot shadow the page that moved into a folder.
 * Step 0.4 · docs/hosting-guide.md §2.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class StaleFilesTest extends TestCase
{
    private static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    public function test_removed_files_are_gone_and_listed_once(): void
    {
        $list = require self::root() . '/config/removed_files.php';
        $this->assertContains('public/q-fit-academy.php', $list);
        $this->assertSame($list, array_values(array_unique($list)), 'no duplicates');
        foreach ($list as $rel) {
            $this->assertMatchesRegularExpression('#^(public|includes|templates|lang|config|scripts|services)/[a-z0-9_./-]+$#', $rel);
            $this->assertFileDoesNotExist(self::root() . '/' . $rel, "$rel is listed as removed but is in the codebase");
        }
    }

    public function test_folder_index_wins_over_path_php(): void
    {
        $root = self::root();
        $ht = (string) file_get_contents("$root/public/.htaccess");
        $this->assertLessThan(strpos($ht, 'RewriteCond %{REQUEST_FILENAME}.php -f'), strpos($ht, 'RewriteCond %{REQUEST_FILENAME}/index.php -f'), '.htaccess');
        foreach (['infra/docker/nginx/default.conf', 'infra/nginx/iqskool-local.conf'] as $conf) {
            $c = (string) file_get_contents("$root/$conf");
            $this->assertLessThan(strpos($c, '$uri.php)'), strpos($c, '$uri/index.php)'), $conf);
        }
        $this->assertStringContainsString("[\$path . '/index.php', \$path . '.php']", (string) file_get_contents("$root/scripts/dev-router.php"));
    }

    public function test_script_finds_and_removes_a_stale_file(): void
    {
        $root = self::root();
        $stale = "$root/public/q-fit-academy.php";
        file_put_contents($stale, "<?php // stale copy from an old release\n");
        try {
            exec('php ' . escapeshellarg("$root/scripts/stale-files.php") . ' 2>&1', $out, $code);
            $this->assertSame(1, $code);
            $this->assertStringContainsString('stale    public/q-fit-academy.php', implode("\n", $out));
            exec('php ' . escapeshellarg("$root/scripts/stale-files.php") . ' --delete 2>&1', $out2, $code2);
            $this->assertSame(0, $code2);
            $this->assertFileDoesNotExist($stale);
        } finally {
            @unlink($stale);
        }
    }
}
