<?php
/**
 * IQSkool — Feature test for /schools: the schools page shows what IQSkool solves for schools and a demo-request form posting to the CSRF-protected handler.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class SchoolsPageTest extends PageTestCase
{
    public function test_page_and_demo_form(): void
    {
        $html = $this->assertHtmlPage($this->page('/schools'), 200, self::copy('marketing.schools.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.schools.form_title'), $html);
        $this->assertForm($html, '/handlers/school-demo-request', ['name', 'email', 'phone', 'organisation', 'role', 'learners_count', 'message', 'website']);
        $this->assertLabelsMatchFields($html);
    }
}
