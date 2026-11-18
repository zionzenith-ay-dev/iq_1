<?php
/** IQSkool — email: someone tried to register with an address that already has an account. Vars: name, login_url, reset_url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ['Someone tried to create a new IQSkool account with this email address, but you already have one.',
              'If it was you, just sign in. Forgotten your password? You can reset it.'];
    return [
        'subject' => 'You already have an IQSkool account',
        'text' => implode("\n\n", $lines) . "\n\nSign in: {$v['login_url']}\nReset password: {$v['reset_url']}\n— IQSkool",
        'html' => mail_html_layout('You already have an account', $lines, $v['login_url'], 'Sign in', "Not you? Nothing has changed on your account; you can ignore this email."),
    ];
};
