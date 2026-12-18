<?php
/**
 * IQSkool — Feature test for /sitemap.xml: the sitemap is valid XML listing every public URL as an absolute link, without /search or /status and without any signed-in pages.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class SitemapXmlPageTest extends PageTestCase
{
    public function test_sitemap(): void
    {
        $r = $this->page('/sitemap.xml', [], [], IQS_ROOT . '/public/sitemap.xml.php');
        $this->assertSame(200, $r['status']);
        $xml = simplexml_load_string($r['html']);
        $this->assertNotFalse($xml, 'valid XML');
        $locs = [];
        foreach ($xml->url as $u) {
            $locs[] = (string) $u->loc;
        }
        $this->assertGreaterThan(20, count($locs));
        $base = (string) config('app.url');
        foreach ($locs as $loc) {
            $this->assertStringStartsWith($base . '/', $loc . '/');
            $path = (string) parse_url($loc, PHP_URL_PATH);
            $this->assertNotContains($path, ['/search', '/status']);
            $this->assertDoesNotMatchRegularExpression('#^/(learn|parent|teach|admin|account|author|finance|support|safeguarding)\b#', $path);
        }
        $this->assertContains($base . '/pricing-v2', $locs);
    }
}
