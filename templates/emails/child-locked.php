<?php
/** IQSkool — email to guardians: a child's PIN/picture login was locked after too many tries. Vars: name, child, minutes, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", "{$v['child']}'s sign-in was paused for {$v['minutes']} minutes after too many wrong tries.",
              'If they have forgotten their PIN or pictures, you can set new ones from your parent dashboard. If you did not expect this, check who is using your family devices.'];
    return [
        'subject' => "{$v['child']}'s IQSkool sign-in was paused",
        'text' => implode("\n\n", $lines) . "\n\nManage children: {$v['url']}\n— IQSkool",
        'html' => mail_html_layout('Sign-in paused', $lines, $v['url'], 'Manage children'),
    ];
};
