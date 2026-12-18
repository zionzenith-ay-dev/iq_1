<?php
/**
 * IQSkool — Feature test for /checkout/return: the payment is verified with the provider (billing_confirm) before
 * anything is granted, only the buyer's own invoice is looked up, and every outcome has copy.
 * The full journey (success, failure, refresh without double grant) runs in scripts/auth-smoke.php §12. Step 0.9
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use PHPUnit\Framework\TestCase;

final class Checkout_ReturnPageTest extends TestCase
{
    public function test_return_verifies_the_buyers_own_invoice(): void
    {
        $page = (string) file_get_contents(dirname(__DIR__, 3) . '/public/checkout/return.php');
        $this->assertStringContainsString('require_login()', $page);
        $this->assertStringContainsString('billing_invoice_by_ref($user[\'id\'], $reference)', $page, 'scoped to the signed-in buyer');
        $this->assertStringContainsString('billing_confirm($reference)', $page, 'verified with Paystack, not trusted from the URL');
        $this->assertStringNotContainsString('$_GET[\'status\']', $page);
    }

    public function test_every_outcome_has_copy(): void
    {
        $lang = require dirname(__DIR__, 3) . '/lang/en/billing.php';
        foreach (['paid', 'pending', 'failed', 'unknown', 'mismatch'] as $s) {
            $this->assertNotEmpty($lang['return_' . $s] ?? '', "billing.return_$s");
        }
    }
}
