<?php
/**
 * IQSkool — Unit tests for includes/cart_functions.php: the TechKids add-on cart (session-based), its totals from the
 * price book, and the invoice lines it gives billing_quote(). Courses the learner already owns are refused. PL-064
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CartFunctionsTest extends TestCase
{
    private const TOLU = '2461c84f-ba83-566a-882b-0a9db2d7a100';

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
        $this->assertSame(['courses' => [], 'plan' => null], cart());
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
        $this->assertFalse(cart_set_plan('plan.school'), 'only single-learner plans go in the cart');
        $this->assertSame(3, cart_count());
        cart_remove_course('python');
        $this->assertSame(['java'], cart()['courses']);
        cart_clear();
        $this->assertSame(0, cart_count());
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

    public function test_display_currencies(): void
    {
        $c = display_currencies();
        $this->assertSame(['NGN', 'USD', 'EUR', 'GHS', 'ZAR', 'KES'], array_keys($c));
        $this->assertSame(1, (int) $c['NGN'][1], 'naira is the base');
    }
}
