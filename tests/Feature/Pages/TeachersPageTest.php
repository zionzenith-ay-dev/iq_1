<?php
/**
 * IQSkool — Feature test for /teachers: the teachers page shows the problems it solves, the solutions and the steps, and ends with the call to action.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class TeachersPageTest extends PageTestCase
{
    public function test_audience_page(): void
    {
        $html = $this->assertHtmlPage($this->page('/teachers'), 200, self::copy('marketing.teachers.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.teachers.title'), $html);
        foreach (['problems', 'solutions'] as $part) {
            foreach (t_list("marketing.teachers.$part") as $item) {
                $this->assertStringContainsString(e(is_array($item) ? $item['title'] : $item), $html);
            }
        }
        $this->assertStringContainsString(self::copy('marketing.home.cta_title'), $html);
    }
}
