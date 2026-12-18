<?php
/** IQSkool — Unit tests for includes/view_functions.php. Templates, icons, URLs and SVG charts. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ViewFunctionsTest extends TestCase
{
    public function test_render_escapes_template_data(): void
    {
        $html = render('partials/field', ['name' => 'n', 'label' => '<b>bad</b>', 'errors' => [], 'old' => ['n' => '"><script>']]);
        $this->assertStringContainsString('&lt;b&gt;bad&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>bad</b>', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_missing_template_throws(): void
    {
        $this->expectException(\RuntimeException::class);
        render('partials/no-such-template');
    }

    public function test_icon_strips_unsafe_names(): void
    {
        $svg = icon('check"><script>', 'x');
        $this->assertStringContainsString('#i-checkscript', $svg);
        $this->assertStringNotContainsString('<script>', $svg);
    }

    public function test_asset_urls_carry_a_version(): void
    {
        $this->assertMatchesRegularExpression('#^/assets/css/base\.css\?v=\d+$#', asset('css/base.css'));
    }

    public function test_svg_charts_use_no_inline_styles(): void
    {
        $charts = svg_bar_chart([['Mon', 10], ['Tue', 25]], 'Minutes') . svg_hbar_chart([['Maths', 80]], 'Accuracy')
                . svg_line_chart([['1 Nov', 1200], ['8 Nov', 1260]], 'Rating') . svg_progress(140, 'Done');
        $this->assertStringNotContainsString('style=', $charts);
        $this->assertStringContainsString('width="100"', svg_progress(140, 'Done'), 'progress is capped at 100%');
    }
}
