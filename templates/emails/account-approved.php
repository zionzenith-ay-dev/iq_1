<?php
/** IQSkool — email to a teenager: your parent approved your account. Vars: name, login_url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Good news, {$v['name']}!", 'Your parent or guardian has approved your IQSkool account. You can sign in and start learning now.'];
    return [
        'subject' => 'Your IQSkool account is ready',
        'text' => implode("\n\n", $lines) . "\n\nSign in: {$v['login_url']}\n— IQSkool",
        'html' => mail_html_layout('Your account is ready', $lines, $v['login_url'], 'Sign in'),
    ];
};
