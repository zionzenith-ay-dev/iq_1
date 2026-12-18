<?php
/**
 * IQSkool — Feature test for /techkids: the TechKids landing page shows its hero, features, steps and outcomes from marketing.techkids,
 * the 24 skill tracks with photos (courses or "coming soon"), then "What you get" — no course library section and no plan-inclusion
 * line, since each course has its own fee from the price book (shown on the course, its card and /pricing#course-fees).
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
        $this->assertStringContainsString('href="/pricing-v2"', $html);
    }

    public function test_no_course_library_section_and_no_plan_inclusion_line(): void
    {
        $html = $this->page('/techkids')['html'];
        $this->assertStringNotContainsString('id="courses"', $html, 'the course library section was removed (PL-061)');
        $this->assertStringNotContainsString('class="card card--course"', $html);
        $this->assertStringNotContainsString(self::copy('marketing.module.plans_title'), $html, 'no "Included in" plans line: each course has its own fee');
        $this->assertNull(trans_raw('marketing.techkids.plans'));
        $this->assertStringContainsString(self::copy('marketing.techkids.fees.title'), $html);
        $this->assertStringContainsString('href="/pricing#course-fees"', $html);
        $this->assertGreaterThan(strpos($html, 'id="tracks"'), strpos($html, 'id="what-you-get"'), '"What you get" follows the skill tracks');
    }

    public function test_other_module_pages_keep_what_you_get_first(): void
    {
        $html = $this->page('/mindgames')['html'];
        $this->assertLessThan(strpos($html, 'id="leaderboards"'), strpos($html, 'id="what-you-get"'));
    }

    public function test_course_fees_come_from_the_price_book(): void
    {
        $this->needsDatabase();
        $courses = techkids_courses();
        $this->assertCount(23, $courses);
        foreach ($courses as $c) {
            $row = db_one("SELECT pr.amount_minor FROM cat_products p JOIN cat_prices pr ON pr.product_id = p.id
                            WHERE p.code = ? AND p.kind = 'course_addon' AND pr.region_code = 'NG' AND pr.billing_interval = 'one_time'", ['techkids.' . $c['slug']]);
            $this->assertNotNull($row, "{$c['slug']} has its own fee");
            $this->assertSame((int) $row['amount_minor'], (int) $c['fee_minor'], $c['slug']);
        }
        $python = techkids_course('python');
        $this->assertSame('₦50,000', techkids_fee_label($python['fee_minor']), 'the client\'s fee for Python (Pro-1)');
        $this->assertSame('Pro-1', techkids_level_label($python));
        $this->assertSame('₦25,000', techkids_fee_label(techkids_course('computer-literacy')['fee_minor']));
        $this->assertSame('Elite-2', techkids_level_label(techkids_course('game-development')));
        $this->assertSame('Genius', techkids_level_label(techkids_course('web3')));
        $this->assertSame('₦100,000', techkids_fee_label(techkids_course('web3')['fee_minor']));
        $html = $this->page('/techkids/course', ['slug' => 'python'])['html'];
        $this->assertStringContainsString('₦50,000', $html);
        $this->assertStringContainsString('Pro-1', $html);
        $this->assertStringContainsString(self::copy('marketing.techkids.fee_label'), $html);
        $list = $this->page('/techkids/courses')['html'];
        $this->assertSame(23, substr_count($list, 'class="card__fee"'), 'every course card shows its fee');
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
        $this->assertSame($coming, substr_count($html, 'class="card__ribbon"'), 'tracks without a course say "coming soon"');
        $this->assertSame(24, substr_count($html, 'class="card card--course card--track"'), 'track cards use the course library card format (PL-069)');
    }

    public function test_track_cards_show_course_fees_like_the_library(): void
    {
        $this->needsDatabase();
        $html = $this->page('/techkids')['html'];
        $live = count(array_filter((array) config('techkids_tracks'), fn ($t) => $t['courses'] !== []));
        $this->assertSame($live, substr_count($html, 'class="card__fee"'), 'every track with a course shows a fee');
        $this->assertStringContainsString('href="/techkids/course?slug=python"', $html);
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
