<?php
/** IQSkool — email: a payment did not go through. Vars: name, number, total, url. Step 0.9 · docs/billing.md */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", "Your payment of {$v['total']} for invoice {$v['number']} didn’t go through, so you have not been charged.",
              'Nothing has changed on your account. If you still want it, you can try again from your Billing page with a card, bank transfer or USSD.',
              'If money left your account, it is usually reversed by your bank within a few days. Reply to this email if it is not.'];
    return ['subject' => "Payment not completed ({$v['number']}) — IQSkool", 'text' => implode("\n\n", $lines) . "\n\nBilling: {$v['url']}\n— IQSkool",
            'html' => mail_html_layout('Payment not completed', $lines, $v['url'], 'Go to billing')];
};
