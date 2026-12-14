<?php
/**
 * IQSkool — Feature test for /q-fit-academy/media: the full local photo library (labelled as samples) with its filter
 * chips, the photo viewer script, and the Facebook and YouTube sections (videos open on YouTube; no embedded player).
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class QFitAcademy_MediaPageTest extends PageTestCase
{
    public function test_library_facebook_and_youtube(): void
    {
        $html = $this->assertHtmlPage($this->page('/q-fit-academy/media'), 200, self::copy('marketing.qfit.media.page.meta.title'));
        $this->assertSame(count((array) config('qfit.photos')), substr_count($html, 'class="qfit-photo"'), 'every photo');
        foreach (t_list('marketing.qfit.media.filters') as $key => $label) {
            $this->assertStringContainsString('id="qf-' . $key . '"', $html, "$key filter");
        }
        $this->assertStringContainsString(self::copy('marketing.qfit.media.sample'), $html);
        $this->assertStringContainsString(self::copy('marketing.qfit.media.page.facebook_title'), $html);
        $this->assertStringContainsString(self::copy('marketing.qfit.media.page.youtube_title'), $html);
        $this->assertStringContainsString('src="' . e(asset('js/qfit-media.js')) . '"', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringContainsString('href="/q-fit-academy/register"', $html);
    }

    public function test_youtube_ids_are_checked(): void
    {
        putenv('QFIT_YOUTUBE_VIDEOS=dQw4w9WgXcQ, bad id!,abcdefghijk');
        try {
            $cfg = require IQS_ROOT . '/config/qfit.php';
            $this->assertSame(['dQw4w9WgXcQ', 'abcdefghijk'], $cfg['youtube_videos']);
        } finally {
            putenv('QFIT_YOUTUBE_VIDEOS');
        }
    }
}
