<?php
/**
 * IQSkool — Unit tests for family & school group plans (PL-080, includes/group_plan_functions.php): each student is
 * priced for their class category (cat_prices.level_code), the group discount applies to the plans only, the group is
 * saved with members and add-ons, a family pays through a normal invoice (one plan line per child, add-on lines), and a
 * USD transfer opens an invoice that finance confirms — which activates the group and each child's plan.
 * Uses the demo seed (parent@demo has Tolu and Ada).
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class GroupPlanTest extends TestCase
{
    private const TOLU = '2461c84f-ba83-566a-882b-0a9db2d7a100';
    private const ADA = 'a76c91a4-d21e-50cb-86f7-7015496d4949';
    /** @var list<string> */
    private array $groups = [];
    /** @var list<string> */
    private array $accounts = [];

    protected function setUp(): void
    {
        if (!db_available() || authz_profile(self::ADA) === null || db_one('SELECT id FROM bil_group_discounts LIMIT 1') === null) {
            $this->markTestSkipped('needs the database with reference and demo seeds');
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->groups as $id) {
            $g = db_one('SELECT invoice_id FROM bil_group_plans WHERE id = ?', [$id]);
            if (!empty($g['invoice_id'])) {
                $inv = db_one('SELECT checkout_ref FROM bil_invoices WHERE id = ?', [$g['invoice_id']]);
                db_exec('DELETE FROM bil_entitlements WHERE invoice_id = ?', [$g['invoice_id']]);
                db_exec('DELETE FROM bil_subscription_items WHERE subscription_id IN (SELECT id FROM bil_subscriptions WHERE group_plan_id = ? OR provider_ref = ?)', [$id, $inv['checkout_ref'] ?? '']);
                db_exec('DELETE FROM bil_subscriptions WHERE group_plan_id = ? OR provider_ref = ?', [$id, $inv['checkout_ref'] ?? '']);
                db_exec('DELETE FROM bil_ledger_entries WHERE source_id = ?', [$g['invoice_id']]);
                db_exec('UPDATE bil_group_plans SET invoice_id = NULL WHERE id = ?', [$id]);
                db_exec('DELETE FROM bil_payments WHERE invoice_id = ?', [$g['invoice_id']]);
                db_exec('DELETE FROM bil_invoice_lines WHERE invoice_id = ?', [$g['invoice_id']]);
                db_exec('DELETE FROM bil_invoices WHERE id = ?', [$g['invoice_id']]);
            }
            db_exec('DELETE FROM bil_group_plans WHERE id = ?', [$id]);
        }
        foreach ($this->accounts as $id) {
            db_exec('DELETE FROM bil_transfer_accounts WHERE id = ?', [$id]);
        }
    }

    private function parent(): array
    {
        $u = db_one("SELECT id, email, display_name AS name FROM acc_users WHERE email = 'parent@demo.iqskool.com'");
        $this->assertNotNull($u);
        return $u + ['is_child' => false];
    }

    private function family(): array
    {
        return gp_build(['kind' => 'family', 'term' => 3, 'members' => [
            ['name' => 'Tolu', 'level' => billing_learner_level(self::TOLU), 'tier' => 'pro'],   // each child's own class, so paying keeps the demo profiles as they are
            ['name' => 'Ada', 'level' => billing_learner_level(self::ADA), 'tier' => 'elite'],
            ['name' => '', 'level' => 'elementary', 'tier' => 'pro'],   // empty rows are skipped
        ]]);
    }

    public function test_prices_follow_the_class_category(): void
    {
        $el = billing_price('plan.pro', 3, 'elementary');
        $hs = billing_price('plan.pro', 3, 'high-school');
        $this->assertNotNull($el);
        $this->assertNotNull($hs);
        $this->assertNull($el['level_code'], 'Elementary uses the list price');
        $this->assertSame('high-school', $hs['level_code']);
        $this->assertGreaterThan((int) $el['amount_minor'], (int) $hs['amount_minor']);
        $this->assertSame((int) billing_price('plan.pro', 3)['amount_minor'], (int) $el['amount_minor'], 'no level = list price');
    }

    public function test_family_discount_is_on_plans_only(): void
    {
        $b = $this->family();
        $this->assertTrue($b['ok'], $b['error'] ?? '');
        $this->assertCount(2, $b['members']);
        $this->assertSame(1000, $b['discount_bps'], 'two children: 10% off the plans');
        $list = (int) billing_price('plan.pro', 3, billing_learner_level(self::TOLU))['amount_minor'] + (int) billing_price('plan.elite', 3, billing_learner_level(self::ADA))['amount_minor'];
        $this->assertSame($list, $b['subtotal']);
        $this->assertSame($b['subtotal'] - $b['discount'], $b['total']);

        $course = array_key_first(cart_course_catalogue());
        $withAddon = gp_build(['kind' => 'family', 'term' => 3, 'members' => [
            ['name' => 'Tolu', 'level' => billing_learner_level(self::TOLU), 'tier' => 'pro', 'techkids' => $course],
            ['name' => 'Ada', 'level' => billing_learner_level(self::ADA), 'tier' => 'elite'],
        ]]);
        $this->assertTrue($withAddon['ok']);
        $fee = (int) cart_course_catalogue()[$course]['fee_minor'];
        $this->assertSame($fee, $withAddon['addons_total']);
        $this->assertSame($b['total'] + $fee, $withAddon['total'], 'add-ons keep their full price');
    }

    public function test_rules_refuse_bad_groups(): void
    {
        $this->assertFalse(gp_build(['kind' => 'family', 'term' => 3, 'members' => [['name' => 'One', 'level' => 'elementary', 'tier' => 'pro']]])['ok'], 'a family needs 2');
        $this->assertFalse(gp_build(['kind' => 'family', 'term' => 4, 'members' => []])['ok'], 'bad term');
        $this->assertFalse(gp_build(['kind' => 'school', 'term' => 3, 'members' => [['name' => 'A', 'level' => 'nursery', 'tier' => 'pro']]])['ok'], 'bad class');
        $this->assertFalse(gp_build(['kind' => 'school', 'term' => 3, 'members' => [['name' => 'A', 'level' => 'elementary', 'tier' => 'free']]])['ok'], 'Free is not a group plan');
        $school = gp_build(['kind' => 'school', 'term' => 12, 'members' => array_fill(0, 6, ['name' => 'Pupil', 'level' => 'middle-school', 'tier' => 'pro'])]);
        $this->assertTrue($school['ok']);
        $this->assertSame(2000, $school['discount_bps'], 'six pupils: the school rate');
    }

    public function test_save_load_and_family_invoice_lines(): void
    {
        $token = gp_save($this->family(), $this->parent());
        $g = gp_load($token);
        $this->assertNotNull($g);
        $this->groups[] = $g['id'];
        $this->assertSame('draft', $g['status']);
        $this->assertCount(2, $g['members']);
        $this->assertTrue(gp_can_view($g, null), 'the browser that built it can open it');
        $_SESSION['gp_tokens'] = [];
        $this->assertTrue(gp_can_view($g, $this->parent()), 'the signed-in buyer can open it');
        $this->assertFalse(gp_can_view($g, null), 'a stranger cannot');
        $this->assertNull(gp_load('not-a-token'));

        [$m1, $m2] = $g['members'];
        $this->assertFalse(gp_quote_lines($this->parent(), $g, [$m1['id'] => self::TOLU, $m2['id'] => self::TOLU])['ok'], 'one child per row');
        $q = gp_quote_lines($this->parent(), $g, [$m1['id'] => self::TOLU, $m2['id'] => self::ADA]);
        $this->assertTrue($q['ok'], $q['error'] ?? '');
        $this->assertCount(2, $q['lines']);
        $this->assertSame('plan.pro', $q['lines'][0]['item_ref']);
        $this->assertSame((int) $m1['amount_minor'], $q['lines'][0]['unit']);
        $this->assertSame((int) $g['total_minor'], array_sum(array_column($q['lines'], 'unit')));
    }

    public function test_usd_transfer_is_confirmed_by_finance(): void
    {
        $this->assertNotContains('usd_grey', gp_pay_methods(), 'hidden until finance adds an account');
        $staff = db_one("SELECT id FROM acc_users WHERE email = 'finance@demo.iqskool.com'");
        $this->assertNotNull($staff);
        $this->assertFalse(gp_transfer_account_save($staff, ['provider' => 'grey', 'currency' => 'USD', 'account_name' => 'X', 'account_number' => '1'])['ok']);
        $this->assertTrue(gp_transfer_account_save($staff, ['provider' => 'grey', 'currency' => 'USD', 'account_name' => 'Test Account', 'account_number' => 'TEST0000001', 'routing_number' => '000000000'])['ok']);
        $this->accounts[] = (string) db_one("SELECT id FROM bil_transfer_accounts WHERE account_number = 'TEST0000001'")['id'];
        $this->assertContains('usd_grey', gp_pay_methods());

        $token = gp_save($this->family(), $this->parent());
        $g = gp_load($token);
        $this->groups[] = $g['id'];
        [$m1, $m2] = $g['members'];
        $r = gp_checkout($this->parent(), $g, [$m1['id'] => self::TOLU, $m2['id'] => self::ADA], 'usd_grey');
        $this->assertTrue($r['ok'], $r['error'] ?? '');
        $g = gp_load($token);
        $this->assertSame('awaiting_transfer', $g['status']);
        $this->assertSame('USD', $g['pay_currency']);
        $this->assertGreaterThan(0, (int) $g['pay_amount_minor']);
        $this->assertSame(0, (int) $g['pay_amount_minor'] % 100, 'whole dollars');
        $this->assertSame(self::TOLU, $g['members'][0]['learner_id']);

        $paid = finance_invoice_mark_paid($staff, (string) $g['invoice_id'], 'GREY-TEST-001');
        $this->assertTrue($paid['ok'], $paid['error'] ?? '');
        $g = gp_load($token);
        $this->assertSame('active', $g['status']);
        $this->assertSame('active', $g['members'][1]['status']);
        $subs = (int) db_one('SELECT COUNT(*) AS n FROM bil_subscriptions WHERE group_plan_id = ?', [$g['id']])['n'];
        $this->assertSame(2, $subs, 'one subscription per child, linked to the group');
        $ent = db_one('SELECT limits FROM bil_entitlements WHERE invoice_id = ? AND learner_id = ?', [$g['invoice_id'], self::ADA]);
        $this->assertSame('plan.elite', json_decode((string) $ent['limits'], true)['product']);
    }
}
