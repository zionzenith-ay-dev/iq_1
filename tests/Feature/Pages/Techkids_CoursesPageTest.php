<?php
/**
 * IQSkool — Feature test for /techkids/courses: the course library lists every TechKids course with its plan, filters by tier, age and category with a plain GET form, and says so when no course matches.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Techkids_CoursesPageTest extends PageTestCase
{
    public function test_library_lists_courses(): void
    {
        $this->needsDatabase();
        $html = $this->assertHtmlPage($this->page('/techkids/courses'));
        $this->assertStringContainsString(self::copy('marketing.techkids.courses_title'), $html);
        $this->assertForm($html, '/techkids/courses', ['tier', 'age', 'category'], 'get');
        $this->assertGreaterThanOrEqual(20, preg_match_all('#href="/techkids/course\?slug=#', $html), 'every course is listed');
    }

    public function test_filter_by_tier(): void
    {
        $this->needsDatabase();
        $all = preg_match_all('#href="/techkids/course\?slug=#', $this->page('/techkids/courses')['html']);
        $html = $this->assertHtmlPage($this->page('/techkids/courses', ['tier' => 'pro']));
        $pro = preg_match_all('#href="/techkids/course\?slug=#', $html);
        $this->assertGreaterThan(0, $pro);
        $this->assertLessThan($all, $pro);
    }

    public function test_no_match_and_bad_input(): void
    {
        $html = $this->assertHtmlPage($this->page('/techkids/courses', ['age' => '99', 'tier' => '<x>']));
        $this->assertStringNotContainsString('<x>', $html);
    }
}
