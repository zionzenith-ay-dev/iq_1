<?php
/**
 * IQSkool — POST handler: school demo request (/ednet Schools tab) → support ticket kind 'school_demo'.
 * Step 0.6 · CSRF, honeypot, rate limit, validation · Redirects to the EdNet Schools tab: with #demo (the form's pop-up) after a problem, without it after a request is sent.
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    flash('success', t('marketing.contact.success'));
    redirect('/ednet?tab=schools#demo');
}
[$limit, $window] = config('security.contact_rate_limit');
if (!rate_limit('demo:' . bin2hex(client_ip_hash()), (int) $limit, (int) $window)) {
    flash('error', t('marketing.contact.rate_limited'));
    redirect('/ednet?tab=schools#demo');
}
[$data, $errors] = validate($_POST, [
    'name' => 'required|min:2|max:120', 'email' => 'required|email|max:254', 'phone' => 'phone|max:30',
    'organisation' => 'required|min:2|max:160', 'role' => 'required|max:40', 'learners_count' => 'int', 'message' => 'max:4000',
]);
if ($errors !== []) {
    form_fail('school_demo', $errors, $_POST, '/ednet?tab=schools#demo');
}
site_create_ticket('school_demo', [
    'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'organisation' => $data['organisation'],
    'role' => $data['role'], 'learners_count' => $data['learners_count'], 'subject' => 'School demo: ' . $data['organisation'],
    'message' => $data['message'] ?? '',
]);
flash('success', t('marketing.contact.success'));
redirect('/ednet?tab=schools');
