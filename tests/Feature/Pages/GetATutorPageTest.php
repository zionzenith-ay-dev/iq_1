<?php
/**
 * IQSkool — Feature test for /get-a-tutor: the four student categories, the special classes (English, Yoruba,
 * Mathematics, Science subjects, Commercial subjects) with hourly prices from en_class_rates, the rate table, and the
 * booking form; bookings are priced on the server (rate × hours a week × weeks) and stored in en_class_bookings with a
 * TB- reference. Linked from the footer.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class GetATutorPageTest extends PageTestCase
{
    private function valid(): array
    {
        return ['subject' => 'mathematics', 'category' => 'senior', 'mode' => 'online', 'hours_per_week' => '2', 'weeks' => '4',
                'student_name' => 'Test Student', 'contact_name' => 'Test Parent', 'contact_email' => 'Parent@Example.com',
                'contact_phone' => '08012345678', 'area' => '', 'preferred_times' => 'Saturday mornings', 'notes' => ''];
    }

    public function test_categories_special_classes_and_form(): void
    {
        $html = $this->assertHtmlPage($this->page('/get-a-tutor'), 200, self::copy('marketing.tutor.meta.title'));
        foreach (t_list('marketing.tutor.categories') as $cat) {
            $this->assertStringContainsString(e($cat['title']), $html);
        }
        $this->assertSame(TUTOR_CLASS_SUBJECTS, array_keys(t_list('marketing.tutor.subjects')));
        foreach (t_list('marketing.tutor.subjects') as $s) {
            $this->assertStringContainsString(e($s['title']), $html);
        }
        $this->assertStringContainsString('id="special-classes"', $html);
        $this->assertForm($html, '/handlers/tutor-booking', ['subject', 'category', 'mode', 'hours_per_week', 'weeks', 'student_name', 'contact_name',
            'contact_email', 'contact_phone', 'area', 'preferred_times', 'notes', 'website']);
        $this->assertLabelsMatchFields($html);
        $this->assertStringContainsString('src="' . e(asset('js/tutor-booking.js')) . '"', $html);
        $this->assertStringContainsString('<a href="/get-a-tutor">' . e(self::copy('common.footer.etutor')) . '</a>', $html, 'footer link');
        $this->assertStringContainsString('<option value="yoruba" selected>', $this->page('/get-a-tutor', ['subject' => 'yoruba'])['html']);
    }

    public function test_rates_show_per_hour(): void
    {
        $this->needsDatabase();
        $rates = tutor_class_rates();
        $this->assertSame(TUTOR_CLASS_SUBJECTS, array_values(array_intersect(TUTOR_CLASS_SUBJECTS, array_keys($rates))), 'every subject has rates');
        $html = $this->page('/get-a-tutor')['html'];
        foreach (TUTOR_CLASS_SUBJECTS as $s) {
            $this->assertStringContainsString(e(self::copy('marketing.tutor.from', ['price' => format_money((int) tutor_class_from_rate($rates, $s))])), $html);
        }
        $this->assertStringContainsString(self::copy('marketing.tutor.rates_note'), $html, 'the rate table explains how billing works');
        $this->assertArrayNotHasKey('elementary', $rates['commercial'], 'commercial subjects start at Junior High');
    }

    public function test_quote_and_validation(): void
    {
        $rates = ['mathematics' => ['senior' => ['online' => 400000, 'home' => 550000]]];
        $this->assertSame(['hourly_rate_minor' => 400000, 'hours' => 8, 'total_minor' => 3200000], tutor_class_quote($rates, 'mathematics', 'senior', 'online', 2, 4));
        $this->assertNull(tutor_class_quote($rates, 'yoruba', 'senior', 'online', 2, 4));
        [$data, $errors] = tutor_booking_validate($this->valid(), $rates);
        $this->assertSame([], $errors);
        $this->assertSame(3200000, $data['total_minor'], 'priced on the server');
        [, $errors] = tutor_booking_validate(['mode' => 'home', 'hours_per_week' => '11', 'weeks' => '0'] + $this->valid(), $rates);
        $this->assertArrayHasKey('area', $errors);
        $this->assertArrayHasKey('hours_per_week', $errors);
        $this->assertArrayHasKey('weeks', $errors);
        [, $errors] = tutor_booking_validate(['subject' => 'yoruba'] + $this->valid(), $rates);
        $this->assertSame(self::copy('marketing.tutor.errors.unavailable'), e($errors['subject']));
    }

    public function test_booking_is_stored(): void
    {
        $this->needsDatabase();
        $src = (string) file_get_contents(IQS_ROOT . '/public/handlers/tutor-booking.php');
        foreach (['require_post()', "\$_POST['website']", 'rate_limit(', 'tutor_booking_validate(', 'tutor_booking_create('] as $needle) {
            $this->assertStringContainsString($needle, $src);
        }
        [$data, $errors] = tutor_booking_validate($this->valid(), tutor_class_rates());
        $this->assertSame([], $errors);
        $ref = tutor_booking_create($data);
        try {
            $this->assertMatchesRegularExpression('/^TB-[A-HJ-NP-Z2-9]{6}$/', $ref);
            $row = tutor_booking_by_reference($ref);
            $this->assertSame('requested', $row['status']);
            $this->assertSame((int) $row['hourly_rate_minor'] * 8, (int) $row['total_minor']);
            $this->assertSame('parent@example.com', db_one('SELECT contact_email FROM en_class_bookings WHERE reference = ?', [$ref])['contact_email']);
        } finally {
            db_exec('DELETE FROM en_class_bookings WHERE reference = ?', [$ref]);
        }
    }

    public function test_listed_in_the_public_urls(): void
    {
        foreach (['/get-a-tutor', '/q-fit-academy/media', '/q-fit-academy/events', '/q-fit-academy/register'] as $url) {
            $this->assertContains($url, site_public_urls());
        }
        foreach (['/parents', '/schools', '/teachers'] as $url) {
            $this->assertNotContains($url, site_public_urls(), "$url now redirects to the EdNet hub");
        }
    }
}
