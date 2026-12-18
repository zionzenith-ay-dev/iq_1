<?php
/**
 * IQSkool — Feature test for /parents: the old EdNet parents page now lives in the EdNet hub, so it redirects to its tab
 * (/ednet?tab=parents). The tab's content is tested in EdnetPageTest. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ParentsPageTest extends PageTestCase
{
    public function test_redirects_to_its_ednet_tab(): void
    {
        $this->assertRedirect($this->page('/parents'), '/ednet?tab=parents');
        $this->assertStringContainsString('id="ednet-parents" value="parents" checked', $this->page('/ednet', ['tab' => 'parents'])['html']);
    }
}
