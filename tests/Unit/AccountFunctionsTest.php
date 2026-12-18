<?php
/**
 * IQSkool — Unit tests for includes/account_functions.php: timestamps for sign-out-everywhere and the notification topics.
 * No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AccountFunctionsTest extends TestCase
{
    public function test_timestamps_keep_milliseconds(): void
    {
        $this->assertSame(1795000000.25, account_ts(gmdate('Y-m-d H:i:s', 1795000000) . '.250'));
        $this->assertSame(1795000000.0, account_ts(gmdate('Y-m-d H:i:s', 1795000000)));
        $this->assertGreaterThan(account_ts('2026-11-20 10:00:00.100'), account_ts('2026-11-20 10:00:00.200'), 'a revoke later in the same second still counts');
        $this->assertSame(0.0, account_ts('not a date'));
    }

    public function test_security_messages_and_receipts_cannot_be_switched_off(): void
    {
        foreach (['security', 'receipts'] as $topic) {
            $this->assertFalse(ACCOUNT_NOTIFY_TOPICS[$topic][2], "$topic is always sent");
            $this->assertSame(['email'], ACCOUNT_NOTIFY_TOPICS[$topic][0]);
        }
        foreach (ACCOUNT_NOTIFY_TOPICS as $topic => [$channels]) {
            $this->assertContains('email', $channels, "$topic can always go by email");
            $this->assertSame([], array_diff($channels, ['email', 'sms', 'whatsapp', 'in_app']), "$topic uses known channels");
        }
        $this->assertArrayHasKey('NG', ACCOUNT_COUNTRIES);
        $this->assertSame(14, ACCOUNT_DELETE_DAYS);
    }

    public function test_erasure_waits_for_the_grace_period_and_removes_personal_data(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $id = uuid7();
        $email = 'erase.' . bin2hex(random_bytes(4)) . '@example.test';
        db_exec("INSERT INTO acc_users (id, email, display_name, role_primary, status, deletion_requested_at, deletion_due_at)
                 VALUES (?, ?, 'Erase Me', 'guardian', 'active', UTC_TIMESTAMP(3), UTC_TIMESTAMP(3) + INTERVAL 1 DAY)", [$id, $email]);
        db_exec("INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES (?, 'x', UTC_TIMESTAMP(3))", [$id]);
        $this->assertFalse(account_erase($id), 'still in its grace period');
        $this->assertNotContains($id, account_erasures_due());
        db_exec('UPDATE acc_users SET deletion_due_at = UTC_TIMESTAMP(3) - INTERVAL 1 MINUTE WHERE id = ?', [$id]);
        $this->assertContains($id, account_erasures_due());
        $this->assertTrue(account_erase($id));
        $u = db_one('SELECT email, display_name, status FROM acc_users WHERE id = ?', [$id]);
        $this->assertSame([null, 'Deleted account', 'deleted'], [$u['email'], $u['display_name'], $u['status']]);
        $this->assertNull(db_one('SELECT user_id FROM acc_credentials WHERE user_id = ?', [$id]));
        $this->assertFalse(account_erase($id, 'system', null, true), 'already erased');
    }
}
