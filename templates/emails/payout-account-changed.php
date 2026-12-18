<?php
/** IQSkool — email: the bank account for your payouts was added or changed (SQ-P09). Vars: name, bank_name, last4, account_name, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", "The bank account for your IQSkool payouts is now {$v['bank_name']} ending {$v['last4']} ({$v['account_name']}).",
        "If you didn't make this change, change your password and contact support at once."];
    return [
        'subject' => 'Your IQSkool payout bank account was changed',
        'text' => implode("\n\n", $lines) . "\n\nCheck your payout details: {$v['url']}\n— IQSkool",
        'html' => mail_html_layout('Payout bank account changed', $lines, $v['url'], 'Check payout details'),
    ];
};
