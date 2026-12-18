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

    public function test_relay_marks_events_published_once(): void
    {
        $id = emit_event('test.relay', 'thing', uuid7(), []);
        $this->assertGreaterThanOrEqual(1, events_relay(1000));
        $this->assertNotNull(db_one('SELECT published_at FROM sys_outbox WHERE id = ?', [$id])['published_at']);
        $before = (int) db_one('SELECT COUNT(*) AS n FROM sys_outbox WHERE published_at IS NULL')['n'];
        $this->assertSame(0, $before, 'nothing left pending');
        $this->assertSame(0, events_relay(10));
    }

    public function test_certificate_listener_sends_once(): void
    {
        $u = auth_find_user_by_email('teacher@demo.iqskool.com');
        $slug = array_key_first(cpd_catalog());
        $code = 'TEST' . strtoupper(bin2hex(random_bytes(4)));
        $event = ['id' => uuid7(), 'event_type' => 'cpd.completed', 'aggregate_type' => 'cpd_course', 'aggregate_id' => uuid7(), 'org_id' => null];
        $data = ['slug' => $slug, 'hours' => 3, 'educator_id' => $u['id'], 'certificate' => $code];
        listener_cpd_certificate_email($event, $data);
        listener_cpd_certificate_email($event, $data);   // delivered twice: still one notice
        $n = (int) db_one('SELECT COUNT(*) AS n FROM ntf_deliveries WHERE dedupe_key = ?', ['cert:' . $code])['n'];
        $this->assertSame(1, $n);
        db_exec('DELETE FROM ntf_deliveries WHERE dedupe_key = ?', ['cert:' . $code]);
    }

    public function test_listener_failures_do_not_block_the_queue(): void
    {
        $id = emit_event('cpd.completed', 'cpd_course', uuid7(), ['slug' => 'no-such-course', 'educator_id' => '00000000-0000-0000-0000-000000000000', 'certificate' => 'X']);
        events_relay(1000);
        $this->assertNotNull(db_one('SELECT published_at FROM sys_outbox WHERE id = ?', [$id])['published_at']);
    }
}
