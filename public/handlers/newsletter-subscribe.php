<?php
/**
 * IQSkool — POST handler: newsletter. action=subscribe (footer form: email, 18+ confirmation, honeypot, rate limit)
 * sends a confirmation email and always answers the same way; action=confirm|unsubscribe come from the buttons on
 * /newsletter?token= (never on a plain link visit, so mail scanners can't confirm or unsubscribe anyone).
 * Step 0.6 · docs/privacy-engineering.md · Post/redirect/get.
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$action = (string) ($_POST['action'] ?? 'subscribe');
$back = (string) ($_POST['return'] ?? '/newsletter');
if (!preg_match('#^/[a-z0-9/_-]*$#', $back)) {
    $back = '/';
}

if ($action === 'confirm' || $action === 'unsubscribe') {
    $token = (string) ($_POST['token'] ?? '');
    $ok = $action === 'confirm' ? newsletter_confirm($token) : newsletter_unsubscribe($token);
    flash($ok ? 'success' : 'error', t($ok ? ($action === 'confirm' ? 'marketing.newsletter.confirmed' : 'marketing.newsletter.unsubscribed') : 'marketing.newsletter.invalid'));
    redirect('/newsletter');
}

if (!feature_on('site.newsletter')) {
    redirect($back);
}
if (trim((string) ($_POST['website'] ?? '')) !== '') {   // honeypot: look successful to bots
    flash('success', t('marketing.newsletter.check_inbox'));
    redirect($back);
}
if (!bot_check('newsletter')) {
    flash('error', t('common.bot.retry'));
    redirect($back);
}
[$limit, $window] = config('security.newsletter_rate_limit');
if (!rate_limit('newsletter:' . bin2hex(client_ip_hash()), (int) $limit, (int) $window)) {
    flash('error', t('marketing.contact.rate_limited'));
    redirect($back);
}
[$data, $errors] = validate($_POST, ['email' => 'required|email|max:254', 'adult' => 'required']);
if ($errors !== []) {
    flash('error', isset($errors['adult']) ? t('marketing.newsletter.adult_required') : t('marketing.newsletter.email_invalid'));
    redirect($back);
}
newsletter_subscribe((string) $data['email'], 'footer');
flash('success', t('marketing.newsletter.check_inbox'));
redirect($back);
