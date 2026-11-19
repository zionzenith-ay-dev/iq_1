<?php
/** IQSkool — Unit tests for includes/events_functions.php. Outbox events. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class EventsFunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
    }

    public function test_event_written_to_the_outbox(): void
    {
        $id = emit_event('test.happened', 'thing', uuid7(), ['n' => 1]);
        $row = db_one('SELECT event_type, event_version, payload FROM sys_outbox WHERE id = ?', [$id]);
        $this->assertSame('test.happened', $row['event_type']);
        $this->assertSame(1, (int) $row['event_version']);
        $this->assertSame(['n' => 1], json_decode($row['payload'], true));
    }
}
