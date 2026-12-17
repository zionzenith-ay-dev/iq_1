<?php
/**
 * IQSkool — Feature test for /studymate: the StudyMate landing page shows its hero, the class categories (Elementary, Junior
 * High School, Senior High School and A'Level, in place of "What you get"), a photo hero with sample app cards, why learners come back, how a topic works, the curricula, the first-term
 * journey, steps, outcomes and a link to its questions on /faq from marketing.studymate, and links to the waitlist and pricing.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Studymate_IndexPageTest extends PageTestCase
{
    public function test_landing_shows_hero_features_and_outcomes(): void
    {
        $html = $this->assertHtmlPage($this->page('/studymate'), 200, self::copy('marketing.studymate.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.studymate.hero.title'), $html);
        foreach (t_list('marketing.studymate.outcomes') as $o) {
            $this->assertStringContainsString(e($o), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('href="/pricing-v2"', $html);
    }

    public function test_class_categories_replace_what_you_get(): void
    {
        $html = $this->page('/studymate')['html'];
        $this->assertStringNotContainsString('id="what-you-get"', $html, '"What you get" is replaced by the class categories');
        $this->assertSame(1, substr_count($html, 'id="levels"'), 'one categories section (the home page links to #levels)');
        $this->assertStringContainsString(self::copy('marketing.studymate.categories.title'), $html);
        $names = array_column(t_list('marketing.studymate.categories.items'), 'name');
        $this->assertSame(['Elementary', 'Junior High School', 'Senior High School', 'A’Level'], $names);
        foreach ($names as $n) {
            $this->assertStringContainsString('class="class-cat__name">' . e($n) . '</h3>', $html);
        }
        $this->assertLessThan(strpos($html, 'id="inside"'), strpos($html, 'id="levels"'), 'categories come where "What you get" was');
    }

    public function test_links_every_level(): void
    {
        $this->needsDatabase();
        $html = $this->page('/studymate')['html'];
        foreach (['elementary', 'middle-school', 'high-school', 'a-level'] as $level) {
            $this->assertStringContainsString('href="/studymate/' . $level . '"', $html, $level);
        }
    }

    public function test_inside_a_topic_curricula_and_faq(): void
    {
        $html = $this->page('/studymate')['html'];
        $this->assertStringContainsString('id="inside"', $html);
        foreach (t_list('marketing.studymate.inside') as $s) {
            $this->assertStringContainsString(e($s['title']), $html);
        }
        $this->assertStringContainsString('id="curricula"', $html);
        $this->assertStringContainsString(self::copy('marketing.studymate.curricula_title'), $html);
        $this->assertStringContainsString('href="/faq#studymate"', $html, 'questions live on /faq');
        $this->assertStringContainsString('class="hero-media"', $html);
        foreach (['loop', 'journey'] as $part) {
            foreach (t_list("marketing.studymate.engage.$part") as $item) {
                $this->assertStringContainsString(e($item['title']), $html, $part);
            }
        }
    }

    public function test_studymate_photos_are_iqskools_own(): void
    {
        $html = $this->page('/studymate')['html'];
        foreach (['studymate', 'studymate-inside'] as $key) {
            $this->assertNull(config("page_photos.$key"), "$key is IQSkool’s own image, not fetched");
            $this->assertMatchesRegularExpression('#<img[^>]*src="/assets/img/pages/' . $key . '\.jpg"[^>]*data-fallback="/assets/img/pages/' . $key . '\.svg"#', $html);
        }
    }
}
