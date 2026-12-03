<?php
/**
 * IQSkool — POST handler: contact form → support ticket (sup_tickets). CSRF, honeypot, rate limit, validation.
 * Step 0.6 · Redirects back to /contact (post/redirect/get).
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
if (!feature_on('site.contact_form')) {
    redirect('/contact');
}
if (trim((string) ($_POST['website'] ?? '')) !== '') {   // honeypot: silently accept bots
    flash('success', t('marketing.contact.success'));
    redirect('/contact');
}
if (!bot_check('contact')) {
    form_fail('contact', ['message' => t('common.bot.retry')], $_POST, '/contact');
}
[$limit, $window] = config('security.contact_rate_limit');
if (!rate_limit('contact:' . bin2hex(client_ip_hash()), (int) $limit, (int) $window)) {
    flash('error', t('marketing.contact.rate_limited'));
    redirect('/contact');
}
$topics = array_keys(t_list('marketing.contact.topics'));
[$data, $errors] = validate($_POST, [
    'name' => 'required|min:2|max:120', 'email' => 'required|email|max:254', 'phone' => 'phone|max:30',
    'topic' => 'required|in:' . implode(',', $topics), 'message' => 'required|min:5|max:4000',
]);
if ($errors !== []) {
    form_fail('contact', $errors, $_POST, '/contact');
}
$topicLabel = t('marketing.contact.topics.' . $data['topic']);
site_create_ticket($data['topic'] === 'privacy' ? 'privacy' : 'contact', [
    'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
    'subject' => $topicLabel, 'message' => $data['message'],
]);
flash('success', t('marketing.contact.success'));
redirect('/contact');
