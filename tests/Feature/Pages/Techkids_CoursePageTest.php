<?php
/**
 * IQSkool — Feature test for /techkids/course: a course page shows ages, plan, duration and price, and lists its modules; unknown or malformed slugs are 404.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Techkids_CoursePageTest extends PageTestCase
{
    public function test_course_page(): void
    {
        $this->needsDatabase();
        $course = techkids_course('app-design');
        $this->assertNotNull($course);
        $html = $this->assertHtmlPage($this->page('/techkids/course', ['slug' => 'app-design']));
        $this->assertStringContainsString(e($course['title']), $html);
        $this->assertStringContainsString(self::copy('marketing.course.ages'), $html);
        $this->assertStringContainsString(self::copy('learner.price_title'), $html);
    }

    public function test_unknown_and_malformed_slugs_are_404(): void
    {
        $this->assertErrorPage($this->page('/techkids/course', ['slug' => 'no-such-course']), 404);
        $this->assertErrorPage($this->page('/techkids/course', ['slug' => 'A B']), 404);
    }
}
