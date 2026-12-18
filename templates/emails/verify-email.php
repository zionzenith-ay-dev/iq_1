<?php
/** IQSkool — email: confirm your email address. Vars: name, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", 'Please confirm your email address to finish setting up your IQSkool account. The link works for 24 hours.'];
    return [
        'subject' => 'Confirm your email for IQSkool',
        'text' => implode("\n\n", $lines) . "\n\nConfirm: {$v['url']}\n\nIf you didn't create an account, ignore this email.\n— IQSkool",
        'html' => mail_html_layout('Confirm your email', $lines, $v['url'], 'Confirm my email', "If you didn't create an IQSkool account, ignore this email."),
    ];
};
