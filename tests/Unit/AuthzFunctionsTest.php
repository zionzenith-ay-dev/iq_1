<?php
/** IQSkool — Unit tests for includes/authz_functions.php. can(): role → relationship → entitlement → consent. Uses the demo seed when loaded. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AuthzFunctionsTest extends TestCase
{
    private const TOLU = '2461c84f-ba83-566a-882b-0a9db2d7a100';   // Elite, parent@demo's child, tutor@demo's booking
    private const ADA = 'a76c91a4-d21e-50cb-86f7-7015496d4949';    // Free, 6, parent@demo's child

    protected function setUp(): void
    {
        if (!db_available() || authz_profile(self::TOLU) === null) {
            $this->markTestSkipped('needs the database with demo seeds');
        }
    }

    private function user(string $email): array
    {
        $u = auth_find_user_by_email($email);
        return ['id' => $u['id'], 'roles' => auth_user_roles($u['id'])];
    }

    public function test_deny_by_default(): void
    {
        $this->assertFalse(can(null, 'role:parent'));
        $this->assertFalse(can($this->user('parent@demo.iqskool.com'), 'no.such.ability', ['learner' => self::TOLU]));
        $this->assertFalse(can($this->user('parent@demo.iqskool.com'), 'learner.view', ['learner' => '00000000-0000-7000-8000-000000000000']));
    }

    public function test_roles(): void
    {
        $this->assertTrue(can($this->user('parent@demo.iqskool.com'), 'role:parent'));
        $this->assertFalse(can($this->user('parent@demo.iqskool.com'), 'role:admin'));
    }

    public function test_relationships(): void
    {
        $parent = $this->user('parent@demo.iqskool.com');
        $teacher = $this->user('teacher@demo.iqskool.com');
        $tutor = $this->user('tutor@demo.iqskool.com');
        $tolu = $this->user('learner@demo.iqskool.com');
        $this->assertSame('guardian', authz_relation($parent, self::TOLU));
        $this->assertSame('self', authz_relation($tolu, self::TOLU));
        $this->assertSame('tutor', authz_relation($tutor, self::TOLU));
        $this->assertNull(authz_relation($teacher, self::TOLU));
        $this->assertTrue(can($tutor, 'learner.view', ['learner' => self::TOLU]));
        $this->assertFalse(can($tutor, 'learner.manage', ['learner' => self::TOLU]));
        $this->assertFalse(can($teacher, 'learner.view', ['learner' => self::TOLU]));
        $this->assertTrue(can($parent, 'learner.manage', ['learner' => self::ADA]));
    }

    public function test_only_adults_pay_and_share(): void
    {
        $parent = $this->user('parent@demo.iqskool.com');
        $tolu = $this->user('learner@demo.iqskool.com');
        $this->assertTrue(can($parent, 'learner.pay', ['learner' => self::TOLU]));
        $this->assertFalse(can($tolu, 'learner.pay', ['learner' => self::TOLU]), 'Tolu is 14');
        $this->assertFalse(can($tolu, 'report.share', ['learner' => self::TOLU]));
        $child = ['id' => 'child-session', 'roles' => ['learner'], 'is_child' => true, 'learner_id' => self::ADA];
        $this->assertFalse(can($child, 'learner.pay', ['learner' => self::ADA]));
        $this->assertSame('self', authz_relation($child, self::ADA));
    }

    public function test_entitlements_follow_the_plan(): void
    {
        $parent = $this->user('parent@demo.iqskool.com');
        $this->assertTrue(can($parent, 'plan:elite', ['learner' => self::TOLU]));
        $this->assertFalse(can($parent, 'plan:pro', ['learner' => self::ADA]));
        $this->assertFalse(can($parent, 'studymate.topic', ['learner' => self::ADA, 'index' => 0]), 'PL-079: Free is outlines only, no lessons');
        $this->assertFalse(can($parent, 'studymate.topic', ['learner' => self::ADA, 'index' => 1]));
        $this->assertFalse(can($parent, 'studymate.topic', ['learner' => self::ADA, 'index' => -1]));
        $this->assertTrue(can($parent, 'studymate.topic', ['learner' => self::TOLU, 'index' => 5]));
        $java = ['slug' => 'java', 'tier' => 'elite'];
        $web = ['slug' => 'web-design', 'tier' => 'elite'];
        $this->assertTrue(can($parent, 'techkids.module', ['learner' => self::TOLU, 'course' => $java, 'index' => 0]), 'module 1 is a free taster');
        $this->assertFalse(can($parent, 'techkids.module', ['learner' => self::TOLU, 'course' => $java, 'index' => 3]), 'TechKids is an add-on: an Elite plan alone does not open it');
        $this->assertTrue(can($parent, 'techkids.module', ['learner' => self::TOLU, 'course' => $web, 'index' => 3]), 'Tolu owns the Web Design add-on (demo seed)');
        $this->assertFalse(can($parent, 'techkids.module', ['learner' => self::ADA, 'course' => $web, 'index' => 3]));
        $this->assertFalse(can($this->user('tutor@demo.iqskool.com'), 'plan:elite', ['learner' => self::TOLU]), 'tutors view, never act as the learner');
    }

    public function test_consent_is_required_for_minors(): void
    {
        $p = authz_profile(self::ADA);
        $this->assertTrue(authz_has_consent($p));
        $this->assertTrue(authz_has_consent(['id' => 'x', 'birth_year' => 1990, 'birth_month' => 1]), 'adults consent for themselves');
        $this->assertFalse(authz_has_consent(['id' => '00000000-0000-7000-8000-000000000000', 'birth_year' => (int) date('Y') - 8, 'birth_month' => 1]));
    }
}
