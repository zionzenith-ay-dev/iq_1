<?php
/**
 * IQSkool — Feature test for /q-fit-academy: the new Q-fit Academy feature page (coming soon) shows its hero, what it will
 * include, how it works, who it is for and its FAQ from marketing.qfit, links to the waitlist, and is linked from the footer's
 * New Features column. Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class QFitAcademyPageTest extends PageTestCase
{
    public function test_page_shows_every_section(): void
    {
        $html = $this->assertHtmlPage($this->page('/q-fit-academy'), 200, self::copy('marketing.qfit.meta.title'));
        foreach (['eyebrow', 'title', 'lead', 'features_title', 'how_title', 'for_title'] as $k) {
            $this->assertStringContainsString(self::copy("marketing.qfit.$k"), $html, $k);
        }
        foreach (['features', 'how', 'faq'] as $list) {
            $this->assertNotSame([], t_list("marketing.qfit.$list"), $list);
        }
        foreach (t_list('marketing.qfit.features') as $f) {
            $this->assertStringContainsString(e($f['title']), $html);
        }
        foreach (t_list('marketing.qfit.faq') as $q) {
            $this->assertStringContainsString(e($q['q']), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('<a href="/q-fit-academy">', substr($html, (int) strpos($html, '<footer')), 'linked from New Features');
    }

    public function test_listed_in_the_public_urls(): void
    {
        $this->assertContains('/q-fit-academy', site_public_urls());
    }
}
