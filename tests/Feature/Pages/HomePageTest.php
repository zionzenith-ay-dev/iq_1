<?php
/**
 * IQSkool — Feature test for /: the home page from the client-approved design shows the typing hero, partner strip,
 * StudyMate and TechKids spotlights, Mind Games, featured courses with a level filter, the four platforms and the call to
 * action; the header has the home icon, the Products page, TechKids, Resource Hub, a search icon and the social bar.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class HomePageTest extends PageTestCase
{
    public function test_home_sections(): void
    {
        $html = $this->assertHtmlPage($this->page('/'), 200, self::copy('marketing.home.meta.title'));
        foreach (['marketing.home.hero.title', 'marketing.home.hero.subtitle', 'marketing.home.partner.cta', 'marketing.home.studymate.title',
                  'marketing.home.techkids.title', 'marketing.home.games.title', 'marketing.home.courses.title', 'marketing.home.platforms.title',
                  'marketing.home.ecosystem.title', 'marketing.home.cta_title'] as $k) {
            $this->assertStringContainsString(self::copy($k), $html, $k);
        }
        $this->assertStringContainsString('data-typing="' . e(implode('|', t_list('marketing.home.hero.words'))) . '"', $html);
        foreach (t_list('marketing.home.games.items') as $g) {
            $this->assertStringContainsString(e($g['title']), $html);
        }
        foreach (t_list('marketing.home.platforms.items') as $p) {
            $this->assertStringContainsString('href="/products#' . $p['code'] . '"', $html);
        }
        $this->assertStringContainsString('src="' . e(asset('js/home.js')) . '"', $html);
        $this->assertStringContainsString('href="' . e(asset('css/home.css')) . '"', $html);
    }

    public function test_featured_courses_have_a_level_filter(): void
    {
        $html = $this->page('/')['html'];
        if (!str_contains($html, 'course-tile')) {
            $this->assertStringContainsString(self::copy('marketing.home.courses.empty'), $html);
            return;
        }
        $this->assertMatchesRegularExpression('#<div class="course-filter"[^>]*data-course-filter hidden>#', $html, 'filter shows only with JavaScript');
        $this->assertSame(9, substr_count($html, 'class="course-tile"'));
        foreach (['beginner', 'intermediate', 'advanced'] as $level) {
            $this->assertStringContainsString('<li data-level="' . $level . '">', $html);
        }
    }

    public function test_header_nav_and_social_bar(): void
    {
        $html = $this->page('/')['html'];
        $this->assertStringContainsString('#i-home', $html, 'home icon');
        $this->assertStringContainsString('#i-search', $html, 'search icon');
        foreach (['/products', '/techkids', '/resource-hub', '/search'] as $href) {
            $this->assertStringContainsString('href="' . $href . '"', $html);
        }
        $this->assertStringNotContainsString('products-menu', $html, 'no Products drop-down any more');
        $this->assertStringContainsString('class="social-bar"', $html);
        $this->assertSame(5, substr_count($html, 'rel="noopener noreferrer"'));
        $this->assertStringContainsString(e(t('common.footer.powered')), $html);
    }

    public function test_seo_basics(): void
    {
        $html = $this->page('/')['html'];
        $this->assertStringContainsString('<link rel="canonical"', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringNotContainsString('noindex', $html);
    }
}
