<?php
/**
 * IQSkool — Feature test for /healthz: a small JSON answer for load balancers and uptime monitors, 200 when the web
 * server and database answer and 503 otherwise, with nothing in it beyond up or down. docs/observability.md §6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class HealthzPageTest extends PageTestCase
{
    public function test_health_json(): void
    {
        $r = $this->page('/healthz');
        $expected = in_array(false, site_status(), true) ? 503 : 200;
        $this->assertSame($expected, $r['status']);
        $d = json_decode($r['html'], true);
        $this->assertIsArray($d);
        $this->assertSame(['status', 'checks', 'time'], array_keys($d));
        $this->assertSame($expected === 200 ? 'ok' : 'degraded', $d['status']);
        $this->assertArrayHasKey('database', $d['checks']);
        $this->assertStringNotContainsString('PHP', $r['html'], 'no versions');
    }
}
