<?php
/**
 * IQSkool — Unit tests for includes/ednet_connect_functions.php: profile validation; posts needing review; community
 * and thread checks; mentoring rules (who may do what, hours, CPD for both); event registration and attendance;
 * job applications and school-only posting. Step 2.4
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class EdnetConnectFunctionsTest extends TestCase
{
    private array $teacher;
    private array $tutor;

    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $t = auth_find_user_by_email('teacher@demo.iqskool.com');
        $m = auth_find_user_by_email('tutor@demo.iqskool.com');
        $this->assertNotNull($t, 'demo data loaded');
        $this->teacher = $t + ['roles' => ['teacher']];
        $this->tutor = $m + ['roles' => ['tutor']];
    }

    public function test_profile_validation(): void
    {
        $r = connect_profile_save($this->teacher, ['headline' => str_repeat('x', 161), 'years_teaching' => 'ten', 'visibility' => 'everyone', 'subjects' => implode(',', range(1, 11))]);
        $this->assertFalse($r['ok']);
        $this->assertEqualsCanonicalizing(['headline', 'years_teaching', 'visibility', 'subjects'], array_keys($r['errors']));
        $this->assertSame('none', connect_profile('00000000-0000-0000-0000-000000000000')['verification']);
    }

    public function test_review_reasons(): void
    {
        $this->assertNull(connect_post_review_reason('Number lines on the floor work well for negatives.'));
        $this->assertSame('contains_link', connect_post_review_reason('see https://example.org/page'));
        $this->assertSame('contains_link', connect_post_review_reason('visit mysite.ng today'));
        $this->assertSame('contains_email', connect_post_review_reason('mail me at a.b@school.edu'));
        $this->assertSame('contains_phone', connect_post_review_reason('call 0803 123 4567'));
    }

    public function test_post_checks(): void
    {
        $this->assertFalse(connect_post_create($this->teacher, 'no-such-community', 'Hello there')['ok']);
        $this->assertFalse(connect_post_create($this->teacher, 'maths-teachers', ' ')['ok']);
        $this->assertFalse(connect_post_create($this->teacher, 'maths-teachers', 'A reply', '00000000-0000-0000-0000-000000000000')['ok']);
        $r = connect_post_create($this->teacher, 'maths-teachers', 'Unit test post with no links.');
        $this->assertTrue($r['ok']);
        $this->assertFalse($r['pending']);
        db_exec('DELETE FROM en_posts WHERE id = ?', [$r['id']]);
    }

    public function test_mentoring_rules(): void
    {
        db_exec("DELETE FROM en_mentorships WHERE mentor_id = ? AND mentee_id = ?", [$this->tutor['id'], $this->teacher['id']]);
        $this->assertFalse(connect_mentor_request($this->teacher, $this->teacher['id'], str_repeat('goal ', 10))['ok'], 'not yourself');
        $this->assertFalse(connect_mentor_request($this->teacher, $this->tutor['id'], 'short')['ok']);
        $r = connect_mentor_request($this->teacher, $this->tutor['id'], 'Help me plan lessons that build up to exam questions.');
        $this->assertTrue($r['ok']);
        $this->assertFalse(connect_mentor_request($this->teacher, $this->tutor['id'], 'Help me plan lessons that build up to exam questions.')['ok'], 'one open request');
        $this->assertFalse(connect_mentorship_respond($this->teacher, $r['id'], 'accept')['ok'], 'only the mentor accepts');
        $this->assertTrue(connect_mentorship_respond($this->tutor, $r['id'], 'accept')['ok']);
        $this->assertFalse(connect_mentorship_respond($this->tutor, $r['id'], 'complete', 500)['ok'], 'hours capped');
        $before = [cpd_hours($this->teacher['id']), cpd_hours($this->tutor['id'])];
        $this->assertTrue(connect_mentorship_respond($this->tutor, $r['id'], 'complete', 1.5)['ok']);
        $this->assertEqualsWithDelta($before[0] + 1.5, cpd_hours($this->teacher['id']), 0.01);
        $this->assertEqualsWithDelta($before[1] + 1.5, cpd_hours($this->tutor['id']), 0.01);
        $this->assertFalse(connect_mentorship_respond($this->tutor, $r['id'], 'end')['ok'], 'finished mentorships stay finished');
        db_exec("DELETE FROM en_cpd_log WHERE ref_id = ?", [$r['id']]);
        db_exec("DELETE FROM en_mentorships WHERE id = ?", [$r['id']]);
    }

    public function test_events_and_attendance(): void
    {
        $id = uuid7();
        db_exec("INSERT INTO en_events (id, title, summary, host, starts_at, location, capacity, cpd_hours) VALUES (?, 'Unit test event', 'x', 'IQSkool', UTC_TIMESTAMP(3) + INTERVAL 2 DAY, 'Online', 1, 1.25)", [$id]);
        $this->assertTrue(connect_event_register($this->teacher, $id)['ok']);
        $this->assertFalse(connect_event_register($this->tutor, $id)['ok'], 'full');
        $before = cpd_hours($this->teacher['id']);
        $this->assertSame(1, connect_event_attended($id, [$this->teacher['id'], $this->tutor['id']]));
        $this->assertEqualsWithDelta($before + 1.25, cpd_hours($this->teacher['id']), 0.01);
        $this->assertFalse(connect_event_register($this->teacher, $id)['ok'], 'held events are closed');
        db_exec('DELETE FROM en_cpd_log WHERE ref_id = ?', [$id]);
        db_exec('DELETE FROM en_events WHERE id = ?', [$id]);
    }

    public function test_jobs(): void
    {
        $this->assertFalse(connect_job_post($this->teacher, ['org_id' => '', 'title' => 'Maths teacher'])['ok'], 'school admins only');
        $this->assertFalse(connect_job_apply($this->teacher, '00000000-0000-0000-0000-000000000000', str_repeat('note ', 20), [])['ok']);
        $job = connect_jobs($this->teacher['id'])[0] ?? null;
        if ($job === null) {
            $this->markTestSkipped('No demo job');
        }
        $this->assertFalse(connect_job_apply($this->tutor, $job['id'], 'too short', [])['ok']);
        $this->assertFalse(connect_job_status($this->teacher, $job['org_id'], $job['id'], 'close'), 'teachers cannot close jobs');
    }
}
