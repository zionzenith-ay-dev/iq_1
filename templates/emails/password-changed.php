<?php
/** IQSkool — email: your password was changed. Vars: name, reset_url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", 'Your IQSkool password was just changed.', "If this wasn't you, reset your password now and contact support."];
    return [
        'subject' => 'Your IQSkool password was changed',
        'text' => implode("\n\n", $lines) . "\n\nReset password: {$v['reset_url']}\n— IQSkool",
        'html' => mail_html_layout('Password changed', $lines, $v['reset_url'], 'This wasn’t me'),
    ];
};
