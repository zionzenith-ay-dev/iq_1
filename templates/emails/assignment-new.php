<?php
/** IQSkool — email: a teacher set new work for a parent's child (sent when the parent wants assignment emails). Vars: name, child, title, class, due, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", "{$v['child']}'s teacher set new work in {$v['class']}: {$v['title']}." . ($v['due'] !== '' ? " It is due on {$v['due']}." : '')];
    return [
        'subject' => "New work for {$v['child']}: {$v['title']}",
        'text' => implode("\n\n", $lines) . "\n\nSee your child's progress: {$v['url']}\n\nYou can switch these emails off in your notification settings.\n— IQSkool",
        'html' => mail_html_layout('New work from school', $lines, $v['url'], 'See progress', 'You get this because assignment emails are on in your notification settings.'),
    ];
};
