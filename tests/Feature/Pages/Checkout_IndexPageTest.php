<?php
/**
 * IQSkool — Feature test for /checkout: the page needs a signed-in adult, prices come from billing_quote() (never the
 * browser), children are asked to involve a parent, and paying posts to the CSRF-protected checkout handler.
 * The full pay journey runs in scripts/auth-smoke.php (§12, §18). Step 0.9 · docs/billing.md
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use PHPUnit\Framework\TestCase;

final class Checkout_IndexPageTest extends TestCase
{
    private function src(string $file): string
    {
        return (string) file_get_contents(dirname(__DIR__, 3) . '/' . $file);
    }

    public function test_page_requires_sign_in_and_quotes_on_the_server(): void
    {
        $page = $this->src('public/checkout/index.php');
        $this->assertStringContainsString('require_login()', $page);
        $this->assertStringContainsString('billing_quote($user, $item)', $page, 'the total is computed on the server');
        $this->assertStringContainsString("t('billing.ask_parent')", $page, 'children cannot pay');
        $this->assertStringContainsString('/handlers/checkout-create', $page);
        $this->assertStringContainsString('csrf_field()', $page);
    }

    public function test_handler_is_post_only_and_redirects_to_the_provider(): void
    {
        $h = $this->src('public/handlers/checkout-create.php');
        $this->assertStringContainsString('require_post()', $h);
        $this->assertStringContainsString('checkout_create(', $h);
        $this->assertStringNotContainsString('amount', strtolower((string) preg_replace('/\/\*.*?\*\//s', '', $h)), 'the handler never reads an amount from the form');
    }

    public function test_copy_exists_for_every_term(): void
    {
        $lang = require dirname(__DIR__, 3) . '/lang/en/billing.php';
        foreach (billing_terms() as $m) {
            $this->assertArrayHasKey($m, $lang['terms']);
        }
        foreach (['checkout', 'checkout_lead', 'pay', 'no_renew', 'secure', 'ask_parent'] as $k) {
            $this->assertNotEmpty($lang[$k] ?? '', "billing.$k");
        }
    }
}
