<?php
/**
 * IQSkool — every build map in the canonical docs tells the truth (a0_saas_dev.md §3.2 rule 6).
 * ✅ rows name only real code (exists, not a scaffold placeholder); ◐ rows name at least one real file;
 * every row has a known status and a build step; IDs are unique across all docs. No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once IQS_ROOT . '/includes/docs_functions.php';

final class DocsBuildMapTest extends TestCase
{
    public function test_the_spec_docs_have_build_maps(): void
    {
        $docs = docs_with_build_map();
        foreach (['docs/auth-guide.md', 'docs/billing.md', 'docs/security.md', 'docs/safeguarding-and-child-safety.md', 'docs/roles.md'] as $doc) {
            $this->assertContains($doc, $docs, "$doc has a ## Build map");
        }
    }

    public function test_every_row_is_well_formed_and_ids_are_unique(): void
    {
        $seen = [];
        foreach (docs_with_build_map() as $doc) {
            $rows = docs_build_map($doc);
            $this->assertNotEmpty($rows, "$doc build map has rows");
            foreach ($rows as $r) {
                $at = "$doc:{$r['line']}";
                $this->assertMatchesRegularExpression('/^[A-Z]{2,4}-\d{2}$/', $r['id'], "$at row ID like AU-01");
                $this->assertArrayHasKey($r['status'], DOCS_BUILD_STATUS, "$at status is ✅, ◐ or ☐");
                $this->assertMatchesRegularExpression('/^([0-4]\.\d+|L\.\d)$/', $r['step'], "$at step like 0.9 or L.2");
                $this->assertArrayNotHasKey($r['id'], $seen, "$at ID {$r['id']} also used in " . ($seen[$r['id']] ?? ''));
                $seen[$r['id']] = $at;
            }
        }
    }

    public function test_built_rows_name_only_real_code(): void
    {
        foreach (docs_with_build_map() as $doc) {
            foreach (docs_build_map($doc) as $r) {
                $at = "$doc:{$r['line']} {$r['id']}";
                if ($r['status'] === '✅') {
                    $this->assertNotEmpty($r['paths'], "$at names the files that deliver it");
                    foreach ($r['paths'] as $p) {
                        $this->assertTrue(docs_path_is_built($p), "$at: `$p` is marked built but is missing or a placeholder");
                    }
                }
                if ($r['status'] === '◐') {
                    $built = array_filter($r['paths'], 'docs_path_is_built');
                    $this->assertNotEmpty($built, "$at is partly built, so at least one named file is real code");
                }
            }
        }
    }
}
