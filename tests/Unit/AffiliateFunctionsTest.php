<?php
/**
 * IQSkool — Unit tests for includes/affiliate_functions.php: partner validation (live only after privacy review);
 * conversions are idempotent, take the partner's rate, ignore foreign click tokens, and paid rows only change when
 * reversed; CSV import counts and skipped lines; postback signatures; clicks refused without an adult session. Step 2.7
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AffiliateFunctionsTest extends TestCase
{
    private array $staff;

    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $this->staff = ['id' => '00000000-0000-0000-0000-000000000001'];
    }

    public function test_partner_validation_and_review_rule(): void
    {
        $r = aff_partner_save($this->staff, ['name' => 'x', 'website' => 'http://example.com', 'commission_pct' => '80', 'cookie_days' => '0', 'status' => 'live']);
        $this->assertFalse($r['ok']);
        $this->assertEqualsCanonicalizing(['name', 'website', 'commission_pct', 'cookie_days', 'status'], array_keys($r['errors']));
        $r = aff_partner_save($this->staff, ['name' => 'Unit Test Books', 'commission_pct' => '8', 'cookie_days' => '30', 'status' => 'active']);
        $this->assertFalse($r['ok'], 'not live before the privacy review');
        $this->assertArrayHasKey('status', $r['errors']);
    }

    public function test_conversions_import_and_idempotency(): void
    {
        $p = aff_partner_save($this->staff, ['name' => 'Unit Test Books', 'commission_pct' => '10', 'cookie_days' => '30', 'status' => 'active', 'privacy_reviewed' => '1']);
        $this->assertTrue($p['ok']);
        $id = $p['id'];
        $this->assertSame('inserted', aff_conversion_record($id, ['partner_ref' => 'ORD-1', 'sale_minor' => 500000, 'status' => 'pending', 'click_token' => str_repeat('a', 32)]));
        $row = db_one('SELECT commission_minor, click_token FROM rs_affiliate_conversions WHERE partner_id = ? AND partner_ref = ?', [$id, 'ORD-1']);
        $this->assertSame(50000, (int) $row['commission_minor'], '10% of ₦5,000');
        $this->assertNull($row['click_token'], 'unknown click tokens are dropped');
        $this->assertSame('updated', aff_conversion_record($id, ['partner_ref' => 'ORD-1', 'sale_minor' => 500000, 'status' => 'approved']));
        $this->assertSame(1, aff_mark_paid($this->staff, $id));
        $this->assertSame('skipped', aff_conversion_record($id, ['partner_ref' => 'ORD-1', 'sale_minor' => 1, 'status' => 'pending']), 'paid rows stay paid');
        $this->assertSame('updated', aff_conversion_record($id, ['partner_ref' => 'ORD-1', 'sale_minor' => 500000, 'status' => 'reversed']));
        $csv = "partner_ref,sale,status,subid\nORD-2,25.00,approved,\nORD-3,abc,pending,\n,10,pending,\nORD-2,25.00,approved,\n";
        $r = aff_conversions_import($this->staff, $id, $csv);
        $this->assertSame(['inserted' => 1, 'updated' => 1, 'skipped' => 2], ['inserted' => $r['inserted'], 'updated' => $r['updated'], 'skipped' => $r['skipped']]);
        $this->assertSame([3, 4], $r['lines']);
        $this->assertFalse(aff_conversions_import($this->staff, $id, "ref,amount\nx,1")['ok'], 'needs partner_ref');
        db_exec('DELETE FROM rs_affiliate_partners WHERE id = ?', [$id]);
        db_exec('DELETE FROM rs_affiliate_conversions WHERE partner_id = ?', [$id]);
    }

    public function test_postback_signature(): void
    {
        $body = '{"partner_ref":"A"}';
        $this->assertTrue(aff_postback_signature_valid($body, hash_hmac('sha256', $body, 'k'), 'k'));
        $this->assertTrue(aff_postback_signature_valid($body, strtoupper(hash_hmac('sha256', $body, 'k')), 'k'));
        $this->assertFalse(aff_postback_signature_valid($body, 'nope', 'k'));
        $this->assertFalse(aff_postback_signature_valid($body, hash_hmac('sha256', $body, ''), ''), 'no secret configured: refuse');
    }

    public function test_click_needs_an_adult(): void
    {
        $this->assertNull(aff_click(null, 'anything'));
    }
}
