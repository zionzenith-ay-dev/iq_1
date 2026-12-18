<?php
/**
 * IQSkool — Feature test for /report: a shared report opens read-only from its link (first name only, never indexed);
 * a wrong, missing or revoked link is a 404 that reveals nothing. Renders the real page (tests/Support/PageClient.php).
 * Step 1.5 · docs/safeguarding-and-child-safety.md (sharing rules)
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class ReportPageTest extends PageTestCase
{
    public function test_bad_links_are_404(): void
    {
        foreach ([[], ['t' => 'nope'], ['t' => str_repeat('A', 32)]] as $q) {
            $r = $this->page('/report', $q);
            $this->assertSame(404, $r['status']);
            $this->assertStringContainsString('noindex', $r['html']);
        }
    }

    public function test_shared_report_opens_read_only(): void
    {
        $this->needsDatabase();
        $parent = auth_find_user_by_email('parent@demo.iqskool.com');
        $child = child_list_for_guardian($parent['id'])[0] ?? null;
        $this->assertNotNull($child, 'demo data loaded');
        $profile = authz_profile((string) $child['id']);
        $token = report_share_create($parent, $profile, 'study', 30, 7, 'Feature test');
        try {
            $html = $this->assertHtmlPage($this->page('/report', ['t' => $token]));
            $this->assertStringContainsString(e($child['display_name']), $html);
            $this->assertStringContainsString('noindex', $html);
            $main = substr($html, (int) strpos($html, '<main'), (int) strpos($html, '</main>') - (int) strpos($html, '<main'));
            $this->assertStringNotContainsString('<form', $main, 'read-only: no forms in the report (the footer newsletter box is site-wide)');
            $share = report_share_open($token);
            report_share_revoke($parent, (string) $share['id']);
            $this->assertSame(404, $this->page('/report', ['t' => $token])['status'], 'a revoked link stops working');
        } finally {
            db_exec('DELETE FROM rpt_share_links WHERE token_hash = ?', [hash('sha256', $token, true)]);
        }
    }
}
