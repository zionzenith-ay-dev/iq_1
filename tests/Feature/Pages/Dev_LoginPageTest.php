<?php
/**
 * IQSkool — Feature test for /dev/login: the demo one-click sign-in is for developers only. It exists on local (default
 * on) and staging (DEMO_QUICK_LOGIN=1 and a developer key), never in production whatever the variables say; on staging
 * it sends anyone without the developer key to /dev. When open, it lists the demo accounts with a CSRF-protected form
 * each, and the Paystack demo families. Sign-in itself is covered by scripts/auth-smoke.php §35. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Dev_LoginPageTest extends PageTestCase
{
    public function test_never_in_production_or_by_default_outside_local(): void
    {
        $this->assertErrorPage($this->page('/dev/login', [], ['APP_ENV' => 'production', 'DEMO_QUICK_LOGIN' => '1']), 404);
        $this->assertErrorPage($this->page('/dev/login', [], ['APP_ENV' => 'staging']), 404);
        $this->assertErrorPage($this->page('/dev/login', [], ['APP_ENV' => 'testing', 'DEMO_QUICK_LOGIN' => '0']), 404);
        $this->assertErrorPage($this->page('/dev/login', [], ['APP_ENV' => 'staging', 'DEMO_QUICK_LOGIN' => '1']), 404);   // staging without a developer key stays closed
        $this->assertErrorPage($this->page('/dev/login', [], ['APP_ENV' => 'staging', 'DEMO_QUICK_LOGIN' => '1', 'DEV_ACCESS_KEY' => 'short']), 404);   // a short key is not enough
    }

    public function test_staging_asks_for_the_developer_key_first(): void
    {
        $this->assertRedirect($this->page('/dev/login', [], ['APP_ENV' => 'staging', 'DEMO_QUICK_LOGIN' => '1', 'DEV_ACCESS_KEY' => str_repeat('k', 24)]), '/dev');
    }

    public function test_lists_demo_accounts_when_on(): void
    {
        $html = $this->assertHtmlPage($this->page('/dev/login', [], ['APP_ENV' => 'testing', 'DEMO_QUICK_LOGIN' => '1']), 200, self::copy('auth.demo.title'));
        $this->assertStringContainsString(self::copy('dev.warning'), $html);
        $this->assertStringContainsString('class="sidebar__link is-active" href="/dev/login"', $html, 'inside the developer dashboard');
        $this->assertStringContainsString(self::copy('auth.demo.pay_button'), $html);
        $this->assertStringContainsString('Chioma Okafor', $html);
        $this->assertStringContainsString('paydemo2@demo.iqskool.com', $html);
        if (str_contains($html, 'admin@demo.iqskool.com')) {   // with the demo seed loaded
            $this->assertStringContainsString(self::copy('auth.demo.group_staff'), $html);
        }
    }
}
