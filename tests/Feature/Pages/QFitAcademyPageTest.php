<?php
/**
 * IQSkool — Feature test for /q-fit-academy: the chess and taekwondo club for kids, from zero to hero (coming soon). The page
 * shows its hero with a photo, why the two go together, both tracks (six chess levels, Pawn to King, and six taekwondo
 * belts, White to Black) with photos, what members get, how it works, who it is for, the "every hero started at zero"
 * band and the waitlist; its questions live on /faq. Every photo is self-hosted with an illustration fallback.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class QFitAcademyPageTest extends PageTestCase
{
    public function test_chess_and_taekwondo_club_from_zero_to_hero(): void
    {
        $html = $this->assertHtmlPage($this->page('/q-fit-academy'), 200, self::copy('marketing.qfit.meta.title'));
        foreach (['eyebrow', 'title', 'lead', 'why_title', 'tracks_title', 'chess.title', 'taekwondo.title', 'features_title', 'how_title', 'for_title', 'hero_title'] as $k) {
            $this->assertStringContainsString(self::copy("marketing.qfit.$k"), $html, $k);
        }
        $this->assertSame(['Pawn', 'Knight', 'Bishop', 'Rook', 'Queen', 'King'], array_column(t_list('marketing.qfit.chess.levels'), 'name'));
        $this->assertSame(['white', 'yellow', 'blue', 'brown', 'red', 'black'], array_column(t_list('marketing.qfit.taekwondo.belts'), 'colour'));
        $this->assertSame(['White', 'Yellow I & II', 'Blue I & II', 'Brown I & II', 'Red I & II', 'Black (1+)'], array_column(t_list('marketing.qfit.taekwondo.belts'), 'name'));
        foreach (t_list('marketing.qfit.taekwondo.belts') as $b) {
            $this->assertStringContainsString('belt belt--' . $b['colour'], $html);
        }
        foreach (t_list('marketing.qfit.features') as $f) {
            $this->assertStringContainsString(e($f['title']), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('href="/faq#qfit"', $html, 'questions live on /faq');
        $this->assertStringNotContainsString('class="faq__item"', $html);
        $this->assertStringContainsString('<a href="/q-fit-academy">', substr($html, (int) strpos($html, '<footer')), 'linked from the footer');
    }

    public function test_photos_are_self_hosted_with_fallbacks(): void
    {
        $html = $this->page('/q-fit-academy')['html'];
        foreach (['qfit-hero', 'qfit-chess', 'qfit-taekwondo', 'qfit-trophy', 'qfit-active'] as $key) {
            $this->assertFileExists(dirname(__DIR__, 3) . "/public/assets/img/pages/$key.jpg", "run scripts/fetch-course-images.php for $key");
            $this->assertMatchesRegularExpression('#<img[^>]*src="/assets/img/pages/' . $key . '\.jpg"[^>]*alt="[^"]{10,}"[^>]*data-fallback="/assets/img/pages/' . $key . '\.svg"#', $html, "$key has alt text and a fallback");
        }
        $this->assertNull(config('page_photos.qfit-hero'), 'the hero collage is IQSkool’s own image, not fetched');
        $this->assertMatchesRegularExpression('#src="/assets/img/pages/qfit-hero\.jpg"[^>]*width="1200" height="675"#', $html, 'real image size');
    }

    public function test_listed_in_the_public_urls(): void
    {
        $this->assertContains('/q-fit-academy', site_public_urls());
        $this->assertContains('/faq', site_public_urls());
    }
}
