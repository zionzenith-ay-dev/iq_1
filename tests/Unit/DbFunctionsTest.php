<?php
/** IQSkool — Unit tests for includes/db_functions.php. UUIDv7 and tenant clauses run without a database; queries and transactions use it when available. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DbFunctionsTest extends TestCase
{
    public function test_uuid7_format_and_order(): void
    {
        $a = uuid7();
        usleep(2000);
        $b = uuid7();
        $re = '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';
        $this->assertMatchesRegularExpression($re, $a);
        $this->assertMatchesRegularExpression($re, $b);
        $this->assertLessThan(0, strcmp($a, $b), 'later IDs sort after earlier ones');
        $this->assertNotSame(uuid7(), uuid7());
    }

    public function test_tenant_clause_never_returns_all_rows(): void
    {
        $_SESSION = [];
        $this->assertSame(['1 = 0', []], tenant_clause());
        $_SESSION['org_ids'] = ['org-a', 'org-b', 42];
        $this->assertSame(['org_id IN (?,?)', ['org-a', 'org-b']], tenant_clause());
        $_SESSION = [];
    }

    public function test_queries_and_transactions(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $this->assertSame(['x' => '1'], array_map('strval', db_one('SELECT 1 AS x')));
        $this->assertCount(2, db_all('SELECT 1 AS n UNION ALL SELECT 2'));
        $this->assertNull(db_one('SELECT 1 AS x FROM acc_users WHERE id = ?', ['00000000-0000-7000-8000-000000000000']));
        $this->assertSame(7, db_tx(fn () => 7));
        try {
            db_tx(function (): void {
                throw new \RuntimeException('roll back');
            });
            $this->fail('exception expected');
        } catch (\RuntimeException $e) {
            $this->assertFalse(db()->inTransaction());
        }
    }
}
