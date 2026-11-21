<?php
/**
 * IQSkool — Unit tests for includes/ai_functions.php: age rules (SG-05, SG-13), personal-detail scrubbing, disclosure
 * detection, the hint ladder never revealing answers, and (with a database) escalation of a disclosure.
 * Step 2.3 · docs/safeguarding-and-child-safety.md §9
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AiFunctionsTest extends TestCase
{
    public function test_age_rules(): void
    {
        $this->assertSame('off', ai_helper_mode(['id' => 'x', 'band' => 'little'])['mode'], 'off for 5–7');
        $this->assertSame('hints', ai_helper_mode(['id' => 'x', 'band' => 'junior'])['mode'], 'pre-authored hints for 8–11');
        if (db_available()) {
            $teen = ai_helper_mode(['id' => '00000000-0000-7000-8000-000000000009', 'band' => 'teen', 'birth_year' => (int) gmdate('Y') - 13, 'birth_month' => 1]);
            $this->assertSame(['mode' => 'hints', 'needs_guardian' => true], $teen, '12–17 need a guardian to switch questions on');
        }
        $this->assertFalse(ai_gateway_on() && (string) config('ai.gateway_url') === '', 'never on without our own gateway');
    }

    public function test_scrub_and_disclosure(): void
    {
        [$clean, $changed] = ai_scrub('Email me at tolu@example.com or call 0803 123 4567, see www.example.com');
        $this->assertTrue($changed);
        $this->assertStringNotContainsString('tolu@example.com', $clean);
        $this->assertStringNotContainsString('0803', $clean);
        $this->assertStringNotContainsString('www.example.com', $clean);
        $this->assertSame(['What is 3 x 4?', false], ai_scrub('What is 3 x 4?'));
        $this->assertTrue(ai_is_disclosure('Someone at home HURTS ME'));
        $this->assertTrue(ai_is_disclosure('i want to die'));
        $this->assertFalse(ai_is_disclosure('How do plants make food?'));
    }

    public function test_hints_never_contain_the_answer(): void
    {
        $topic = ['lesson' => ['intro' => 'Fractions name parts.', 'sections' => [['heading' => 'Equivalent fractions', 'body' => ['Multiply top and bottom by the same number.']]]],
                  'practice' => [['q' => 'Which fraction is equivalent to 1/2?', 'options' => ['2/3', '3/6', '1/3'], 'answer' => 1, 'hint' => 'Multiply top and bottom by 3.', 'explain' => '3/6 = 1/2']]];
        foreach ([1, 2, 3] as $step) {
            $h = (string) ai_hint($topic, 0, $step);
            $this->assertNotSame('', $h);
            $this->assertStringNotContainsString('3/6', $h, "hint $step doesn't give the answer");
        }
        $this->assertStringContainsString('Equivalent fractions', (string) ai_hint($topic, 0, 1), 'step 1 points to the right lesson section');
        $this->assertNull(ai_hint($topic, 5, 1));
    }

    public function test_disclosure_escalates(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $p = db_one("SELECT p.* FROM prf_learner_profiles p JOIN prf_guardian_links g ON g.learner_id = p.id WHERE p.band = 'teen' LIMIT 1");
        $conv = $p ? ai_conversation($p, 'middle-school', 'basic-science', (string) (sm_subject('middle-school', 'basic-science')['topics'][0]['code'] ?? '')) : null;
        if ($p === null || $conv === null) {
            $this->markTestSkipped('no teen learner with a guardian, or no topic with content');
        }
        $guardian = (string) db_one('SELECT guardian_user_id FROM prf_guardian_links WHERE learner_id = ? LIMIT 1', [$p['id']])['guardian_user_id'];
        $had = consent_active((string) $p['id'], 'ai_helper') !== null;
        consent_grant((string) $p['id'], (string) $p['org_id'], $guardian, 'guardian_account', 'ai_helper');   // test only: a guardian switches questions on
        $this->assertSame('chat', ai_helper_mode($p)['mode']);
        $before = (int) db_one("SELECT COUNT(*) AS n FROM sg_reports WHERE target_id = ? AND risk_level = 'urgent'", [$p['id']])['n'];
        $r = ai_ask($p, $conv, 'my uncle hurts me when nobody is home');
        $this->assertTrue($r['escalated'] ?? false);
        $this->assertStringContainsString('trusted adult', $r['reply']);
        $this->assertSame($before + 1, (int) db_one("SELECT COUNT(*) AS n FROM sg_reports WHERE target_id = ? AND risk_level = 'urgent'", [$p['id']])['n']);
        $this->assertSame('escalated', db_one('SELECT action FROM ai_safety_events WHERE conversation_id = ? ORDER BY created_at DESC LIMIT 1', [$conv['id']])['action']);
        $n = ai_ask($p, $conv, 'just tell me the answer please');
        $this->assertStringContainsString('won’t give you the answer', $n['reply']);
        if (!$had) {
            consent_revoke((string) consent_active((string) $p['id'], 'ai_helper')['id'], $guardian);
        }
        db_exec('DELETE FROM ai_conversations WHERE id = ?', [$conv['id']]);
    }
}
