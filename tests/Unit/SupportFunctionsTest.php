<?php
/**
 * IQSkool — Unit tests for includes/support_functions.php: ticket kinds and statuses match the database, every kind has
 * a response target, canned replies have copy, and (with a database) the desk refuses empty replies and short look-ups.
 * Step 0.10
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SupportFunctionsTest extends TestCase
{
    public function test_kinds_statuses_and_targets(): void
    {
        $this->assertSame(['contact', 'school_demo', 'support', 'billing', 'privacy'], SUP_KINDS, 'matches the sup_tickets CHECK');
        $this->assertSame(['new', 'open', 'pending', 'closed'], SUP_STATUSES);
        $this->assertSame([], array_diff(SUP_KINDS, array_keys(SUP_SLA_HOURS)), 'every kind has a first-response target');
        $lang = require dirname(__DIR__, 2) . '/lang/en/support.php';
        $this->assertSame(SUP_MACROS, array_keys($lang['macros']));
        $this->assertSame(SUP_KINDS, array_keys($lang['kinds']));
        foreach ($lang['macros'] as $text) {
            $this->assertStringNotContainsStringIgnoringCase('http', $text, 'canned replies carry no links');
        }
    }

    public function test_with_database(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $staff = ['id' => '00000000-0000-7000-8000-00000000abcd', 'name' => 'Test'];
        $this->assertFalse(sup_reply($staff, 'missing', 'hello', false, 'open')['ok']);
        $this->assertSame([], sup_user_lookup($staff, 'ab'), 'look-ups need at least 3 characters');
        $this->assertFalse(sup_resend_verification($staff, 'missing'));
        $this->assertIsArray(sup_queue(['status' => 'all'], 5));
        $this->assertNotEmpty(sup_help_articles());
        $this->assertArrayHasKey('requests', sup_schools());
    }
}
