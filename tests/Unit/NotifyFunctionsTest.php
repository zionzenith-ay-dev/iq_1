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
}
