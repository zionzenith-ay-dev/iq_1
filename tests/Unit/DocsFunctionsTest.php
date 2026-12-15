<?php
/**
 * IQSkool — Unit tests for includes/docs_functions.php (build-map parsing, path detection, placeholder detection).
 * The truth of every build map is checked by DocsBuildMapTest. No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once IQS_ROOT . '/includes/docs_functions.php';

final class DocsFunctionsTest extends TestCase
{
    public function test_path_detection(): void
    {
        foreach (['includes/auth_functions.php', 'public/.htaccess', 'docs/runbooks/high-5xx.md', 'public/api/v1/', '.github/workflows/ci.yml'] as $p) {
            $this->assertTrue(docs_looks_like_path($p), $p);
        }
        foreach (['can()', 'acc_otp_challenges', 'storage/logs/', 'plan.pro', '/login?with=phone', 'composer check'] as $p) {
            $this->assertFalse(docs_looks_like_path($p), $p);
        }
    }

    public function test_placeholder_detection_ignores_scripts_that_search_for_the_marker(): void
    {
        $placeholder = null;   // any planned file still carrying the scaffold marker (they get built over time)
        foreach (glob(IQS_ROOT . '/includes/*.php') ?: [] as $f) {
            if (str_contains((string) file_get_contents($f), '// {{PLACEHOLDER}}')) {
                $placeholder = 'includes/' . basename($f);
                break;
            }
        }
        foreach ($placeholder === null ? glob(IQS_ROOT . '/database/migrations/*.sql') ?: [] : [] as $f) {
            if (str_contains((string) file_get_contents($f), '{{PLACEHOLDER}} CREATE TABLE')) {
                $placeholder = 'database/migrations/' . basename($f);
                break;
            }
        }
        if ($placeholder !== null) {
            $this->assertFalse(docs_path_is_built($placeholder), "scaffold placeholder ($placeholder)");
        }
        $shell = null;   // a dashboard page still waiting for its body, if any are left
        foreach (glob(IQS_ROOT . '/public/*/*.php') ?: [] as $f) {
            if (str_contains((string) file_get_contents($f), 'DASHBOARD PLACEHOLDER')) {
                $shell = substr($f, strlen(IQS_ROOT) + 1);
                break;
            }
        }
        if ($shell !== null) {
            $this->assertFalse(docs_path_is_built($shell), 'dashboard shell');
        }
        $this->assertTrue(docs_path_is_built('public/game-manager/index.php'), 'a built console page');
        foreach (array_merge(glob(IQS_ROOT . '/scripts/*.sh') ?: [], glob(IQS_ROOT . '/scripts/*.js') ?: []) as $f) {
            if (str_contains((string) file_get_contents($f), 'STATUS:  PLACEHOLDER')) {   // a script still waiting to be written
                $this->assertFalse(docs_path_is_built('scripts/' . basename($f)), 'script placeholder');
                break;
            }
        }
        $this->assertFalse(docs_path_is_built('includes/no_such_file.php'), 'missing');
        $this->assertTrue(docs_path_is_built('scripts/functionality-summary.php'), 'contains the marker only as a search string');
        $this->assertTrue(docs_path_is_built('includes/auth_functions.php'));
        $this->assertTrue(docs_path_is_built('docs/runbooks/'), 'directory');
    }

    public function test_build_map_rows_are_parsed(): void
    {
        $rows = docs_build_map('docs/auth-guide.md');
        $this->assertNotEmpty($rows);
        $first = $rows[0];
        $this->assertSame('AU-01', $first['id']);
        $this->assertSame('✅', $first['status']);
        $this->assertSame('0.7', $first['step']);
        $this->assertContains('public/register.php', $first['paths']);
    }

    public function test_coverage_counts_add_up(): void
    {
        foreach (docs_build_coverage() as $doc => $c) {
            $this->assertSame(count(docs_build_map($doc)), array_sum($c), "$doc counts every row");
        }
    }
}
