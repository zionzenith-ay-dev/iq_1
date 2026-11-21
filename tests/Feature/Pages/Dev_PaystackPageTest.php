<?php
/**
 * IQSkool — Feature test for /dev/paystack: the fake checkout page exists only in mock mode (local, no secret key); everywhere else it is a 404, and in mock mode it needs a signed-in payer.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Dev_PaystackPageTest extends PageTestCase
{
    public function test_404_outside_mock_mode(): void
    {
        $this->assertErrorPage($this->page('/dev/paystack', [], ['APP_ENV' => 'testing']), 404);
        $this->assertErrorPage($this->page('/dev/paystack', [], ['APP_ENV' => 'production', 'PAYSTACK_MOCK' => '1']), 404);
    }

    public function test_mock_mode_needs_sign_in(): void
    {
        $r = $this->page('/dev/paystack', ['reference' => 'x'], ['APP_ENV' => 'local', 'PAYSTACK_MOCK' => '1', 'PAYSTACK_SECRET_KEY' => '']);
        $this->assertSame(303, $r['status']);
        $this->assertStringStartsWith('/login', (string) $r['location']);
    }
}
