<?php
/**
 * IQSkool — Feature test for /teachers: the old EdNet teachers page now lives in the EdNet hub, so it redirects to its tab
 * (/ednet?tab=teachers). The tab's content is tested in EdnetPageTest. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class TeachersPageTest extends PageTestCase
{
    public function test_redirects_to_its_ednet_tab(): void
    {
        $this->assertRedirect($this->page('/teachers'), '/ednet?tab=teachers');
        $this->assertStringContainsString('id="ednet-teachers" value="teachers" checked', $this->page('/ednet', ['tab' => 'teachers'])['html']);
    }
}
