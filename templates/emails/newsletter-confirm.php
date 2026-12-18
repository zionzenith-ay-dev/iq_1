<?php
/** IQSkool — email: confirm a newsletter sign-up (double opt-in). Vars: url (the /newsletter?token= link) */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ['Please confirm that you want IQSkool news: launch dates, new subjects and courses, and tips for parents and educators — about twice a month.',
              'If you didn’t ask for this, ignore this email and you won’t hear from us. The link works for 30 days.'];
    return [
        'subject' => 'Confirm your IQSkool newsletter sign-up',
        'text' => implode("\n\n", $lines) . "\n\nConfirm (or unsubscribe): {$v['url']}\n— IQSkool",
        'html' => mail_html_layout('Confirm your sign-up', $lines, $v['url'], 'Confirm my sign-up', 'You can unsubscribe from the same link at any time.'),
    ];
};
