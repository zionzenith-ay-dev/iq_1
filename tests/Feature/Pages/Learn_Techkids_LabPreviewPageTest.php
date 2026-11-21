<?php
/**
 * IQSkool — Feature test for /learn/techkids/lab-preview: the learner's page is served with headers that allow no
 * scripts at all, is framed only by IQSkool, is the signed-in learner's own project, and is sanitised. Step 1.3
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use PHPUnit\Framework\TestCase;

final class Learn_Techkids_LabPreviewPageTest extends TestCase
{
    public function test_preview_headers_and_ownership(): void
    {
        $src = (string) file_get_contents(dirname(__DIR__, 3) . '/public/learn/techkids/lab-preview.php');
        $this->assertStringContainsString("default-src 'none'", $src, 'no scripts, fonts or connections');
        $this->assertStringContainsString("frame-ancestors 'self'", $src);
        $this->assertStringContainsString('sandbox', $src);
        $this->assertStringContainsString('tk_lab_project($profile', $src, 'only the learner’s own project');
        $this->assertStringContainsString('tk_lab_document(', $src);
        $page = (string) file_get_contents(dirname(__DIR__, 3) . '/public/learn/techkids/lab.php');
        $this->assertStringContainsString('sandbox=""', $page, 'the frame itself is sandboxed with no permissions');
    }

    public function test_document_is_sanitised(): void
    {
        $doc = tk_lab_document('<p onclick="x()">Hi</p><script>alert(1)</script><a href="javascript:alert(1)">x</a><iframe src="//evil"></iframe><style>p{color:red}</style>');
        $this->assertStringNotContainsString('<script', $doc);
        $this->assertStringNotContainsString('onclick', $doc);
        $this->assertStringNotContainsString('javascript:', $doc);
        $this->assertStringNotContainsString('<iframe', $doc);
        $this->assertStringContainsString('<style>p{color:red}</style>', $doc, 'CSS is kept');
    }
}
