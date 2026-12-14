<?php
/**
 * IQSkool — Feature test for /schools: the old EdNet schools page now lives in the EdNet hub, so it redirects to its tab
 * (/ednet?tab=schools). The tab's content is tested in EdnetPageTest. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class SchoolsPageTest extends PageTestCase
{
    public function test_redirects_to_its_ednet_tab(): void
    {
        $this->assertRedirect($this->page('/schools'), '/ednet?tab=schools');
        $this->assertStringContainsString('id="ednet-schools" value="schools" checked', $this->page('/ednet', ['tab' => 'schools'])['html']);
    }
}
