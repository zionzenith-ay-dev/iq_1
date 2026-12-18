<?php
/** IQSkool — email: payment receipt. Vars: name, number, total, lines (list), url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", "Thank you — we received {$v['total']} for invoice {$v['number']}.", 'What you bought: ' . implode('; ', $v['lines']) . '.',
              'Access starts now and ends automatically at the end of the period you chose. Nothing renews without you choosing to pay again.'];
    return ['subject' => "Receipt {$v['number']} — IQSkool", 'text' => implode("\n\n", $lines) . "\n\nView receipt: {$v['url']}\n— IQSkool",
            'html' => mail_html_layout('Payment received', $lines, $v['url'], 'View receipt')];
};
