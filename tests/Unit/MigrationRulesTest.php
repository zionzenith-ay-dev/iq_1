<?php
/**
 * IQSkool — Rules every migration must follow so the same files run on MariaDB 10.4 (XAMPP), MariaDB 11.8 and MySQL 8.4
 * (PL-073). No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MigrationRulesTest extends TestCase
{
    /** Applied before this rule existed; migration 252 converts their tables to utf8mb4_unicode_ci. */
    private const COLLATE_FIXED_BY_252 = ['249_create_ol_sponsor_seats_prizes.sql', '250_create_en_dev_plans.sql'];

    /** @return array<string, string> file name => SQL without comments */
    private static function migrations(): array
    {
        $out = [];
        foreach (glob(dirname(__DIR__, 2) . '/database/migrations/*.sql') ?: [] as $f) {
            $out[basename($f)] = (string) preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($f));
        }
        return $out;
    }

    public function test_every_new_table_names_its_charset_and_collation(): void
    {
        foreach (self::migrations() as $name => $sql) {
            if (in_array($name, self::COLLATE_FIXED_BY_252, true)) {
                continue;
            }
            $tables = preg_match_all('/\bCREATE\s+TABLE\b/i', $sql);
            $collate = preg_match_all('/DEFAULT\s+CHARSET\s*=\s*utf8mb4\s+COLLATE\s*=\s*utf8mb4_unicode_ci/i', $sql);
            $this->assertSame($tables, $collate, "$name: every CREATE TABLE needs ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci, "
                . 'or it takes the server default (utf8mb4_general_ci on XAMPP) and joins fail with "Illegal mix of collations"');
        }
        $fix = self::migrations()['252_fix_collation_new_tables.sql'] ?? '';
        foreach (['ol_sponsor_members', 'ol_sponsor_seats', 'ol_prizes', 'en_dev_plans', 'en_dev_plan_items'] as $t) {
            $this->assertMatchesRegularExpression("/ALTER TABLE $t CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci/", $fix);
        }
    }

    public function test_no_syntax_that_only_one_server_understands(): void
    {
        foreach (self::migrations() as $name => $sql) {
            $this->assertDoesNotMatchRegularExpression('/ADD\s+COLUMN\s+IF\s+NOT\s+EXISTS/i', $sql, "$name: MySQL 8.4 has no ADD COLUMN IF NOT EXISTS");
            $this->assertDoesNotMatchRegularExpression('/utf8mb4_(0900|uca1400)_/i', $sql, "$name: that collation exists on only one server; use utf8mb4_unicode_ci");
            $this->assertDoesNotMatchRegularExpression('/\s(UUID|INET6|INET4)\s+(NOT\s+)?NULL|\sUUID\s+PRIMARY/i', $sql, "$name: MariaDB-only column type; use CHAR(36) / VARCHAR");
            $this->assertDoesNotMatchRegularExpression('/\bRETURNING\b/i', $sql, "$name: RETURNING is MariaDB-only");
        }
    }
}
