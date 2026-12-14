<?php
/**
 * IQSkool — Feature test for /techkids: the TechKids landing page shows its hero, features, steps and outcomes from marketing.techkids,
 * the 24 skill tracks with photos (courses or "coming soon"), every course with a photo (#courses), then "What you get" after the
 * courses, and links to the waitlist and pricing.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Techkids_IndexPageTest extends PageTestCase
{
    public function test_landing_shows_hero_features_and_outcomes(): void
    {
        $html = $this->assertHtmlPage($this->page('/techkids'), 200, self::copy('marketing.techkids.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.techkids.hero.title'), $html);
        foreach (t_list('marketing.techkids.features') as $f) {
            $this->assertStringContainsString(e($f['title']), $html);
        }
        foreach (t_list('marketing.techkids.outcomes') as $o) {
            $this->assertStringContainsString(e($o), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('href="/pricing"', $html);
    }

    public function test_what_you_get_comes_after_the_courses(): void
    {
        $html = $this->page('/techkids')['html'];
        $courses = strpos($html, 'id="courses"');
        $features = strpos($html, 'id="what-you-get"');
        $this->assertNotFalse($courses);
        $this->assertNotFalse($features);
        $this->assertGreaterThan($courses, $features, '"What you get" follows the course list');
        $this->assertGreaterThan(strpos($html, 'id="tracks"'), $courses);
    }

    public function test_other_module_pages_keep_what_you_get_first(): void
    {
        $html = $this->page('/mindgames')['html'];
        $this->assertLessThan(strpos($html, 'id="mg-olympiad"'), strpos($html, 'id="what-you-get"'));
    }

    public function test_shows_courses_and_links_to_the_library(): void
    {
        $this->needsDatabase();
        $html = $this->page('/techkids')['html'];
        $this->assertStringContainsString('id="courses"', $html, 'target of the home page\'s "View all courses"');
        $this->assertStringContainsString('href="/techkids/courses"', $html);
        $n = count(techkids_courses());
        $this->assertStringContainsString(self::copy('marketing.techkids.all_courses_title', ['n' => $n]), $html);
        $this->assertSame($n, substr_count($html, 'class="card card--course"'), 'every course is listed');
    }

    public function test_shows_all_24_skill_tracks_with_photos(): void
    {
        $html = $this->page('/techkids')['html'];
        $tracks = (array) config('techkids_tracks');
        $this->assertCount(24, $tracks);
        foreach ($tracks as $key => $track) {
            $this->assertStringContainsString('id="track-' . $key . '"', $html);
            $this->assertStringContainsString(self::copy("marketing.techkids.tracks.items.$key"), $html);
            $this->assertStringContainsString('src="' . e(techkids_track_image($key)) . '"', $html);
        }
        $coming = count(array_filter($tracks, fn ($t) => $t['courses'] === []));
        $this->assertSame($coming, substr_count($html, 'class="track-card__ribbon"'), 'tracks without a course say "coming soon"');
    }

    public function test_every_track_course_exists(): void
    {
        $this->needsDatabase();
        $slugs = array_column(techkids_courses(), 'slug');
        $used = [];
        foreach ((array) config('techkids_tracks') as $key => $track) {
            foreach ($track['courses'] as $slug) {
                $this->assertContains($slug, $slugs, "track $key lists a published course");
                $used[] = $slug;
            }
        }
        $this->assertSame([], array_values(array_diff($slugs, $used)), 'every course belongs to a track (and so has a photo)');
    }

    public function test_photo_hero_loop_and_journey_like_the_other_product_pages(): void
    {
        $html = $this->page('/techkids')['html'];
        $this->assertMatchesRegularExpression('#<img[^>]*src="/assets/img/pages/techkids\.jpg"[^>]*alt="[^"]{20,}"#', $html, 'the learner-in-headphones photo');
        $this->assertStringContainsString(self::copy('marketing.module.sample'), $html, 'sample app cards are labelled');
        foreach (['loop_title', 'journey_title'] as $k) {
            $this->assertStringContainsString(self::copy("marketing.techkids.engage.$k"), $html, $k);
        }
        $this->assertSame(4, substr_count($html, 'class="engage-loop__item'), 'four reasons to come back');
    }
}
