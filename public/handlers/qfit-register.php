<?php
/**
 * IQSkool — POST handler: Q-fit Academy club registration (/q-fit-academy/register) → qf_registrations.
 * CSRF, honeypot, rate limit, validation (age range, consent) · Redirects back to the form, which shows the reference.
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$back = '/q-fit-academy/register';
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    redirect($back);   // honeypot: look successful, store nothing
}
[$limit, $window] = config('security.contact_rate_limit');
if (!rate_limit('qfit:' . bin2hex(client_ip_hash()), (int) $limit, (int) $window)) {
    flash('error', t('marketing.contact.rate_limited'));
    redirect($back);
}
[$data, $errors] = qf_registration_validate($_POST);
if ($errors !== []) {
    form_fail('qfit_register', $errors, $_POST, $back);
}
try {
    $ref = qf_registration_create($data);
} catch (Throwable $e) {
    error_log('qfit-register: ' . $e->getMessage());
    form_fail('qfit_register', ['location' => t('marketing.qfit.register.errors.failed')], $_POST, $back);
}
$_SESSION['qfit_registration'] = ['ref' => $ref, 'location' => $data['location']];
redirect($back);
