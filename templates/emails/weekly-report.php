<?php
/**
 * IQSkool — email: weekly learning report for a parent or guardian (sent by scripts/weekly-parent-report.php).
 * Vars: name, week, children (list of [name, totals{minutes, active_days, accuracy, mastered}, strengths, focus]), url.
 */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", t('parent.wr_intro')];
    foreach ($v['children'] as $c) {
        $tot = $c['totals'];
        if ((int) $tot['minutes'] === 0) {
            $lines[] = t('parent.wr_quiet', ['name' => $c['name']]);
            continue;
        }
        $lines[] = t('parent.wr_child', ['name' => $c['name'], 'minutes' => $tot['minutes'], 'days' => $tot['active_days'], 'mastered' => $tot['mastered'],
            'accuracy' => $tot['accuracy'] === null ? '' : t('parent.wr_accuracy', ['n' => $tot['accuracy']])]);
        if ($c['strengths'] !== []) {
            $lines[] = t('parent.wr_strengths', ['list' => implode(', ', $c['strengths'])]);
        }
        if ($c['focus'] !== []) {
            $lines[] = t('parent.wr_focus', ['list' => implode(', ', $c['focus'])]);
        }
    }
    return [
        'subject' => t('parent.wr_subject') . ' (' . $v['week'] . ')',
        'text' => implode("\n\n", $lines) . "\n\nFull reports: {$v['url']}\n\nChange which emails you get in your account's notification settings.\n— IQSkool",
        'html' => mail_html_layout(t('parent.wr_subject'), $lines, $v['url'], 'Open the reports', 'You get this because weekly reports are on in your notification settings. You can switch them off at any time.'),
    ];
};
