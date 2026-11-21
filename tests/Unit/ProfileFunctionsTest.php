<?php
/**
 * IQSkool — Unit tests for includes/profile_functions.php (child PIN and picture sign-in, step 0.7b): easy PINs and
 * one-picture sequences are refused, form input is cleaned, adding a child checks age, consent and the secret, and
 * (with a database) a guardian adds a child, only that guardian can change the login, a right secret signs in, and
 * five wrong tries lock the profile. docs/auth-guide.md §6 · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ProfileFunctionsTest extends TestCase
{
    public function test_pictures_and_avatars(): void
    {
        $pics = child_pictures();
        $this->assertCount(12, $pics);
        foreach ($pics as $code => [$emoji, $label]) {
            $this->assertMatchesRegularExpression('/^[a-z]+$/', $code, 'codes survive child_secret_from_input()');
            $this->assertNotSame('', $emoji);
            $this->assertNotSame('', $label, 'every picture has a spoken label');
        }
        $a = child_avatar(['pseudo_id' => 'p-1']);
        $this->assertSame($a, child_avatar(['pseudo_id' => 'p-1']), 'stable');
        $this->assertSame(child_avatar(['avatar_id' => 'x', 'pseudo_id' => 'p-1']), child_avatar(['avatar_id' => 'x', 'pseudo_id' => 'p-2']), 'avatar_id wins');
    }

    public function test_pin_rules(): void
    {
        foreach (['3851', '904172', '7395'] as $ok) {
            $this->assertSame([], child_secret_problems('pin', $ok), $ok);
        }
        foreach (['123', '1234567', '12a4', ''] as $bad) {
            $this->assertSame([t('child.pin_format', ['min' => 4, 'max' => 6])], child_secret_problems('pin', $bad), "format: $bad");
        }
        foreach (['1111', '1234', '4321', '7890', '2580', '1212'] as $easy) {
            $this->assertSame([t('child.pin_easy')], child_secret_problems('pin', $easy), "easy: $easy");
        }
    }

    public function test_picture_rules(): void
    {
        $this->assertSame([], child_secret_problems('picture', 'lion-moon-car-star'));
        $this->assertSame([t('child.picture_easy')], child_secret_problems('picture', 'lion-lion-lion-lion'));
        foreach (['lion-moon-car', 'lion-moon-car-star-fish', 'lion-moon-car-dragon', ''] as $bad) {
            $this->assertSame([t('child.picture_format', ['n' => 4])], child_secret_problems('picture', $bad), "format: $bad");
        }
        $this->assertSame([t('common.validation.in')], child_secret_problems('password', 'x'));
    }

    public function test_secret_from_input(): void
    {
        $this->assertSame('3851', child_secret_from_input('pin', ['pin' => ' 38-51 ']));
        $this->assertSame('lion-moon-car-star', child_secret_from_input('picture', ['pic1' => 'lion', 'pic2' => 'moon', 'pic3' => 'car', 'pic4' => 'star']));
        $this->assertSame('lion-moon', child_secret_from_input('picture', ['pic1' => 'lion', 'pic2' => '<moon>', 'pic3' => '1']), 'junk removed, gaps dropped');
    }

    public function test_add_child_validation(): void
    {
        $year = (int) gmdate('Y');
        $r = child_add('nobody', ['name' => 'A', 'birth_year' => $year - 2, 'birth_month' => 1, 'method' => 'pin', 'pin' => '1111']);
        $this->assertFalse($r['ok']);
        $this->assertArrayHasKey('name', $r['errors']);
        $this->assertSame(t('child.age_range'), $r['errors']['birth_year'], 'under 5 refused');
        $this->assertSame(t('child.pin_easy'), $r['errors']['pin']);
        $this->assertSame(t('child.consent_required'), $r['errors']['consent']);
        $r = child_add('nobody', ['name' => 'Ada', 'birth_year' => $year - 19, 'birth_month' => 1, 'method' => 'picture', 'consent' => '1']);
        $this->assertSame(t('child.age_range'), $r['errors']['birth_year'], 'adults are not child profiles');
        $this->assertArrayHasKey('pic1', $r['errors']);
    }

    public function test_guardian_adds_child_and_child_signs_in_with_lockout(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $parent = auth_find_user_by_email('parent@demo.iqskool.test');
        $other = auth_find_user_by_email('teacher@demo.iqskool.test');
        $this->assertNotNull($parent, 'demo data loaded');
        $r = child_add($parent['id'], ['name' => 'Unit Kid', 'birth_year' => (int) gmdate('Y') - 7, 'birth_month' => 1, 'method' => 'pin', 'pin' => '3851', 'consent' => '1']);
        $this->assertTrue($r['ok'], json_encode($r['errors'] ?? []));
        $id = $r['learner_id'];
        try {
            $child = child_for_guardian($parent['id'], $id);
            $this->assertSame('Unit Kid', $child['display_name']);
            $this->assertSame('little', $child['band'], 'age 6–7 → the 5–7 band');
            $this->assertSame('pin', $child['login_method']);
            $this->assertNull(child_for_guardian($other['id'], $id), 'other adults cannot see the child');
            $this->assertFalse(child_set_login($other['id'], $id, ['method' => 'pin', 'pin' => '9051'])['ok']);

            $profile = fn (): array => db_one('SELECT p.*, l.method, l.secret_hash, l.failed_attempts, l.locked_until FROM prf_learner_profiles p JOIN acc_learner_logins l ON l.learner_id = p.id WHERE p.id = ?', [$id]);
            $this->assertTrue(child_check_secret($profile(), ['pin' => '3851'])['ok']);
            for ($i = 1; $i < 5; $i++) {
                $this->assertSame('invalid', child_check_secret($profile(), ['pin' => '0000'])['error']);
            }
            $this->assertSame('locked', child_check_secret($profile(), ['pin' => '0000'])['error'], 'fifth wrong try locks');
            $this->assertSame('locked', child_check_secret($profile(), ['pin' => '3851'])['error'], 'even the right PIN waits');

            $this->assertTrue(child_set_login($parent['id'], $id, ['method' => 'picture', 'pic1' => 'lion', 'pic2' => 'moon', 'pic3' => 'car', 'pic4' => 'star'])['ok']);
            $this->assertTrue(child_check_secret($profile(), ['pic1' => 'lion', 'pic2' => 'moon', 'pic3' => 'car', 'pic4' => 'star'])['ok'], 'changing the login unlocks');
        } finally {
            db_exec('DELETE FROM acc_learner_logins WHERE learner_id = ?', [$id]);
            db_exec('DELETE FROM prf_guardian_links WHERE learner_id = ?', [$id]);
            db_exec('DELETE e FROM cns_consent_events e JOIN cns_consents c ON c.id = e.consent_id WHERE c.learner_id = ?', [$id]);
            db_exec('DELETE FROM cns_consents WHERE learner_id = ?', [$id]);
            db_exec('DELETE FROM prf_learner_profiles WHERE id = ?', [$id]);
        }
    }
}
