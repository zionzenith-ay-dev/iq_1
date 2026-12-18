<?php
/**
 * IQSkool — Feature test for /admin/announcements and its handler: staff only, POST with CSRF for every change, the
 * dashboard entry, and the public bar it drives (live announcements, rotation script only when several are live). The
 * signed-in flow (add, schedule, end, archive) runs in scripts/auth-smoke.php. PL-066
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Admin_AnnouncementsPageTest extends PageTestCase
{
    public function test_signed_out_visitors_are_sent_to_sign_in(): void
    {
        $r = $this->page('/admin/announcements');
        $this->assertSame(303, $r['status']);
        $this->assertStringStartsWith('/login', (string) $r['location']);
    }

    public function test_page_and_handler_are_admin_only_and_post_only(): void
    {
        $page = (string) file_get_contents(IQS_ROOT . '/public/admin/announcements.php');
        $this->assertStringContainsString("dashboard_page('/admin/announcements'", $page);
        $this->assertStringContainsString('csrf_field()', $page);
        $h = (string) file_get_contents(IQS_ROOT . '/public/handlers/admin-announcement.php');
        $this->assertStringContainsString('require_post()', $h);
        $this->assertStringContainsString("require_role('admin')", $h);
        foreach (['end', 'archive', 'restore'] as $action) {
            $this->assertStringContainsString("'$action'", $h);
        }
        $this->assertStringContainsString('announcement_save($staff, $_POST)', $h, 'any other action saves the form');
        $paths = [];
        foreach ((array) (json_decode((string) file_get_contents(IQS_ROOT . '/config/dashboards.json'), true)['roles']['admin']['groups'] ?? []) as $g) {
            $paths = [...$paths, ...array_column((array) $g['items'], 'path')];
        }
        $this->assertContains('/admin/announcements', $paths, 'listed in the admin sidebar');
    }

    public function test_public_bar_shows_the_live_announcement(): void
    {
        $html = $this->page('/')['html'];
        $this->assertMatchesRegularExpression('#<div class="announce-bar announce-bar--(info|promo|alert)"[^>]*role="region"#', $html);
        $live = announcements_live();
        $this->assertNotSame([], $live, 'the launch message (or its fallback) is always there');
        $this->assertStringContainsString(e($live[0]['message']), $html);
        $this->assertSame(count($live) > 1, str_contains($html, 'announcements.js'), 'the rotation script loads only when several are live');
    }
}
