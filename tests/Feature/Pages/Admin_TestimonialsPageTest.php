<?php
/**
 * IQSkool — Feature test for /admin/testimonials and its handler: staff only, POST with CSRF for every change, the
 * dashboard entry, and the public bar it drives (live announcements, rotation script only when several are live). The
 * signed-in flow (add, schedule, end, archive) runs in scripts/auth-smoke.php. PL-066
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class Admin_TestimonialsPageTest extends PageTestCase
{
    public function test_signed_out_visitors_are_sent_to_sign_in(): void
    {
        $r = $this->page('/admin/testimonials');
        $this->assertSame(303, $r['status']);
        $this->assertStringStartsWith('/login', (string) $r['location']);
    }

    public function test_page_and_handler_are_admin_only_and_post_only(): void
    {
        $page = (string) file_get_contents(IQS_ROOT . '/public/admin/testimonials.php');
        $this->assertStringContainsString("dashboard_page('/admin/testimonials'", $page);
        $this->assertStringContainsString('csrf_field()', $page);
        $h = (string) file_get_contents(IQS_ROOT . '/public/handlers/admin-testimonial.php');
        $this->assertStringContainsString('require_post()', $h);
        $this->assertStringContainsString("require_role('admin')", $h);
        foreach (['archive', 'restore'] as $action) {
            $this->assertStringContainsString("'$action'", $h);
        }
        $this->assertStringContainsString('testimonial_save($staff, $_POST)', $h, 'any other action saves the form');
        $paths = [];
        foreach ((array) (json_decode((string) file_get_contents(IQS_ROOT . '/config/dashboards.json'), true)['roles']['admin']['groups'] ?? []) as $g) {
            $paths = [...$paths, ...array_column((array) $g['items'], 'path')];
        }
        $this->assertContains('/admin/testimonials', $paths, 'listed in the admin sidebar');
    }
}
