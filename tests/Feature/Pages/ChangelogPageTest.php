<?php
/**
 * IQSkool — Feature test for /changelog: every release-notes entry from the copy file is shown with its date and items.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ChangelogPageTest extends PageTestCase
{
    public function test_shows_every_entry(): void
    {
        $html = $this->assertHtmlPage($this->page('/changelog'), 200, self::copy('marketing.changelog.meta.title'));
        $entries = t_list('marketing.changelog.entries');
        $this->assertNotEmpty($entries);
        foreach ($entries as $entry) {
            $this->assertStringContainsString(e($entry['date']), $html);
            foreach ($entry['items'] as $item) {
                $this->assertStringContainsString(e($item), $html);
            }
        }
    }
}
