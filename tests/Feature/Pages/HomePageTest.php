<?php
/**
 * IQSkool — Feature test for /: the home page from the second client-approved design shows the typing hero with its
 * illustration, partner strip, numbers band, regions, StudyMate and TechKids spotlights, the course library sample with a
 * level filter and a link to every course on the TechKids page, what's next, pricing with the course finder, promises and FAQ, the why-these-two
 * banner, three audiences and the call to action; every home image is self-hosted and exists; the header has the home
 * icon, StudyMate, TechKids, MindGames, Resources, Pricing and the EdNet Lab menu (Parents, Schools, Teachers; no "Ed-Tech", "For",
 * "Hub" or Products), a search icon, the light/dark theme switch and the social bar; every plan shows in its coloured price card
 * (from the built-in price book when the database is down); the footer has Products, the newsletter box
 * and a dialable phone link. Also: the finder's ?slug= jump and the newsletter ?email= prefill.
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
        foreach (['hero.title', 'hero.subtitle', 'hero.badge', 'partner.cta', 'stats_title', 'regions.lead', 'studymate.title', 'techkids.title',
                  'courses.title', 'tracks.title', 'pricing.title', 'pricing.finder_title', 'promises.title', 'faq_title',
                  'why.title', 'audiences.title', 'cta_title'] as $k) {
            $this->assertStringContainsString(self::copy("marketing.home.$k"), $html, $k);
        }
        $this->assertStringContainsString('data-typing="' . e(implode('|', t_list('marketing.home.hero.words'))) . '"', $html);
        $this->assertStringContainsString('href="/roadmap"', $html, '"See what\'s next" and the footer go to the roadmap page');
        $this->assertStringNotContainsString('id="whats-next"', $html, 'the roadmap moved to /roadmap');
        foreach (t_list('marketing.home.faq') as $f) {
            $this->assertStringContainsString(e($f['q']), $html);
        }
        foreach (t_list('marketing.home.audiences.items') as $a) {
            $this->assertStringContainsString('href="' . $a['url'] . '"', $html);
        }
        $this->assertStringContainsString('src="' . e(asset('js/home.js')) . '"', $html);
        $this->assertStringContainsString('href="' . e(asset('css/home.css')) . '"', $html);
    }

    public function test_home_images_are_self_hosted_and_exist(): void
    {
        $html = $this->page('/')['html'];
        preg_match_all('#<img\b[^>]*>#', $html, $imgs);
        $this->assertNotEmpty($imgs[0]);
        foreach ($imgs[0] as $img) {
            $this->assertMatchesRegularExpression('#src="(/assets/img/home/[a-z0-9-]+\.(?:svg|jpg)|/assets/img/courses/[a-z0-9-]+\.jpg|https://images\.unsplash\.com/[^"]+)"#', $img, 'home images: illustrations, self-hosted photos or (before fetch-course-images) Unsplash');
            $this->assertMatchesRegularExpression('#\balt="#', $img, 'every image has alt text (empty when decorative)');
            $this->assertMatchesRegularExpression('#width="\d+" height="\d+"#', $img, 'size set to avoid layout shift');
            foreach (['src', 'data-fallback'] as $attr) {
                if (preg_match('#\b' . $attr . '="(/[^"]+)"#', $img, $m)) {
                    $this->assertFileExists(dirname(__DIR__, 3) . '/public' . $m[1]);
                }
            }
        }
    }

    public function test_hero_and_spotlights_use_self_hosted_photos_with_fallbacks(): void
    {
        $html = $this->page('/')['html'];
        foreach (array_keys((array) config('home_photos')) as $key) {
            $this->assertFileExists(dirname(__DIR__, 3) . "/public/assets/img/home/$key.jpg", "run scripts/fetch-course-images.php for $key");
            $this->assertMatchesRegularExpression('#<img[^>]*src="/assets/img/home/' . $key . '\.jpg"[^>]*data-fallback="/assets/img/home/' . $key . '\.svg"#', $html);
        }
        $this->assertStringContainsString(self::copy('marketing.home.pricing.badge_pro'), $html);
        $this->assertStringContainsString(self::copy('marketing.home.pricing.groups_title'), $html);
        $this->assertStringContainsString('<details class="faq__item" open>', $html, 'first FAQ answer shows, as in the design');
    }

    public function test_twelve_skill_tracks_with_photos(): void
    {
        $html = $this->page('/')['html'];
        $section = substr($html, (int) strpos($html, 'id="tracks"'), (int) strpos($html, 'id="pricing"') - (int) strpos($html, 'id="tracks"'));
        $this->assertSame(12, substr_count($section, 'class="track-card"'));
        foreach (array_slice(array_keys(techkids_tracks()), 0, 12) as $key) {
            $this->assertStringContainsString('id="track-' . $key . '"', $section);
            $this->assertStringContainsString('src="' . e(techkids_track_image($key)) . '"', $section);
        }
        $this->assertStringContainsString('href="/techkids#tracks"', $section);
    }

    public function test_regions_include_the_diaspora(): void
    {
        $this->assertStringContainsString(e('Diaspora (US, UK, CA, EU and more)'), $this->page('/')['html']);
    }

    public function test_course_library_filter_and_link(): void
    {
        $html = $this->page('/')['html'];
        if (!str_contains($html, 'class="course-tile"')) {
            $this->assertStringContainsString(self::copy('marketing.home.courses.empty'), $html);
            return;
        }
        $this->assertMatchesRegularExpression('#<div class="course-filter"[^>]*data-course-filter hidden>#', $html, 'filter shows only with JavaScript');
        $this->assertSame(9, substr_count($html, 'class="course-tile"'));
        foreach (['beginner', 'intermediate', 'advanced'] as $level) {
            $this->assertStringContainsString('<li data-level="' . $level . '">', $html);
        }
        $this->assertStringContainsString('href="/techkids#courses"', $html, '"View all courses" goes to every course on the TechKids page');
        $this->assertStringNotContainsString('<dialog', $html);
        preg_match_all('#<img src="([^"]+)"#', substr($html, (int) strpos($html, 'class="course-grid"')), $m);
        $this->assertCount(9, array_unique(array_slice($m[1], 0, 9)), 'each featured course has its own photo');
    }

    public function test_pricing_finder_and_plans(): void
    {
        $html = $this->page('/')['html'];
        $this->assertForm($html, '/techkids/courses', ['age', 'tier'], 'get');
        $this->assertLabelsMatchFields($html);
        $this->assertStringContainsString(self::copy('marketing.pricing.free_price'), $html, 'Free plan card');
        $this->assertStringContainsString('href="/pricing"', $html);
        foreach (catalog_plans_safe((string) config('app.region')) as $plan) {
            $this->assertStringContainsString('>' . e($plan['name']) . '</h3>', $html, "every plan is on the home page: {$plan['name']}");
            $this->assertStringContainsString('price-card--' . str_replace('_', '-', substr((string) strrchr('.' . $plan['code'], '.'), 1)), $html, "{$plan['name']} has its coloured card");
            foreach ($plan['code'] === 'seat.school' || $plan['code'] === 'plan.free' ? [] : [3, 6, 12] as $n) {
                $this->assertMatchesRegularExpression('#data-tenure="' . $n . '"#', $html, "{$plan['name']} has a $n-month price");
            }
        }
    }

    public function test_plans_show_without_the_database(): void
    {
        $html = $this->page('/', [], ['DB_HOST' => '127.0.0.1', 'DB_PORT' => '1'])['html'];
        foreach (['Free', 'Pro', 'Elite', 'Genius', 'Family', 'Family Plus', 'Teacher Pro', 'School'] as $name) {
            $this->assertStringContainsString('<h3 class="price-card__name">' . e($name) . '</h3>', $html, "$name shows from the built-in price book");
        }
        $this->assertStringContainsString(e(format_money(450000, 'NGN')), $html, 'Pro: ₦4,500 a month');
    }

    public function test_finder_course_jump_ignores_unknown_slugs(): void
    {
        $r = $this->page('/techkids/courses', ['slug' => 'no-such-course']);
        $this->assertSame(200, $r['status']);
        $r = $this->page('/techkids/courses', ['slug' => '../etc']);
        $this->assertSame(200, $r['status']);
    }

    public function test_finder_course_jump_goes_to_the_course(): void
    {
        $this->needsDatabase();
        $this->assertRedirect($this->page('/techkids/courses', ['slug' => 'python', 'age' => '', 'tier' => '']), '/techkids/course?slug=python');
    }

    public function test_header_nav_and_social_bar(): void
    {
        $html = $this->page('/');
        $html = $html['html'];
        $header = substr($html, (int) strpos($html, '<header'), (int) strpos($html, '<main') - (int) strpos($html, '<header'));
        $this->assertStringContainsString('#i-home', $header, 'home icon');
        $this->assertStringContainsString('#i-search', $header, 'search icon');
        foreach (['/studymate', '/techkids', '/mindgames', '/resource-hub', '/pricing'] as $href) {
            $this->assertStringContainsString('<a class="site-nav__link" href="' . $href . '"', $header, "main menu: $href");
        }
        $this->assertStringContainsString('<details class="nav-menu" data-nav-menu>', $header, 'EdNet Lab drop-down');
        $this->assertStringContainsString(e(self::copy('common.nav.ednet_lab')), $header);
        foreach (['/parents', '/schools', '/teachers', '/ednet'] as $href) {
            $this->assertStringContainsString('href="' . $href . '"', $header, "EdNet Lab: $href");
        }
        $this->assertStringNotContainsString('href="/products"', $header, 'Products moved to the footer');
        $this->assertStringContainsString('<a href="/products">', substr($html, (int) strpos($html, '<footer')), 'the footer links to every product');
        foreach (['Ed-Tech', '>For parents<', '>Resource Hub</a>'] as $gone) {
            $this->assertStringNotContainsString($gone, $header, "clean nav: no \"$gone\"");
        }
        $this->assertStringContainsString('data-theme-toggle', $header, 'light/dark switch');
        $this->assertStringContainsString('src="' . e(asset('js/theme.js')) . '"', $html);
        $this->assertStringNotContainsString('data-theme=', substr($html, 0, (int) strpos($html, '<head')), 'no saved theme: follow the device');
        $this->assertStringContainsString('class="social-bar"', $html);
        $this->assertSame(5, substr_count($html, 'rel="noopener noreferrer"'));
    }

    public function test_footer_contact_and_newsletter(): void
    {
        $html = $this->page('/')['html'];
        $phone = (string) config('app.support_phone');
        $this->assertStringContainsString(e($phone), $html);
        $this->assertMatchesRegularExpression('#href="tel:\+\d{8,15}"#', $html, 'dialable number without "(0)", spaces or brackets');
        if ($phone === '+234 (0)80 3066 0006') {
            $this->assertStringContainsString('href="tel:+2348030660006"', $html);
        }
        $this->assertForm($html, '/newsletter', ['email'], 'get');
        $this->assertStringContainsString('href="/contact?topic=tutoring"', $html, 'Get an eTutor goes to a working page');
        $this->assertStringContainsString(e(t('common.footer.powered')), $html);
    }

    public function test_newsletter_prefills_a_valid_email_only(): void
    {
        $this->assertStringContainsString('value="pat@example.com"', $this->page('/newsletter', ['email' => 'pat@example.com'])['html']);
        $html = $this->page('/newsletter', ['email' => '"><script>x</script>'])['html'];
        $this->assertStringNotContainsString('<script>x', $html);
    }

    public function test_seo_basics(): void
    {
        $html = $this->page('/')['html'];
        $this->assertStringContainsString('<link rel="canonical"', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringNotContainsString('noindex', $html);
    }

    public function test_canonical_keeps_the_slug(): void
    {
        $html = $this->page('/techkids/course', ['slug' => 'python'])['html'];
        $this->assertMatchesRegularExpression('#<link rel="canonical" href="[^"]*/techkids/course\?slug=python">#', $html);
    }
}
