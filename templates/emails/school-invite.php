<?php
/** IQSkool — email: a school or club invites a member of staff. Vars: school, inviter, role, url, days */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["{$v['inviter']} has invited you to join {$v['school']} on IQSkool as {$v['role']}.",
              "Sign in (or create your account) with this email address, then accept the invitation on your dashboard. It stays open for {$v['days']} days."];
    return [
        'subject' => "You’re invited to {$v['school']} on IQSkool",
        'text' => implode("\n\n", $lines) . "\n\nOpen IQSkool: {$v['url']}\n\nIf you weren't expecting this, ignore this email.\n— IQSkool",
        'html' => mail_html_layout('You’re invited', $lines, $v['url'], 'Open IQSkool', 'If you weren’t expecting this, you can ignore this email.'),
    ];
};
