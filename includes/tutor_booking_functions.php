<?php
/**
 * IQSkool — Get a Tutor (/get-a-tutor): special classes in English, Yoruba, Mathematics, Science subjects and
 * Commercial subjects for every student category (the StudyMate levels), billed per hour. Hourly rates live in
 * en_class_rates (subject × category × mode); bookings in en_class_bookings, priced on the server from the rate table.
 * Page: public/get-a-tutor.php · Handler: public/handlers/tutor-booking.php · Tables: migrations 243–244
 * Rates: database/seeds/reference/class_rates.sql (proposed — confirm with the owner) · Spec: docs/DATABASE.md §5.11
 */
declare(strict_types=1);

const TUTOR_CLASS_SUBJECTS = ['english', 'yoruba', 'mathematics', 'sciences', 'commercial'];
const TUTOR_CLASS_CATEGORIES = ['elementary', 'junior', 'senior', 'alevel'];
const TUTOR_CLASS_MODES = ['online', 'home'];

/** Active hourly rates: [subject][category][mode] => hourly_rate_minor. */
function tutor_class_rates(): array
{
    $out = [];
    foreach (db_all("SELECT subject_code, category, mode, hourly_rate_minor FROM en_class_rates WHERE active = 1 AND currency = 'NGN'") as $r) {
        $out[$r['subject_code']][$r['category']][$r['mode']] = (int) $r['hourly_rate_minor'];
    }
    return $out;
}

/** Rates for a page; [] when the database is down (the page then says prices are shown when booking opens). */
function tutor_class_rates_safe(): array
{
    return site_safe('tutor_class_rates', []);
}

/** The lowest hourly rate for a subject across categories and modes, or null. */
function tutor_class_from_rate(array $rates, string $subject): ?int
{
    $all = [];
    foreach ($rates[$subject] ?? [] as $byMode) {
        array_push($all, ...array_values($byMode));
    }
    return $all === [] ? null : min($all);
}

/** Price a booking: hourly rate × hours a week × weeks. Returns null when there is no active rate. */
function tutor_class_quote(array $rates, string $subject, string $category, string $mode, int $hoursPerWeek, int $weeks): ?array
{
    $rate = $rates[$subject][$category][$mode] ?? null;
    if ($rate === null) {
        return null;
    }
    return ['hourly_rate_minor' => $rate, 'hours' => $hoursPerWeek * $weeks, 'total_minor' => $rate * $hoursPerWeek * $weeks];
}

/**
 * Check a booking form. Returns [clean data, errors]; the data gains the quote (rate and total) when it is valid.
 * @return array{0:array,1:array<string,string>}
 */
function tutor_booking_validate(array $input, array $rates): array
{
    [$data, $errors] = validate($input, [
        'subject' => 'required|in:' . implode(',', TUTOR_CLASS_SUBJECTS), 'category' => 'required|in:' . implode(',', TUTOR_CLASS_CATEGORIES),
        'mode' => 'required|in:' . implode(',', TUTOR_CLASS_MODES), 'hours_per_week' => 'required|int', 'weeks' => 'required|int',
        'student_name' => 'required|min:2|max:120', 'contact_name' => 'required|min:2|max:120', 'contact_email' => 'required|email|max:254',
        'contact_phone' => 'required|phone|max:30', 'area' => 'max:160', 'preferred_times' => 'max:160', 'notes' => 'max:1000',
    ]);
    $hours = (int) ($data['hours_per_week'] ?? 0);
    $weeks = (int) ($data['weeks'] ?? 0);
    if (!isset($errors['hours_per_week']) && ($hours < 1 || $hours > 10)) {
        $errors['hours_per_week'] = t('marketing.tutor.errors.hours');
    }
    if (!isset($errors['weeks']) && ($weeks < 1 || $weeks > 24)) {
        $errors['weeks'] = t('marketing.tutor.errors.weeks');
    }
    if (($data['mode'] ?? '') === 'home' && trim((string) ($data['area'] ?? '')) === '') {
        $errors['area'] = t('marketing.tutor.errors.area');
    }
    if (!isset($errors['subject']) && !isset($errors['category']) && !isset($errors['mode'])) {
        $quote = tutor_class_quote($rates, (string) $data['subject'], (string) $data['category'], (string) $data['mode'], $hours, $weeks);
        if ($quote === null) {
            $errors['subject'] = t('marketing.tutor.errors.unavailable');
        } else {
            $data += $quote;
        }
    }
    return [$data, $errors];
}

/** Store a checked booking (status 'requested'); returns its reference. */
function tutor_booking_create(array $data, ?string $userId = null): string
{
    $ref = qf_reference('TB');
    db_exec('INSERT INTO en_class_bookings (id, reference, user_id, subject_code, category, mode, hours_per_week, weeks, hourly_rate_minor,
        total_minor, currency, student_name, contact_name, contact_email, contact_phone, area, preferred_times, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
        uuid7(), $ref, $userId, $data['subject'], $data['category'], $data['mode'], (int) $data['hours_per_week'], (int) $data['weeks'],
        (int) $data['hourly_rate_minor'], (int) $data['total_minor'], 'NGN', $data['student_name'], $data['contact_name'],
        mb_strtolower((string) $data['contact_email']), $data['contact_phone'], (string) ($data['area'] ?? ''),
        (string) ($data['preferred_times'] ?? ''), (string) ($data['notes'] ?? ''),
    ]);
    return $ref;
}

/** A booking by its reference (for the confirmation panel), or null. */
function tutor_booking_by_reference(string $ref): ?array
{
    return db_one('SELECT reference, subject_code, category, mode, hours_per_week, weeks, hourly_rate_minor, total_minor, student_name, status
        FROM en_class_bookings WHERE reference = ?', [$ref]);
}
