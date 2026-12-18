<?php
/**
 * IQSkool — Feature test for /: the home page from the second client-approved design shows the typing hero with its
 * illustration, partner strip, numbers band, regions, StudyMate and TechKids spotlights, the course library sample with a
 * level filter, each course's own fee and a link to the course library, what's next (no course finder and no price cards: they live on /pricing), promises and a link to the FAQ page, the why-these-two
 * banner, three audiences and the call to action; every home image is self-hosted and exists; the header has the home
 * icon, then StudyMate, MindGames, TechKids, Resources, EdNet and Pricing (no "Ed-Tech", "For", "Hub" or Products; no
 * search icon — search is the last icon of the floating social bar), the light/dark theme switch (light by default) and the social bar; the footer has
 * a one-line newsletter, Products (Q-fit Academy and the other new features, but not the main-menu products), Services,
 * Company (with the FAQ) and Contact us with a dialable phone link (and no search link); the header has the Q-fit Academy belt icon. Also: the course library's ?slug= jump and the newsletter ?email= prefill.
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
                  'courses.title', 'promises.title',
                  'why.title', 'audiences.title', 'cta_title'] as $k) {
            $this->assertStringContainsString(self::copy("marketing.home.$k"), $html, $k);
        }
        $this->assertStringContainsString('data-typing="' . e(implode('|', t_list('marketing.home.hero.words'))) . '"', $html);
        $this->assertStringContainsString('href="/roadmap"', $html, '"See what\'s next" and the footer go to the roadmap page');
        $this->assertStringNotContainsString('id="whats-next"', $html, 'the roadmap moved to /roadmap');
        foreach (t_list('marketing.home.faq') as $f) {
            $this->assertStringNotContainsString(e($f['q']), $html, 'questions live on /faq');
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
        foreach (['studymate', 'techkids'] as $own) {
            $this->assertNull(config("home_photos.$own"), "the $own photo is IQSkool’s own image, not fetched");
            $this->assertMatchesRegularExpression('#<img[^>]*src="/assets/img/home/' . $own . '\.jpg"#', $html);
        }
        $this->assertStringNotContainsString('class="faq__item"', $html, 'questions live on /faq');
        $this->assertStringContainsString('href="/faq#home"', $html);
    }

    public function test_skill_tracks_section_is_not_on_the_home_page(): void
    {
        $html = $this->page('/')['html'];
        $this->assertStringNotContainsString('id="tracks"', $html, 'the TechKids skill tracks live on /techkids (PL-066)');
        $this->assertStringNotContainsString('class="track-card"', $html);
        $this->assertStringNotContainsString('Popular TechKids skill tracks', $html);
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
        $this->assertStringContainsString('href="/techkids/courses"', $html, '"View all courses" goes to the course library');
        $this->assertStringNotContainsString('/techkids#courses', $html, 'the TechKids page has no #courses section any more');
        if (db_available()) {
            $this->assertSame(9, preg_match_all('#₦[0-9,]+ course</span>#u', substr($html, (int) strpos($html, 'class="course-grid"'))), 'each tile shows the course\'s own fee');
        }
        $this->assertStringNotContainsString('<dialog', $html);
        preg_match_all('#<img src="([^"]+)"#', substr($html, (int) strpos($html, 'class="course-grid"')), $m);
        $this->assertCount(9, array_unique(array_slice($m[1], 0, 9)), 'each featured course has its own photo');
    }

    public function test_no_course_finder_and_no_price_cards(): void
    {
        $html = $this->page('/')['html'];
        $this->assertStringNotContainsString('id="finder"', $html, '"Find the right courses" was removed (PL-061)');
        $this->assertStringNotContainsString('<form class="finder"', $html);
        $this->assertNull(trans_raw('marketing.home.pricing'));
        $this->assertStringNotContainsString('id="pricing"', $html, 'the price section moved to /pricing');
        $this->assertStringNotContainsString('price-card', $html, 'no plan cards on the home page');
        $this->assertStringContainsString('<a class="site-nav__link" href="/pricing-v2"', $html, 'the nav links to the pricing page (PL-080: /pricing-v2)');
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
        $this->assertStringNotContainsString('class="site-nav__icon" href="/search"', $header, 'no search icon in the header bar');
        $this->assertStringContainsString('class="site-nav__link site-nav__link--search" href="/search"', $header, 'search stays as a text link in the phone menu (hidden on desktop)');
        $at = [];
        // PL-074: the subscription modules (StudyMate, MindGames) carry site-nav__link--sub and a hint (not bold since PL-079).
        foreach (['/studymate' => ' site-nav__link--sub', '/mindgames' => ' site-nav__link--sub', '/techkids' => '', '/resource-hub' => '', '/ednet' => '', '/pricing-v2' => ''] as $href => $sub) {
            $this->assertStringContainsString('<a class="site-nav__link' . $sub . '" href="' . $href . '"', $header, "main menu: $href");
            $at[] = (int) strpos($header, '<a class="site-nav__link' . $sub . '" href="' . $href . '"');
        }
        $sorted = $at;
        sort($sorted);
        $this->assertSame($sorted, $at, 'order: StudyMate, MindGames, TechKids, Resources, EdNet, Pricing');
        $bar = substr($html, (int) strpos($html, 'class="social-bar"'), 9000);
        $this->assertMatchesRegularExpression('#social-bar__link--search" href="/search"[^>]*>.*?</a>\s*<details class="social-bar__currency" data-currency-pop hidden>.*?i-dollar.*?</details>\s*<a class="social-bar__link social-bar__link--cart" href="/cart"[^>]*>.*?i-cart.*?</a>\s*</nav>#s', $bar, 'search, then the $ currency pop-up (PL-069), then the cart last');
        foreach (array_keys(display_currencies()) as $code) {
            $this->assertStringContainsString('data-currency-choice="' . $code . '"', $bar, "currency chip $code");
        }
        $this->assertStringNotContainsString('social-bar__badge', $bar, 'no count badge while the cart is empty');
        $this->assertStringNotContainsString('nav-menu', $header, 'no EdNet drop-down: its pages switch with tabs');
        $this->assertStringContainsString('href="/ednet">' . e(self::copy('common.nav.ednet_lab')) . '</a>', $header);
        $this->assertStringContainsString('class="site-nav__icon site-nav__icon--home" href="/"', $header, 'home icon has its own background');
        $this->assertStringContainsString('class="btn btn--primary site-nav__cta" href="/start">' . e(self::copy('common.nav.start')) . '</a>', $header, 'Start Free opens the free onboarding page');
        $this->assertStringNotContainsString('href="/products"', $header, 'Products moved to the footer');
        $this->assertStringContainsString('<a href="/products">', substr($html, (int) strpos($html, '<footer')), 'the footer links to every product');
        foreach (['Ed-Tech', '>For parents<', '>Resource Hub</a>'] as $gone) {
            $this->assertStringNotContainsString($gone, $header, "clean nav: no \"$gone\"");
        }
        $this->assertStringContainsString('data-theme-toggle', $header, 'light/dark switch');
        $this->assertMatchesRegularExpression('#data-theme-toggle.*?</button>\s*<a class="qfit-link" href="/q-fit-academy"#s', $header, 'Q-fit icon right after the theme switch');
        $this->assertStringContainsString('#i-belt', $header);
        $this->assertStringContainsString('src="' . e(asset('js/theme.js')) . '"', $html);
        $this->assertStringContainsString('<html lang="en" data-theme="light">', $html, 'light theme by default');
        $this->assertStringContainsString('class="social-bar"', $html);
        $this->assertSame(5, substr_count($html, 'rel="noopener noreferrer"'));
    }

    public function test_footer_contact_and_newsletter(): void
    {
        $html = $this->page('/')['html'];
        $phone = (string) config('app.support_phone');
        $this->assertStringContainsString(e($phone), $html);
        $this->assertMatchesRegularExpression('#href="tel:\+\d{8,15}"#', $html, 'dialable number without "(0)", spaces or brackets');
        if ($phone === '08030660006') {
            $this->assertStringContainsString('href="tel:+2348030660006"', $html, 'a local 0803… number dials with the country code');
        }
        if (config('app.support_email') === 'info@iqskool.com') {
            $this->assertStringContainsString('href="mailto:info@iqskool.com"', $html);
        }
        $this->assertStringNotContainsString('bipnnov.com', $html);
        $footer = substr($html, (int) strpos($html, '<footer'));
        foreach (['href="/status"', 'href="/changelog"', 'href="/products#resources"'] as $moved) {
            $this->assertStringNotContainsString($moved, $footer, "$moved moved to the developer dashboard");
        }
        $dev = (string) file_get_contents(IQS_ROOT . '/templates/dev-layout.php');
        foreach (["'/status'", "'/changelog'", "'/resource-hub'"] as $link) {
            $this->assertStringContainsString($link, $dev, "the developer sidebar links to $link");
        }
        $this->assertForm($html, '/newsletter', ['email'], 'get');
        $this->assertStringContainsString('<a href="/get-a-tutor">', $html, 'Get a Tutor opens its booking page');
        $this->assertStringContainsString(e(t('common.footer.powered')), $html);
        $footer = substr($html, (int) strpos($html, '<footer'));
        $this->assertSame(1, substr_count($footer, '<form class="site-footer__subscribe"'), 'one-line newsletter');
        $this->assertStringNotContainsString('site-footer__newsletter', $footer);
        $products = substr($footer, (int) strpos($footer, 'aria-label="' . e(t('common.footer.products')) . '"'), 1200);
        $products = substr($products, 0, (int) strpos($products, '</nav>'));
        foreach (['studymate', 'techkids', 'mindgames', 'ednet'] as $code) {
            $this->assertStringNotContainsString('/products#' . $code . '"', $products, "$code is in the main menu, not the footer Products");
        }
        foreach (['/q-fit-academy', '/products#examprep', '/products', '/roadmap', '/help'] as $href) {
            $this->assertStringContainsString('href="' . $href . '"', $products, "Products (with the new features): $href");
        }
        $company = substr($footer, (int) strpos($footer, 'aria-label="' . e(t('common.footer.company')) . '"'));
        $this->assertStringContainsString('<a href="/faq">' . e(t('common.footer.faq')) . '</a>', substr($company, 0, (int) strpos($company, '</nav>')), 'FAQ under Company');
        $this->assertStringContainsString('class="site-footer__contact-col"', $footer, 'Contact us is the fourth column');
        $this->assertStringNotContainsString('href="/search"', $footer, 'no search link in the footer');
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
