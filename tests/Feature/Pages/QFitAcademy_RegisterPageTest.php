<?php
/**
 * IQSkool — Feature test for /q-fit-academy/register: the club registration form (separate from IQSkool sign-up) for
 * the two locations (Akobo, University of Ibadan; ?location= preselects one), the tracks, the child and guardian fields
 * and consent; the handler is POST-only with CSRF, honeypot and rate limit; validation checks the age range and consent;
 * a valid registration is stored in qf_registrations with a QF- reference.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class QFitAcademy_RegisterPageTest extends PageTestCase
{
    private function valid(): array
    {
        return ['location' => 'ui', 'programme' => 'both', 'child_name' => 'Test Child', 'child_dob' => (new \DateTimeImmutable('-9 years'))->format('Y-m-d'),
                'experience' => 'none', 'guardian_name' => 'Test Parent', 'guardian_email' => 'parent@example.com', 'guardian_phone' => '+234 801 234 5678',
                'preferred_days' => 'saturday', 'notes' => '', 'consent' => '1'];
    }

    public function test_form_for_two_locations(): void
    {
        $html = $this->assertHtmlPage($this->page('/q-fit-academy/register'), 200, self::copy('marketing.qfit.register.meta.title'));
        $this->assertForm($html, '/handlers/qfit-register', ['location', 'programme', 'child_name', 'child_dob', 'experience', 'guardian_name',
            'guardian_email', 'guardian_phone', 'preferred_days', 'notes', 'consent', 'website']);
        $this->assertLabelsMatchFields($html);
        $this->assertSame(2, substr_count($html, 'name="location"'), 'Akobo and UI only');
        $this->assertStringContainsString(self::copy('marketing.qfit.register.note'), $html, 'separate from sign-up');
        $this->assertStringNotContainsString('name="location" value="ui" checked', $html);
        $this->assertStringContainsString('name="location" value="ui" checked', $this->page('/q-fit-academy/register', ['location' => 'ui'])['html']);
    }

    public function test_handler_is_guarded(): void
    {
        $src = (string) file_get_contents(IQS_ROOT . '/public/handlers/qfit-register.php');
        foreach (['require_post()', "\$_POST['website']", 'rate_limit(', 'qf_registration_validate(', 'qf_registration_create('] as $needle) {
            $this->assertStringContainsString($needle, $src);
        }
    }

    public function test_validation(): void
    {
        [, $errors] = qf_registration_validate($this->valid());
        $this->assertSame([], $errors);
        [, $errors] = qf_registration_validate(['location' => 'lagos', 'consent' => ''] + $this->valid());
        $this->assertArrayHasKey('location', $errors);
        $this->assertArrayHasKey('consent', $errors);
        [, $errors] = qf_registration_validate(['child_dob' => (new \DateTimeImmutable('-3 years'))->format('Y-m-d')] + $this->valid());
        $this->assertSame(self::copy('marketing.qfit.register.errors.age', ['min' => '5', 'max' => '17']), e($errors['child_dob']));
        [, $errors] = qf_registration_validate(['child_dob' => '2019-02-30'] + $this->valid());
        $this->assertArrayHasKey('child_dob', $errors);
    }

    public function test_registration_is_stored(): void
    {
        $this->needsDatabase();
        [$data] = qf_registration_validate($this->valid());
        $ref = qf_registration_create($data);
        try {
            $this->assertMatchesRegularExpression('/^QF-[A-HJ-NP-Z2-9]{6}$/', $ref);
            $row = db_one('SELECT location, programme, status, guardian_email, consent_at FROM qf_registrations WHERE reference = ?', [$ref]);
            $this->assertSame(['ui', 'both', 'new', 'parent@example.com'], [$row['location'], $row['programme'], $row['status'], $row['guardian_email']]);
            $this->assertNotNull($row['consent_at']);
        } finally {
            db_exec('DELETE FROM qf_registrations WHERE reference = ?', [$ref]);
        }
    }
}
