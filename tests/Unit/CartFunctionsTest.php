<?php
/**
 * IQSkool — Unit tests for includes/cart_functions.php: the cart (session-based): TechKids courses, a plan and, since PL-070, EdNet courses, Resource Hub items and specialist programmes, its totals from the
 * price book, and the invoice lines it gives billing_quote(). Courses the learner already owns are refused. PL-064
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CartFunctionsTest extends TestCase
{
    private const TOLU = '2461c84f-ba83-566a-882b-0a9db2d7a100';
    private const ADA = 'a76c91a4-d21e-50cb-86f7-7015496d4949';

    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available (CI runs this with MariaDB)');
        }
        $_COOKIE[(string) config('security.session_name')] = 'test';   // cart() reads the session only when a session cookie exists
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        unset($_COOKIE[(string) config('security.session_name')]);
        $_SESSION = [];
    }

    public function test_no_session_cookie_means_an_empty_cart(): void
    {
        unset($_COOKIE[(string) config('security.session_name')]);
        $this->assertSame(['courses' => [], 'plan' => null, 'items' => [], 'for' => ['level' => null, 'age' => null]], cart());
        $this->assertSame(0, cart_count());
    }

    public function test_add_remove_and_plan(): void
    {
        $this->assertTrue(cart_add_course('python'));
        $this->assertTrue(cart_add_course('python'), 'adding twice keeps one');
        $this->assertTrue(cart_add_course('java'));
        $this->assertFalse(cart_add_course('not-a-course'));
        $this->assertSame(['python', 'java'], cart()['courses']);
        $this->assertTrue(cart_set_plan('plan.elite'));
        $this->assertFalse(cart_set_plan('plan.school'), 'school plans are quoted, not carted');
        $this->assertSame(3, cart_count());
        cart_remove_course('python');
        $this->assertSame(['java'], cart()['courses']);
        cart_clear();
        $this->assertSame(0, cart_count());
    }

    public function test_plan_is_bought_for_a_class_category_and_age(): void
    {
        $this->assertTrue(cart_set_plan('plan.pro', null, 8));
        $this->assertSame(['level' => 'elementary', 'age' => 8], cart()['for'], 'an age alone picks the category');
        $this->assertTrue(cart_set_plan('plan.pro', 'high-school', 15));
        $this->assertSame(['level' => 'high-school', 'age' => 15], cart()['for']);
        $this->assertTrue(cart_set_plan('plan.pro', 'not-a-level', 40));
        $this->assertSame(['level' => 'high-school', 'age' => 15], cart()['for'], 'bad input keeps the last choice');
        $this->assertSame('High School · Age 15', cart_for_label(cart()));
        $this->assertTrue(cart_set_plan(null));
        $this->assertSame(['level' => null, 'age' => null], cart()['for']);
        $this->assertSame('', cart_for_label(cart()));
    }

    public function test_checkout_keeps_the_category_on_the_child_for_single_plans_only(): void
    {
        $was = (db_one('SELECT studymate_level FROM prf_learner_profiles WHERE id = ?', [self::TOLU])['studymate_level'] ?? null);
        try {
            cart_apply_level(['plan' => 'bulk.family', 'for' => ['level' => 'a-level', 'age' => null]], self::TOLU);
            $this->assertSame($was, (db_one('SELECT studymate_level FROM prf_learner_profiles WHERE id = ?', [self::TOLU])['studymate_level'] ?? null), 'family plans keep each child\'s own category');
            cart_apply_level(['plan' => 'plan.pro', 'for' => ['level' => 'a-level', 'age' => 18]], self::TOLU);
            $this->assertSame('a-level', (db_one('SELECT studymate_level FROM prf_learner_profiles WHERE id = ?', [self::TOLU])['studymate_level'] ?? null));
        } finally {
            db_exec('UPDATE prf_learner_profiles SET studymate_level = ? WHERE id = ?', [$was, self::TOLU]);
        }
    }

    public function test_cart_is_capped(): void
    {
        $slugs = array_keys(cart_course_catalogue());
        $this->assertGreaterThan(CART_MAX_COURSES, count($slugs));
        foreach (array_slice($slugs, 0, CART_MAX_COURSES) as $s) {
            $this->assertTrue(cart_add_course($s));
        }
        $this->assertFalse(cart_add_course($slugs[CART_MAX_COURSES]));
    }

    public function test_summary_uses_price_book_fees(): void
    {
        cart_add_course('python');
        cart_set_plan('plan.pro');
        $s = cart_summary(3);
        $fee = (int) techkids_course('python')['fee_minor'];
        $plan = (int) billing_price('plan.pro', 3)['amount_minor'];
        $this->assertSame($fee, $s['courses'][0]['amount']);
        $this->assertSame($plan, $s['plan']['amount']);
        $this->assertSame($fee + $plan, $s['total']);
        $this->assertStringContainsString('data-money="' . $fee . '"', money_html($fee));
    }

    public function test_quote_lines_refuse_owned_courses(): void
    {
        $ok = cart_quote_lines(['courses' => ['java'], 'plan' => 'plan.pro'], self::TOLU, 3);
        $this->assertArrayHasKey('lines', $ok);
        $this->assertSame(['plan', 'techkids'], array_column($ok['lines'], 'item_type'));
        $this->assertNull($ok['lines'][1]['term_months'], 'a course is paid once, not per term');
        $this->assertArrayHasKey('error', cart_quote_lines(['courses' => ['web-design'], 'plan' => null], self::TOLU, 3), 'Tolu already owns Web Design (demo seed)');
        $this->assertArrayHasKey('error', cart_quote_lines(['courses' => [], 'plan' => null], self::TOLU, 3), 'an empty cart has nothing to pay');
    }

    public function test_family_plan_covers_the_chosen_children(): void
    {
        $this->assertTrue(cart_set_plan('bulk.family'), 'Family plans can go in the cart (PL-067)');
        $cart = ['courses' => [], 'plan' => 'bulk.family'];
        $this->assertArrayHasKey('error', cart_quote_lines($cart, '', 3, [self::TOLU]), 'one child is below the Family minimum');
        $ok = cart_quote_lines($cart, '', 3, [self::TOLU, self::ADA, self::TOLU]);
        $this->assertArrayHasKey('lines', $ok, 'no course learner is needed for a plan-only Family cart');
        $this->assertCount(3, $ok['lines'], 'one header line and one line per child, duplicates dropped');
        $this->assertNull($ok['lines'][0]['learner_id']);
        $this->assertGreaterThan(0, $ok['lines'][0]['unit']);
        $this->assertSame([self::TOLU, self::ADA], array_column(array_slice($ok['lines'], 1), 'learner_id'));
        $this->assertSame([0, 0], array_column(array_slice($ok['lines'], 1), 'unit'));
    }

    public function test_courses_and_single_plans_need_a_learner(): void
    {
        $this->assertArrayHasKey('error', cart_quote_lines(['courses' => [], 'plan' => 'plan.pro'], '', 3));
        $this->assertArrayHasKey('error', cart_quote_lines(['courses' => ['java'], 'plan' => 'bulk.family'], '', 3, [self::TOLU, self::ADA]));
        $ok = cart_quote_lines(['courses' => ['java'], 'plan' => 'bulk.family'], self::TOLU, 3, [self::TOLU, self::ADA]);
        $this->assertSame(['plan', 'plan', 'plan', 'techkids'], array_column($ok['lines'], 'item_type'));
    }

    public function test_items_for_ednet_courses_resources_and_specialists(): void
    {
        $course = (string) array_key_first(cpd_price_list());
        $this->assertNotSame('', $course, 'published EdNet courses have prices');
        $this->assertTrue(cart_add_item('ednet', $course, 6));
        $this->assertFalse(cart_add_item('ednet', $course, 5), 'only the 3, 6 and 12-month terms');
        $this->assertFalse(cart_add_item('ednet', 'no-such-course', 3));
        $this->assertTrue(cart_add_item('resource', 'sample-jss1-maths-workbook', 12), 'a resource ignores the term: it is a one-off purchase (PL-074)');
        $this->assertFalse(cart_add_item('resource', 'no-such-item', 0));
        $this->assertFalse(cart_add_item('toy', 'x', 3), 'unknown kinds are refused');
        $this->assertTrue(cart_add_item('ednet', $course, 12), 'adding again updates the term');
        $this->assertCount(2, cart()['items']);
        $this->assertEquals(['ednet' => 12, 'resource' => 0], array_column(cart()['items'], 'months', 'kind'), 'EdNet course 12 months; resource once');
        $this->assertSame(2, cart_count());
        $s = cart_summary(3);
        $amounts = array_column($s['items'], 'amount', 'kind');
        $this->assertSame((int) billing_price('course.' . $course, 12)['amount_minor'], $amounts['ednet']);
        $this->assertSame((int) rh_paid_items()['sample-jss1-maths-workbook']['price'], $amounts['resource'], 'the one-off price');
        $this->assertSame($amounts['ednet'] + $amounts['resource'], $s['total']);
        $this->assertFalse(cart_needs_learner(cart()), 'EdNet courses and resources can be for the parent');
        cart_remove_item('ednet', $course);
        $this->assertSame(['resource'], array_column(cart()['items'], 'kind'));
    }

    public function test_addons_checklist_lists_and_syncs_the_cart(): void
    {
        $lists = cart_addon_lists();
        $this->assertSame(['techkids', 'ednet', 'resource'], array_keys($lists));
        $this->assertNotEmpty($lists['techkids']);
        $this->assertNotEmpty($lists['ednet']);
        $this->assertNotEmpty($lists['resource']);
        $ednet = 'ednet:' . array_key_first(cpd_price_list());
        $shown = ['course:python', $ednet, 'resource:sample-jss1-maths-workbook', 'course:not-a-course', 'toy:x'];
        $r = cart_sync_addons($shown, ['course:python', $ednet, 'resource:sample-jss1-maths-workbook', 'course:not-a-course']);
        $this->assertSame(['added' => 3, 'removed' => 0, 'failed' => 1], $r, 'unknown courses fail; bad keys are ignored');
        $this->assertSame(3, cart_count());
        $this->assertSame(3, array_column(cart()['items'], 'months', 'kind')['ednet'], 'EdNet add-ons are 3 months');
        $in = array_column(array_merge(...array_values(cart_addon_lists())), 'in', 'key');
        $this->assertTrue($in['course:python'] && $in[$ednet] && $in['resource:sample-jss1-maths-workbook'], 'ticked rows show as in the cart');
        $this->assertSame(['added' => 0, 'removed' => 0, 'failed' => 0], cart_sync_addons($shown, ['course:python', $ednet, 'resource:sample-jss1-maths-workbook']), 'no change, no work');
        $this->assertSame(['added' => 0, 'removed' => 2, 'failed' => 0], cart_sync_addons($shown, ['course:python']), 'unticked rows come out');
        $this->assertSame(['python'], cart()['courses']);
        $this->assertSame([], cart()['items']);
        cart_add_course('java');
        cart_sync_addons(['course:python'], []);
        $this->assertSame(['java'], cart()['courses'], 'rows that were not shown are left alone');
    }

    public function test_specialist_items_need_valid_hours_and_a_learner(): void
    {
        $offers = array_values(array_filter(mentoring_browse(), fn ($o) => $o['status'] === 'open'));
        if ($offers === []) {
            $this->markTestSkipped('No open specialist programme in the demo seed');
        }
        $id = (string) $offers[0]['id'];
        $this->assertFalse(cart_add_item('specialist', $id, 1, 5), 'hours come from payments.mentoring_hours');
        $this->assertFalse(cart_add_item('specialist', $id, 2, 4), 'months come from payments.mentoring_months');
        $this->assertFalse(cart_add_item('specialist', 'not-a-uuid', 1, 4));
        $this->assertTrue(cart_add_item('specialist', $id, 3, 4));
        $info = cart_item_info(cart()['items'][0]);
        $this->assertSame((int) $offers[0]['hourly_rate_minor'] * 4 * 3, $info['amount'], 'rate × hours × months');
        $this->assertTrue(cart_needs_learner(cart()));
        $this->assertArrayHasKey('error', cart_quote_lines(cart(), '', 3), 'a specialist programme is for a child');
    }

    public function test_quote_lines_for_items(): void
    {
        $course = (string) array_key_first(cpd_price_list());
        $cart = ['courses' => [], 'plan' => null, 'items' => [
            ['kind' => 'ednet', 'ref' => $course, 'months' => 3, 'hours' => null],
            ['kind' => 'resource', 'ref' => 'sample-jss1-maths-workbook', 'months' => 0, 'hours' => null],
        ]];
        $ok = cart_quote_lines($cart, '', 3);
        $this->assertArrayHasKey('lines', $ok, 'no learner is needed: the parent can take them');
        $this->assertSame(['course', 'resource'], array_column($ok['lines'], 'item_type'));
        $this->assertSame([3, null], array_column($ok['lines'], 'term_months'), 'a resource has no term');
        $this->assertNull($ok['lines'][0]['learner_id']);
        $this->assertSame(self::TOLU, cart_quote_lines($cart, self::TOLU, 3)['lines'][1]['learner_id'], 'a resource can be for a child');
    }

    public function test_display_currencies(): void
    {
        $c = display_currencies();
        $this->assertSame(['NGN', 'USD', 'EUR', 'GHS', 'ZAR', 'KES', 'CAD', 'EGP'], array_keys($c));
        $this->assertSame(1, (int) $c['NGN'][1], 'naira is the base');
    }
}
