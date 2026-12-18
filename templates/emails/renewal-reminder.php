<?php
/** IQSkool — email: a prepaid plan ends soon. Vars: name, days, date, items (list), url. Step 0.9 · docs/billing.md */
declare(strict_types=1);

return static function (array $v): array {
    $when = $v['days'] === 1 ? 'tomorrow' : "in {$v['days']} days";
    $lines = ["Hi {$v['name']},", "These plans end {$when}, on {$v['date']}: " . implode('; ', $v['items']) . '.',
              'Nothing renews automatically. To keep full access, extend for 3, 6 or 12 months from your Billing page — the new period starts when the current one ends.',
              'If you don’t extend, access moves to the Free plan and all progress is kept. You can switch these reminders off on the Billing page.'];
    return ['subject' => "Your IQSkool plan ends {$when}", 'text' => implode("\n\n", $lines) . "\n\nBilling: {$v['url']}\n— IQSkool",
            'html' => mail_html_layout('Your plan ends soon', $lines, $v['url'], 'Extend now')];
};
