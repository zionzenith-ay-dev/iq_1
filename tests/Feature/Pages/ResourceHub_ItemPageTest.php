<?php
/**
 * IQSkool — Feature test for /resource-hub/item: a published item shows its details and no affiliate link; affiliate items show the disclosure but link only for signed-in adults (SG-09) and are marked sponsored; unknown or malformed slugs are 404.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ResourceHub_ItemPageTest extends PageTestCase
{
    public function test_published_item(): void
    {
        $this->needsDatabase();
        $item = rh_item('sample-times-tables-adventure');
        $this->assertNotNull($item);
        $html = $this->assertHtmlPage($this->page('/resource-hub/item', ['slug' => $item['slug']]));
        $this->assertStringContainsString(e($item['title']), $html);
        $this->assertStringNotContainsString('affiliate-click', $html, 'an IQSkool item has no affiliate link');
    }

    public function test_affiliate_item_shows_disclosure_but_no_link_to_visitors(): void
    {
        $this->needsDatabase();
        $html = $this->assertHtmlPage($this->page('/resource-hub/item', ['slug' => 'sample-partner-coding-kit']));
        $this->assertStringContainsString(self::copy('marketing.resources.disclosure'), $html, 'the disclosure');
        $this->assertStringNotContainsString('affiliate-click', $html, 'SG-09: only signed-in adults get affiliate links');
        $this->assertStringContainsString(self::copy('marketing.resources.adults_only'), $html);
        $src = (string) file_get_contents(IQS_ROOT . '/public/resource-hub/item.php');
        $this->assertStringContainsString('rel="sponsored noopener"', $src, 'affiliate links are marked sponsored');
    }

    public function test_unknown_and_malformed_slugs_are_404(): void
    {
        $this->assertErrorPage($this->page('/resource-hub/item', ['slug' => 'no-such-item']), 404);
        $this->assertErrorPage($this->page('/resource-hub/item', ['slug' => '<x>']), 404);
    }
}
