<?php
/**
 * IQSkool — Feature test for /dev/oauth: the fake identity provider exists only on a local machine with AUTH_DEVMOCK=1; everywhere else it is a 404.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Dev_OauthPageTest extends PageTestCase
{
    public function test_404_outside_local(): void
    {
        $this->assertErrorPage($this->page('/dev/oauth', [], ['APP_ENV' => 'testing']), 404);
        $this->assertErrorPage($this->page('/dev/oauth', [], ['APP_ENV' => 'production', 'AUTH_DEVMOCK' => '1']), 404);
    }

    public function test_local_mock_form(): void
    {
        $html = $this->assertHtmlPage($this->page('/dev/oauth', ['state' => 's1'], ['APP_ENV' => 'local', 'AUTH_DEVMOCK' => '1']));
        $this->assertForm($html, '/dev/oauth', ['state', 'email', 'name'], 'get');
        $this->assertStringContainsString('value="s1"', $html);
    }
}
