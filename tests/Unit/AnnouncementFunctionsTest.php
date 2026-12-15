<?php
/**
 * IQSkool — Unit tests for includes/announcement_functions.php: an announcement's state from its dates, the form time
 * format, validation, and (with a database) the live list, priority order, ending and archiving. PL-066
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AnnouncementFunctionsTest extends TestCase
{
    private const STAFF = ['id' => '00000000-0000-7000-8000-00000000a001'];

    public function test_state_comes_from_status_and_dates(): void
    {
        $now = '2027-01-10 12:00:00';
        $a = ['status' => 'active', 'starts_at' => '2027-01-01 00:00:00', 'ends_at' => null];
        $this->assertSame('live', announcement_state($a, $now));
        $this->assertSame('scheduled', announcement_state(['starts_at' => '2027-02-01 00:00:00'] + $a, $now));
        $this->assertSame('expired', announcement_state(['ends_at' => '2027-01-10 12:00:00'] + $a, $now), 'the end time itself is past');
        $this->assertSame('live', announcement_state(['ends_at' => '2027-01-10 12:00:01'] + $a, $now));
        $this->assertSame('archived', announcement_state(['status' => 'archived'] + $a, $now));
    }

    public function test_form_times_are_utc_datetime_local(): void
    {
        $this->assertSame('2027-04-30 23:00:00', announcement_time('2027-04-30T23:00'));
        $this->assertSame('', announcement_time(' '));
        $this->assertNull(announcement_time('30/04/2027'));
    }

    public function test_invalid_input_is_refused_before_anything_is_stored(): void
    {
        $r = announcement_save(self::STAFF, ['message' => 'Hi', 'link_url' => 'javascript:alert(1)', 'link_text' => '', 'tone' => 'loud',
            'priority' => '500', 'starts_at' => '2027-02-01T00:00', 'ends_at' => '2027-01-01T00:00']);
        $this->assertFalse($r['ok']);
        $this->assertSame(['message', 'link_url', 'link_text', 'tone', 'priority', 'ends_at'], array_keys($r['errors']));
        $r = announcement_save(self::STAFF, ['message' => 'A valid message', 'link_url' => '/start', 'link_text' => '', 'tone' => 'info', 'priority' => 0]);
        $this->assertSame(['link_text'], array_keys($r['errors']), 'a link needs its text');
        $r = announcement_save(self::STAFF, ['message' => 'A valid message', 'link_url' => 'http://example.com', 'link_text' => 'Go', 'tone' => 'info']);
        $this->assertSame(['link_url'], array_keys($r['errors']), 'only https or same-site links');
    }

    public function test_live_list_ordering_end_and_archive(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available (CI runs this with MariaDB)');
        }
        $staff = db_one("SELECT id FROM acc_users WHERE status = 'active' LIMIT 1") ?? self::STAFF;
        $ids = [];
        try {
            foreach ([['Unit test announcement low', 10], ['Unit test announcement high', 90]] as [$msg, $prio]) {
                $r = announcement_save($staff, ['message' => $msg, 'tone' => 'promo', 'priority' => $prio, 'starts_at' => gmdate('Y-m-d\TH:i', time() - 120)]);
                $this->assertTrue($r['ok'], json_encode($r));
                $ids[$msg] = $r['id'];
            }
            $r = announcement_save($staff, ['message' => 'Unit test announcement later', 'tone' => 'info', 'priority' => 100, 'starts_at' => gmdate('Y-m-d\TH:i', time() + 86400)]);
            $ids['later'] = $r['id'];
            $live = db_all("SELECT id FROM ntf_announcements WHERE status = 'active' AND starts_at <= UTC_TIMESTAMP(3) AND (ends_at IS NULL OR ends_at > UTC_TIMESTAMP(3)) ORDER BY priority DESC, starts_at DESC");
            $order = array_values(array_intersect(array_column($live, 'id'), $ids));
            $this->assertSame([$ids['Unit test announcement high'], $ids['Unit test announcement low']], $order, 'highest priority first; scheduled ones wait');
            $this->assertTrue(announcement_end($staff, $ids['Unit test announcement high']));
            $this->assertFalse(announcement_end($staff, $ids['Unit test announcement high']), 'already ended');
            $states = array_column(array_filter(announcements_all(), fn ($a) => in_array($a['id'], $ids, true)), 'state', 'id');
            $this->assertSame('expired', $states[$ids['Unit test announcement high']], 'ended announcements stay on record');
            $this->assertSame('scheduled', $states[$ids['later']]);
            $this->assertTrue(announcement_set_archived($staff, $ids['Unit test announcement low'], true));
            $this->assertSame('archived', announcement_state((array) db_one('SELECT * FROM ntf_announcements WHERE id = ?', [$ids['Unit test announcement low']])));
        } finally {
            foreach ($ids as $id) {
                db_exec('DELETE FROM ntf_announcements WHERE id = ?', [$id]);
            }
        }
    }
}
