<?php
/** IQSkool — email: a school's invoice for seats, paid by bank transfer. Vars: name, school, number, seats, total, due, po, bank (bank, account_name, account_number), url */
declare(strict_types=1);

return static function (array $v): array {
    $bank = (array) ($v['bank'] ?? []);
    $lines = ["Hello {$v['name']}, here is invoice {$v['number']} for {$v['school']}: {$v['seats']} learner seats for one year, {$v['total']} including VAT."
              . (($v['po'] ?? '') !== '' ? " Purchase order: {$v['po']}." : ''),
              'Please pay by bank transfer by ' . $v['due'] . ' to ' . (($bank['bank'] ?? '') ?: 'the bank shown on the invoice') . ', account name '
              . ($bank['account_name'] ?? 'IQSkool') . (($bank['account_number'] ?? '') !== '' ? ', account number ' . $bank['account_number'] : '') . ", using {$v['number']} as the reference.",
              'When the transfer arrives we open the seats and you can give them to learners on the Seats page.'];
    return [
        'subject' => "Invoice {$v['number']} for {$v['school']}",
        'text' => implode("\n\n", $lines) . "\n\nView or print the invoice: {$v['url']}\n\nQuestions: " . config('app.support_email') . "\n— IQSkool",
        'html' => mail_html_layout("Invoice {$v['number']}", $lines, $v['url'], 'View the invoice', 'Questions? Reply to this email or write to ' . config('app.support_email') . '.'),
    ];
};
