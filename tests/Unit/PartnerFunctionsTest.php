<?php
/**
 * IQSkool — Unit tests for includes/partner_functions.php: webhook URL rules (https, port 443, names only, no private
 * or local hosts), signatures, subscribing (admins only, events filtered), fan-out from the outbox once per event, and
 * delivery with retries and back-off; OneRoster files. Step 2.6 · 3.5
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class PartnerFunctionsTest extends TestCase
{
    public function test_url_rules_without_dns(): void
    {
        foreach (['http://example.org/hook', 'https://127.0.0.1/hook', 'https://[::1]/hook', 'https://localhost/hook', 'https://intranet/hook',
                  'https://example.org:8443/hook', 'https://user:pw@example.org/hook', 'https://printer.local/hook', 'ftp://example.org'] as $bad) {
            $this->assertNull(webhook_url_target($bad), $bad);
        }
    }

    public function test_signature_is_stable_and_secret_is_per_subscription(): void
    {
        $a = webhook_secret('00000000-0000-0000-0000-00000000000a');
        $this->assertStringStartsWith('whsec_', $a);
        $this->assertNotSame($a, webhook_secret('00000000-0000-0000-0000-00000000000b'));
        $sig = webhook_signature('00000000-0000-0000-0000-00000000000a', '{"x":1}', 1700000000);
        $this->assertSame('t=1700000000,v1=' . hash_hmac('sha256', '1700000000.{"x":1}', $a), $sig);
    }

    public function test_subscribe_fanout_and_delivery(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $admin = auth_find_user_by_email('school@demo.iqskool.com');
        $this->assertNotNull($admin);
        $admin += ['roles' => ['school'], 'name' => $admin['display_name']];
        $org = school_orgs($admin)[0];
        $teacher = auth_find_user_by_email('teacher@demo.iqskool.com') + ['roles' => ['teacher']];
        $ok = fn (string $url) => '93.184.216.34';
        $this->assertFalse(webhook_subscribe($teacher, $org['id'], 'https://hooks.example.org/x', ['class.created'], $ok)['ok'], 'admins only');
        $this->assertFalse(webhook_subscribe($admin, $org['id'], 'https://hooks.example.org/x', ['made.up'], $ok)['ok'], 'known events only');
        db_exec('DELETE FROM sys_webhook_subscriptions WHERE org_id = ?', [$org['id']]);
        $r = webhook_subscribe($admin, $org['id'], 'https://hooks.example.org/x', ['class.created', 'made.up'], $ok);
        $this->assertTrue($r['ok']);
        $this->assertSame(webhook_secret($r['id']), $r['secret']);
        $this->assertSame(['class.created'], webhook_subscriptions($org['id'])[0]['events']);
        $eventId = emit_event('class.created', 'class', uuid7(), ['name' => 'x'], $org['id']);
        $this->assertGreaterThanOrEqual(1, webhook_fanout());
        $this->assertSame(0, webhook_fanout(), 'an event is queued once');
        $seen = [];
        $fail = function (string $url, string $ip, array $headers, string $body) use (&$seen): int {
            $seen = ['url' => $url, 'ip' => $ip, 'headers' => $headers, 'body' => $body];
            return 500;
        };
        $out = webhook_deliver_due(10, $fail, $ok);
        $this->assertSame(1, $out['sent']);
        $this->assertSame('93.184.216.34', $seen['ip']);
        $this->assertSame($eventId, json_decode($seen['body'], true)['id']);
        $this->assertNotEmpty(preg_grep('/^X-IQS-Signature: t=\d+,v1=[0-9a-f]{64}$/', $seen['headers']));
        $d = db_one('SELECT status, attempts, next_attempt_at > UTC_TIMESTAMP(3) AS later FROM sys_webhook_deliveries WHERE event_id = ?', [$eventId]);
        $this->assertSame(['pending', 1, 1], [$d['status'], (int) $d['attempts'], (int) $d['later']], 'retried later');
        db_exec('UPDATE sys_webhook_deliveries SET next_attempt_at = UTC_TIMESTAMP(3) WHERE event_id = ?', [$eventId]);
        $out = webhook_deliver_due(10, fn () => 204, $ok);
        $this->assertSame(1, $out['delivered']);
        $this->assertSame('delivered', db_one('SELECT status FROM sys_webhook_deliveries WHERE event_id = ?', [$eventId])['status']);
        db_exec('DELETE FROM sys_webhook_subscriptions WHERE org_id = ?', [$org['id']]);
    }

    public function test_oneroster_files(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $admin = auth_find_user_by_email('school@demo.iqskool.com') + ['roles' => ['school']];
        $org = school_orgs($admin)[0];
        $files = oneroster_files($org['id']);
        $this->assertSame(['manifest.csv', 'orgs.csv', 'academicSessions.csv', 'classes.csv', 'users.csv', 'enrollments.csv'], array_keys($files));
        $this->assertStringStartsWith('sourcedId,status,dateLastModified,enabledUser', $files['users.csv']);
        $this->assertStringContainsString('oneroster.version,1.1', $files['manifest.csv']);
        $this->assertStringNotContainsString('@demo.iqskool.com,student', $files['users.csv'], 'no learner emails');
        $this->assertSame([], oneroster_files('00000000-0000-0000-0000-000000000000'));
    }
}
