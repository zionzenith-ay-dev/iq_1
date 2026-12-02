<?php
/**
 * IQSkool — Feature test for /etutor/join: without a code, or with an unknown one, the page explains it and offers a box
 * for the code; it never reveals anything about educators. The full join journey (sign-up through a link, choosing the
 * child, class checkout) is in scripts/auth-smoke.php §33. Renders the real page and runs the shared layout checks. Step 2.4
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Etutor_JoinPageTest extends PageTestCase
{
    public function test_join_page_without_a_valid_code(): void
    {
        foreach (['/etutor/join', '/etutor/join?code=ZZZZZZZZZZ', '/etutor/join?code=%3Cscript%3E'] as $url) {
            $html = $this->assertHtmlPage($this->page($url), 200, self::copy('etutor.join_title'));
            $this->assertStringContainsString(self::copy('etutor.link_not_found'), $html, $url);
            $this->assertStringContainsString('name="code"', $html, 'a box to type the code');
            $this->assertStringNotContainsString('/handlers/etutor-join', $html, 'nothing to join without a valid link');
            $this->assertStringNotContainsString('<script>', $html);
        }
    }
}
