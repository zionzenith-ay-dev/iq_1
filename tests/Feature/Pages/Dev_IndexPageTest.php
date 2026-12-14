<?php
/**
 * IQSkool — Feature test for /dev, the developer hub: never in production; on staging closed without a developer key
 * and, with one, asks for it before showing anything; open on local and test machines with the demo credentials,
 * walkthroughs and facts about the machine. The sign-in page links to it only where it exists. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Dev_IndexPageTest extends PageTestCase
{
    public function test_never_in_production_and_closed_on_staging_without_a_key(): void
    {
        $this->assertErrorPage($this->page('/dev', [], ['APP_ENV' => 'production', 'DEMO_QUICK_LOGIN' => '1', 'DEV_ACCESS_KEY' => str_repeat('k', 24)]), 404);
        $this->assertErrorPage($this->page('/dev', [], ['APP_ENV' => 'staging', 'DEMO_QUICK_LOGIN' => '1']), 404);
        $login = $this->page('/login', [], ['APP_ENV' => 'production'])['html'];
        $this->assertStringNotContainsString('href="/dev"', $login, 'no developer link in production');
        $this->assertStringNotContainsString('IQSkool-Demo-2026', $login);
    }

    public function test_staging_asks_for_the_key_and_shows_no_demo_details(): void
    {
        $html = $this->assertHtmlPage($this->page('/dev', [], ['APP_ENV' => 'staging', 'DEMO_QUICK_LOGIN' => '1', 'DEV_ACCESS_KEY' => str_repeat('k', 24)]), 200, self::copy('dev.title'));
        $this->assertStringContainsString(self::copy('dev.unlock_title'), $html);
        $this->assertStringContainsString('name="key"', $html);
        $this->assertStringNotContainsString('IQSkool-Demo-2026', $html);
        $this->assertStringNotContainsString('action="/dev/login"', $html);
    }

    public function test_local_machines_show_the_hub_and_a_quiet_link_on_the_sign_in_page(): void
    {
        $this->needsDatabase();
        $html = $this->assertHtmlPage($this->page('/dev', [], ['APP_ENV' => 'testing', 'DEMO_QUICK_LOGIN' => '1']), 200, self::copy('dev.title'));
        $this->assertStringContainsString('IQSkool-Demo-2026', $html);
        $this->assertStringContainsString('action="/dev/login"', $html, 'the demo role buttons');
        foreach (['/dev/login', '/dev/environment', '/developers'] as $href) {
            $this->assertStringContainsString('href="' . $href . '"', $html, "dashboard menu: $href");
        }
        foreach (dev_guides() as $slug => $g) {
            $this->assertStringContainsString('href="/dev/guides?doc=' . $slug . '"', $html, "guide in the menu: $slug");
        }
        $env = $this->assertHtmlPage($this->page('/dev/environment', [], ['APP_ENV' => 'testing', 'DEMO_QUICK_LOGIN' => '1']), 200, self::copy('dev.nav.environment'));
        $this->assertStringContainsString(self::copy('dev.env_title'), $env);
        $login = $this->page('/login', [], ['APP_ENV' => 'testing', 'DEMO_QUICK_LOGIN' => '1'])['html'];
        $this->assertStringContainsString('href="/dev"', $login);
        $this->assertStringNotContainsString('demo-panel', $login, 'no demo buttons on the sign-in page');
        $this->assertStringNotContainsString('IQSkool-Demo-2026', $login);
    }
}
