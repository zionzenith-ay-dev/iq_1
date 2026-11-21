<?php
/**
 * IQSkool — base class for page feature tests. Renders the page for real (PageClient) and checks what every page
 * must get right: no PHP errors, the right status, one <h1>, the main landmark and skip link, html lang, a title,
 * no inline scripts, styles or event handlers (strict CSP), no unfilled placeholders, and CSRF on every POST form.
 * Pages that read the database skip their data checks when it is down (CI always has it).
 * Step 0.6 · docs/qa-guide.md · docs/tdd-guide.md
 */
declare(strict_types=1);

namespace IQSkool\Tests\Support;

use PHPUnit\Framework\TestCase;

abstract class PageTestCase extends TestCase
{
    /**
     * @param array<string, string> $query
     * @param array<string, string> $env
     * @return array{status: int, html: string, location: ?string, stderr: string, exit: int}
     */
    protected function page(string $url, array $query = [], array $env = [], ?string $file = null): array
    {
        $r = PageClient::get($url, $query, $file, $env);
        $this->assertSame(0, $r['exit'], "$url exited with an error: {$r['stderr']}");
        $this->assertSame('', $r['stderr'], "$url wrote to STDERR (PHP warning or uncaught error)");
        return $r;
    }

    /** Escaped copy as it appears in HTML. */
    protected static function copy(string $key, array $vars = []): string
    {
        return e(t($key, $vars));
    }

    protected function needsDatabase(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available (CI runs this with MariaDB)');
        }
    }

    /** Checks every HTML page shares. */
    protected function assertHtmlPage(array $r, int $status = 200, ?string $titleContains = null): string
    {
        $html = $r['html'];
        $this->assertSame($status, $r['status'], 'HTTP status');
        $this->assertStringStartsWith('<!doctype html>', ltrim($html));
        $this->assertMatchesRegularExpression('/<html lang="[a-z]{2}(-[A-Z]{2})?"/', $html, 'html lang');
        $this->assertMatchesRegularExpression('/<title>[^<]{3,}<\/title>/', $html, 'a non-empty title');
        $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]{10,}"/', $html, 'a meta description');
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), 'exactly one h1');
        $this->assertStringContainsString('<main id="main"', $html, 'main landmark');
        $this->assertStringContainsString('href="#main"', $html, 'skip link');
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $html, 'no inline script (CSP)');
        $this->assertDoesNotMatchRegularExpression('/\sstyle="/i', $html, 'no inline style attribute (CSP)');
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/i', $html, 'no inline event handler (CSP)');
        $this->assertStringNotContainsString('{{', $html, 'no unfilled placeholder');
        $this->assertDoesNotMatchRegularExpression('/\b(Warning|Notice|Deprecated|Fatal error):/', $html, 'no PHP error text');
        if ($titleContains !== null) {
            $this->assertStringContainsString('<title>' . $titleContains, $html, 'page title');
        }
        foreach ($this->forms($html) as $form) {
            if (strtolower($form['method']) === 'post') {
                $this->assertStringContainsString('name="_csrf"', $form['body'], "POST form to {$form['action']} carries the CSRF token");
            }
        }
        return $html;
    }

    /** An error page: the right status, the shared layout, and a way back home. */
    protected function assertErrorPage(array $r, int $status): void
    {
        $html = $this->assertHtmlPage($r, $status);
        $this->assertStringContainsString('href="/"', $html, 'a link back home');
        $this->assertStringContainsString('noindex', $html, 'error pages are not indexed');
    }

    /** @return list<array{method: string, action: string, body: string}> */
    protected function forms(string $html): array
    {
        preg_match_all('/<form\b([^>]*)>(.*?)<\/form>/is', $html, $m, PREG_SET_ORDER);
        $out = [];
        foreach ($m as $f) {
            preg_match('/method="([a-z]+)"/i', $f[1], $method);
            preg_match('/action="([^"]*)"/i', $f[1], $action);
            $out[] = ['method' => $method[1] ?? 'get', 'action' => html_entity_decode($action[1] ?? ''), 'body' => $f[2]];
        }
        return $out;
    }

    /** The page has a form posting (or getting) to $action, with these named fields. */
    protected function assertForm(string $html, string $action, array $fields, string $method = 'post'): void
    {
        foreach ($this->forms($html) as $form) {
            if ($form['action'] === $action) {
                $this->assertSame($method, strtolower($form['method']), "method of the form to $action");
                foreach ($fields as $name) {
                    $this->assertMatchesRegularExpression('/name="' . preg_quote($name, '/') . '(\[\])?"/', $form['body'], "field $name in the form to $action");
                }
                return;
            }
        }
        $this->fail("No form with action $action");
    }

    /** Every <label for> points at a field that exists. */
    protected function assertLabelsMatchFields(string $html): void
    {
        preg_match_all('/<label[^>]*\bfor="([^"]+)"/', $html, $m);
        foreach ($m[1] as $id) {
            $this->assertStringContainsString('id="' . $id . '"', $html, "label for=$id has a field");
        }
    }

    protected function assertRedirect(array $r, string $to): void
    {
        $this->assertSame(303, $r['status'], 'redirect status');
        $this->assertSame($to, $r['location'], 'redirect target');
    }
}
