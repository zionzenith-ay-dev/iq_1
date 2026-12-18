<?php
/**
 * IQSkool — Unit tests for includes/org_functions.php: organisation types, and (with a database) the admin list
 * filters, member lists, summaries and the rule that households are never "verified".
 * Step 0.8 / 0.10 · ADR-005
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class OrgFunctionsTest extends TestCase
{
    public function test_types(): void
    {
        $this->assertSame(['household', 'school', 'club', 'tutor_org'], ORG_TYPES);
        $lang = require dirname(__DIR__, 2) . '/lang/en/admin.php';
        $this->assertSame(ORG_TYPES, array_keys($lang['types']));
    }

    public function test_with_database(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $this->assertSame([], org_for_user('00000000-0000-7000-8000-000000000000'));
        $this->assertSame([], org_for_user('00000000-0000-7000-8000-000000000000', []));
        $this->assertNull(org_get('missing'));
        foreach (org_list(['type' => 'school'], 20) as $o) {
            $this->assertSame('school', $o['type']);
        }
        foreach (org_list(['unverified' => true], 20) as $o) {
            $this->assertNull($o['verified_at']);
            $this->assertNotSame('household', $o['type'], 'households never need verifying');
        }
        $this->assertSame([], org_list(['q' => 'no-such-org-' . bin2hex(random_bytes(4))]));
        $this->assertSame([], org_list(['q' => '%']), 'wildcards in the search are literal');
        $household = db_one("SELECT o.id FROM org_organizations o WHERE o.type = 'household'
                             AND EXISTS (SELECT 1 FROM org_memberships m WHERE m.org_id = o.id AND m.status <> 'removed') LIMIT 1");   // smoke runs leave households whose member was removed
        if ($household !== null) {
            $this->assertFalse(org_set_verified(['id' => '00000000-0000-7000-8000-00000000abcd'], $household['id'], true));
            $this->assertNotEmpty(org_members($household['id']));
            $this->assertSame(['classes', 'learners', 'teachers', 'assignments', 'cycles'], array_keys(org_summary($household['id'])));
        }
    }
}
