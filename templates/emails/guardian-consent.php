<?php
/** IQSkool — email to a parent or guardian: approve a teenager's account. Vars: child, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["{$v['child']} has asked to join IQSkool, the learning platform for ages 5–18.",
              'Because they are under 18, we need a parent or guardian to approve. You can review what IQSkool does, approve, and manage their account from your own parent dashboard.',
              'The link works for 7 days. If you do not approve, the account stays closed.'];
    return [
        'subject' => "Please approve {$v['child']}'s IQSkool account",
        'text' => implode("\n\n", $lines) . "\n\nReview and approve: {$v['url']}\n\nDon't know this person? Ignore this email.\n— IQSkool",
        'html' => mail_html_layout("Approve {$v['child']}'s account", $lines, $v['url'], 'Review and approve', "Don't know who this is? Ignore this email and nothing happens."),
    ];
};
