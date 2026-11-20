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
}
