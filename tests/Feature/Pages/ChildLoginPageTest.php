<?php
/**
 * IQSkool — Feature test for /child-login: on a device a parent has not set up, children are told to ask a grown-up and no sign-in form is shown; the PIN form is only shown on a registered device.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ChildLoginPageTest extends PageTestCase
{
    public function test_unregistered_device(): void
    {
        $html = $this->assertHtmlPage($this->page('/child-login'));
        $this->assertStringNotContainsString('/handlers/child-login', $html, 'no PIN form without a registered device');
        $this->assertStringContainsString('href="/login"', $html);
    }

    public function test_pin_form_posts_with_csrf(): void
    {
        $src = (string) file_get_contents(IQS_ROOT . '/public/child-login.php');
        $this->assertStringContainsString('/handlers/child-login', $src);
        $this->assertStringContainsString('csrf_field()', $src);
    }
}
