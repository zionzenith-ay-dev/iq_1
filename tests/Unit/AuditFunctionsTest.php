<?php
/** IQSkool — Unit tests for includes/audit_functions.php. Append-only audit log. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AuditFunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
    }

    public function test_audit_entry_is_written(): void
    {
        $action = 'test.audit.' . bin2hex(random_bytes(4));
        audit($action, 'system', null, 'thing', null, ['k' => 'v']);
        $row = db_one('SELECT actor_type, target_type, details FROM aud_audit_log WHERE action = ?', [$action]);
        $this->assertSame('system', $row['actor_type']);
        $this->assertSame(['k' => 'v'], json_decode($row['details'], true));
    }

    public function test_audit_never_throws(): void
    {
        audit(str_repeat('x', 200));   // too long for the column: logged, not thrown
        $this->assertTrue(true);
    }
}
