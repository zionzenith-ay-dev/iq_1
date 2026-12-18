<?php
/**
 * IQSkool — POST handler: Get a Tutor booking (/get-a-tutor#book) → en_class_bookings (status 'requested').
 * CSRF, honeypot, rate limit, validation; the hourly rate and total come from en_class_rates on the server, never from
 * the form. Redirects back to the form, which shows the reference and the estimated total. No payment is taken.
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$back = '/get-a-tutor#book';
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    redirect($back);   // honeypot: look successful, store nothing
}
[$limit, $window] = config('security.contact_rate_limit');
if (!rate_limit('tutor:' . bin2hex(client_ip_hash()), (int) $limit, (int) $window)) {
    flash('error', t('marketing.contact.rate_limited'));
    redirect($back);
}
$rates = tutor_class_rates_safe();
[$data, $errors] = tutor_booking_validate($_POST, $rates);
if ($errors !== []) {
    form_fail('tutor_booking', $errors, $_POST, $back);
}
try {
    $user = current_user();
    $ref = tutor_booking_create($data, $user['id'] ?? null);
} catch (Throwable $e) {
    error_log('tutor-booking: ' . $e->getMessage());
    form_fail('tutor_booking', ['subject' => t('marketing.tutor.errors.failed')], $_POST, $back);
}
$_SESSION['tutor_booking'] = ['reference' => $ref, 'subject_code' => $data['subject'], 'category' => $data['category'], 'mode' => $data['mode'],
    'hours_per_week' => (int) $data['hours_per_week'], 'weeks' => (int) $data['weeks'], 'hourly_rate_minor' => $data['hourly_rate_minor'], 'total_minor' => $data['total_minor']];
redirect($back);
