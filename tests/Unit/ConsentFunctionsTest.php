<?php
/**
 * IQSkool — Unit tests for includes/consent_functions.php (SG-02): methods match the database, and (with a database)
 * granting is idempotent per scope with a "granted" event, consent switches features off when withdrawn, and a
 * withdrawn consent can't be withdrawn twice. Uses a throwaway learner profile that it removes afterwards.
 * Step 0.7 · docs/safeguarding-and-child-safety.md §2
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ConsentFunctionsTest extends TestCase
{
    public function test_methods_match_the_database_check(): void
    {
        $this->assertSame(['card_check', 'otp_verified_phone', 'school_agent', 'id_check', 'guardian_email_link', 'guardian_account'], CONSENT_METHODS);
        $lang = require dirname(__DIR__, 2) . '/lang/en/safety.php';
        $this->assertSame(CONSENT_METHODS, array_keys($lang['methods']), 'every method has a label for the safeguarding console');
    }

    public function test_grant_check_and_withdraw(): void
    {
        if (!db_available() || consent_policy_id() === null) {
            $this->markTestSkipped('database with reference seeds not available');
        }
        $guardian = db_one("SELECT id FROM acc_users WHERE role_primary = 'guardian' LIMIT 1");
        if ($guardian === null) {
            $this->markTestSkipped('no guardian account to act as');
        }
        $org = (string) db_one("SELECT id FROM org_organizations WHERE type = 'household' LIMIT 1")['id'];
        $learner = uuid7();
        db_exec("INSERT INTO prf_learner_profiles (id, org_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES (?, ?, ?, 'Consent test', 2018, 1, 'junior')", [$learner, $org, uuid7()]);
        try {
            $profile = ['id' => $learner, 'birth_year' => 2018, 'birth_month' => 1];
            $this->assertFalse(authz_has_consent($profile), 'no consent yet');
            $this->assertNull(consent_grant($learner, $org, $guardian['id'], 'not_a_method'));
            $id = consent_grant($learner, $org, $guardian['id'], 'guardian_account');
            $this->assertNotNull($id);
            $this->assertSame($id, consent_grant($learner, $org, $guardian['id'], 'guardian_account'), 'granting again keeps the active consent');
            $this->assertTrue(authz_has_consent($profile));
            $records = consent_records($learner);
            $this->assertCount(1, $records);
            $this->assertSame(['granted'], array_column($records[0]['events'], 'event'));
            $this->assertTrue(consent_revoke($id, $guardian['id']));
            $this->assertFalse(consent_revoke($id, $guardian['id']), 'already withdrawn');
            $this->assertFalse(authz_has_consent($profile), 'features stop at once');
            $this->assertSame(['granted', 'revoked'], array_column(consent_records($learner)[0]['events'], 'event'));
        } finally {
            db_exec('DELETE e FROM cns_consent_events e JOIN cns_consents c ON c.id = e.consent_id WHERE c.learner_id = ?', [$learner]);
            db_exec('DELETE FROM cns_consents WHERE learner_id = ?', [$learner]);
            db_exec('DELETE FROM prf_learner_profiles WHERE id = ?', [$learner]);
        }
    }
}
