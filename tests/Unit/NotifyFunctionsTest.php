<?php
/** IQSkool — Unit tests for includes/notify_functions.php: the SMS log driver. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class NotifyFunctionsTest extends TestCase
{
    public function test_log_driver_writes_the_message(): void
    {
        if (config('messaging.sms.driver') !== 'log') {
            $this->markTestSkipped('SMS driver is not log');
        }
        $phone = '+2349000' . random_int(100000, 999999);
        $this->assertTrue(sms_send($phone, 'Test message 123'));
        $files = glob(IQS_ROOT . '/storage/sms/*-' . substr(hash('sha256', $phone), 0, 8) . '.txt') ?: [];
        $this->assertCount(1, $files);
        $this->assertStringContainsString("To: $phone", (string) file_get_contents($files[0]));
        unlink($files[0]);
    }

    public function test_termii_reports_need_a_valid_signature(): void
    {
        $body = '{"message_id":"abc","status":"Delivered"}';
        $this->assertFalse(termii_signature_valid($body, ''), 'missing signature');
        if ((string) config('messaging.sms.termii.webhook_secret') === '') {
            $this->assertFalse(termii_signature_valid($body, hash_hmac('sha512', $body, '')), 'without a secret nothing is trusted');
            return;
        }
        $this->assertTrue(termii_signature_valid($body, hash_hmac('sha512', $body, (string) config('messaging.sms.termii.webhook_secret'))));
    }

    public function test_delivery_reports_are_processed_once(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $id = 'unit-' . bin2hex(random_bytes(6));
        $this->assertSame('ignored', sms_delivery_report(['status' => 'Delivered']));
        $this->assertSame('delivered', sms_delivery_report(['message_id' => $id, 'status' => 'DELIVERED', 'receiver' => '2348012345678']));
        $this->assertSame('duplicate', sms_delivery_report(['message_id' => $id, 'status' => 'DELIVERED']));
        $this->assertSame('failed', sms_delivery_report(['message_id' => $id, 'status' => 'DND Active on Phone Number']));
        $this->assertSame('pending', sms_delivery_report(['message_id' => $id, 'status' => 'Sent']));
    }

    public function test_otp_email_never_puts_the_code_in_the_subject(): void
    {
        $m = require_email_template('otp', ['code' => '482913', 'minutes' => 10, 'purpose' => 'login', 'phone' => '+234801•••678']);
        $this->assertStringNotContainsString('482913', $m['subject'], 'lock screens show subjects');
        $this->assertStringContainsString('482913', $m['text']);
        $this->assertStringContainsString('10 minutes', $m['text']);
    }

    public function test_notification_centre(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $u = db_one("SELECT id FROM acc_users WHERE role_primary = 'guardian' AND status = 'active' LIMIT 1");
        if ($u === null) {
            $this->markTestSkipped('no active adult');
        }
        $user = ['id' => $u['id'], 'is_child' => false, 'learner_id' => null];
        $key = 'unit:' . bin2hex(random_bytes(6));
        $this->assertFalse(notify_in_app('nobody', $u['id'], 'support', 'x'));
        $before = notify_unread_count($user);
        $this->assertTrue(notify_in_app('user', $u['id'], 'support', 'Unit test notification', 'Body', 'https://evil.example/', $key));
        $this->assertFalse(notify_in_app('user', $u['id'], 'support', 'Unit test notification', '', null, $key), 'the same dedupe key is sent once');
        $this->assertSame($before + 1, notify_unread_count($user));
        $mine = array_values(array_filter(notify_list($user, true), fn ($n) => $n['title'] === 'Unit test notification'));
        $this->assertNull($mine[0]['link'], 'off-site links are dropped');
        $this->assertSame(0, notify_mark_read(['id' => '00000000-0000-7000-8000-000000000000', 'is_child' => false], $mine[0]['id']), 'only the recipient can mark it');
        $this->assertSame(1, notify_mark_read($user, $mine[0]['id']));
        $this->assertSame($before, notify_unread_count($user));
        $this->assertSame(['learner', 'abc'], notify_recipient(['id' => 'u', 'is_child' => true, 'learner_id' => 'abc']));
    }
}
