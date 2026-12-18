<?php
/**
 * IQSkool — the light/dark theme choice (iq_theme cookie, theme.js): light is the default whatever the device setting,
 * only "light" or "dark" is honoured, and the layouts put it on <html data-theme> so it applies before the page paints.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ThemePrefTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_COOKIE['iq_theme']);
    }

    public function test_light_is_the_default(): void
    {
        unset($_COOKIE['iq_theme']);
        $this->assertNull(theme_pref());
        $this->assertSame(' data-theme="light"', theme_attr());
    }

    public function test_saved_choice_sets_the_html_attribute(): void
    {
        foreach (['light', 'dark'] as $t) {
            $_COOKIE['iq_theme'] = $t;
            $this->assertSame($t, theme_pref());
            $this->assertSame(' data-theme="' . $t . '"', theme_attr());
        }
    }

    public function test_ignores_anything_else(): void
    {
        foreach (['', 'blue', '"><script>', 'DARK', ['dark']] as $bad) {
            $_COOKIE['iq_theme'] = $bad;
            $this->assertNull(theme_pref());
            $this->assertSame(' data-theme="light"', theme_attr());
        }
    }

    public function test_both_layouts_load_the_switch(): void
    {
        $root = dirname(__DIR__, 2);
        foreach (glob("$root/public/assets/css/*.css") ?: [] as $file) {
            $this->assertStringNotContainsString('prefers-color-scheme', (string) file_get_contents($file), basename($file) . ': dark only when chosen');
        }
        foreach (['templates/header.php', 'templates/dashboard-layout.php'] as $layout) {
            $src = (string) file_get_contents("$root/$layout");
            $this->assertStringContainsString('<html lang="en"<?= theme_attr() ?>>', $src, $layout);
            $this->assertStringContainsString("asset('js/theme.js')", $src, $layout);
        }
        $this->assertStringContainsString("view('partials/theme-toggle'", (string) file_get_contents("$root/templates/dashboard-topbar.php"));
        $css = (string) file_get_contents("$root/public/assets/css/tokens.css");
        $this->assertStringContainsString(':root[data-theme="dark"] {', $css, 'dark tokens apply when chosen');
        $this->assertStringNotContainsString('prefers-color-scheme', $css, 'light by default, whatever the device setting');
    }
}
