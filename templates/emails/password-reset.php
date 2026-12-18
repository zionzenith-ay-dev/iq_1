<?php
/** IQSkool — email: password reset link. Vars: name, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", 'Someone (hopefully you) asked to reset your IQSkool password. The link works for 30 minutes and only once.'];
    return [
        'subject' => 'Reset your IQSkool password',
        'text' => implode("\n\n", $lines) . "\n\nChoose a new password: {$v['url']}\n\nIf you didn't ask for this, ignore this email — your password stays the same.\n— IQSkool",
        'html' => mail_html_layout('Reset your password', $lines, $v['url'], 'Choose a new password', "Didn't ask for this? Ignore this email — your password stays the same."),
    ];
};
