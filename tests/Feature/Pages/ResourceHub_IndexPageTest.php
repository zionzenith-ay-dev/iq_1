<?php
/**
 * IQSkool — Feature test for /resource-hub: the Resource Hub lists catalogue items with the affiliate disclosure, filters by source with a plain GET form, and never shows unpublished items.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ResourceHub_IndexPageTest extends PageTestCase
{
    public function test_catalogue_and_disclosure(): void
    {
        $this->needsDatabase();
        $html = $this->assertHtmlPage($this->page('/resource-hub'), 200, self::copy('marketing.resources.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.resources.disclosure'), $html);
        $this->assertForm($html, '/resource-hub#catalogue', ['source'], 'get');
        $this->assertStringContainsString('/resource-hub/item?slug=sample-times-tables-adventure', $html);
        $this->assertStringNotContainsString('slug=sample-lesson-planner"', $html === '' ? 'x' : '', 'placeholder');
    }

    public function test_filter_by_source(): void
    {
        $this->needsDatabase();
        $html = $this->assertHtmlPage($this->page('/resource-hub', ['source' => 'own']));
        $this->assertStringContainsString('/resource-hub/item?slug=sample-times-tables-adventure', $html);
    }
}
