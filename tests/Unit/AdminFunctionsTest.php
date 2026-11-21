<?php
/**
 * IQSkool — Unit tests for includes/admin_functions.php: the staff role list matches sign-in roles, the price guard,
 * CSV export is safe in spreadsheets, and (with a database) the overview, searches and guards against self-lockout.
 * Step 0.10 · docs/roles.md §3
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AdminFunctionsTest extends TestCase
{
    public function test_staff_roles_and_statuses(): void
    {
        $this->assertContains('admin', ADMIN_STAFF_ROLES);
        $this->assertContains('finance', ADMIN_STAFF_ROLES);
        $this->assertSame(ADMIN_STAFF_ROLES, array_unique(ADMIN_STAFF_ROLES));
        $this->assertSame(['pending_verification', 'pending_consent', 'active', 'locked', 'deleted'], ADMIN_USER_STATUSES);
        $this->assertSame(500_000_000, ADMIN_PRICE_MAX_MINOR, '₦5,000,000 cap');
    }

    public function test_audit_csv_neutralises_formulas(): void
    {
        $csv = admin_audit_csv([['at' => '2026-11-20 10:00:00', 'actor_type' => 'user', 'actor_email' => 'a@b.test', 'action' => 'auth.login',
            'target_type' => null, 'target_id' => null, 'details' => '=HYPERLINK("http://x")']]);
        $lines = explode("\n", trim($csv));
        $this->assertSame('at,actor_type,actor,action,target_type,target_id,details', $lines[0]);
        $this->assertStringContainsString("'=HYPERLINK", $lines[1], 'formula cells are prefixed');
        $this->assertStringNotContainsString(',=HYPERLINK', $lines[1]);
    }

    public function test_with_database(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $o = admin_overview();
        foreach (['users', 'signups_7d', 'refunds_waiting', 'orgs_unverified', 'migrations'] as $k) {
            $this->assertIsInt($o[$k]);
        }
        $this->assertTrue(admin_health()['db']);
        $this->assertSame([], admin_users(['q' => 'no-such-person-' . bin2hex(random_bytes(4))]));
        $staff = ['id' => '00000000-0000-7000-8000-00000000abcd'];
        $this->assertFalse(admin_user_update($staff, 'missing', 'lock')['ok']);
        $this->assertFalse(admin_price_save($staff, 'missing', 0)['ok'], 'zero is never a price');
        $this->assertFalse(admin_price_save($staff, 'missing', ADMIN_PRICE_MAX_MINOR + 1)['ok']);
        $this->assertFalse(admin_price_save($staff, 'missing', 100_00)['ok'], 'unknown price');
        $this->assertFalse(admin_feature_save($staff, 'no.such.switch', true, []));
        $this->assertNull(admin_role_preview('no-such-role'));
        $preview = admin_role_preview('admin');
        $this->assertSame('built', $preview['groups'][0]['items'][0]['build'], '/admin is built');
        $this->assertIsArray(admin_audit_search(['action' => 'auth.', 'days' => 1], 5));
        $f = finance_overview();
        $this->assertGreaterThanOrEqual(0, $f['mrr']);
        $this->assertNull(finance_order('missing'));
        $this->assertSame(0, billing_refundable('missing'));
        $this->assertFalse(billing_refund_request($staff, 'missing', 100, 'test reason')['ok']);
        $this->assertFalse(billing_refund_decide($staff, 'missing', true)['ok']);
    }

    public function test_configuration_consoles(): void
    {
        $this->assertContains('learners', ADMIN_BROADCAST_AUDIENCES);
        $this->assertSame(30, ADMIN_DELETION_DEADLINE_DAYS);
        $ai = (array) config('ai');
        $this->assertArrayHasKey('tutor.socratic', $ai['prompts']);
        foreach ($ai['models'] as $m) {
            $this->assertDoesNotMatchRegularExpression('/non-commercial|CC-BY-NC/i', $m['licence'], 'only commercially licensed weights');
        }
        foreach (array_keys($ai['features']) as $code) {
            $this->assertStringStartsWith('ai.', $code);
        }
        if (!db_available()) {
            return;
        }
        $staff = ['id' => '00000000-0000-7000-8000-00000000abcd'];
        $r = admin_broadcast_create($staff, ['title' => 'Hi', 'audience' => 'learners', 'link' => 'https://evil.example', 'when' => '2000-01-01T00:00']);
        $this->assertFalse($r['ok']);
        $this->assertSame(['title', 'audience', 'link', 'when'], array_keys($r['errors']), 'short title, learners without child-safe tick, off-site link, past time');
        $this->assertSame([], admin_broadcast_recipients('nobody'));
        $bad = admin_rs_item_save($staff, ['title' => 'Kit', 'slug' => 'Bad Slug', 'ownership' => 'affiliate', 'audience' => 'learner', 'affiliate_url' => 'http://x', 'format' => 'x', 'min_age' => 9, 'max_age' => 6]);
        $this->assertFalse($bad['ok']);
        foreach (['slug', 'category_code', 'format', 'min_age', 'affiliate_url', 'audience'] as $k) {
            $this->assertArrayHasKey($k, $bad['errors'], $k);
        }
        $this->assertFalse(admin_rs_review($staff, 'missing', 'approve'));
        $this->assertFalse(admin_ednet_course_status($staff, 'x', 'not-a-status'));
        $this->assertFalse(admin_ednet_credential_revoke($staff, 'missing', 'short'));
        $this->assertFalse(admin_ednet_resource_status($staff, 'missing', 'draft'));
        $ov = admin_ai_overview(false);
        $this->assertNull($ov['gateway']['reachable'], 'not probed');
        $checks = admin_demo_checks();
        $this->assertNotEmpty($checks);
        $this->assertTrue($checks[0]['ok'], 'database reachable');
        $this->assertArrayHasKey('deletions', admin_data_requests());
    }
}
