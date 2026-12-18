<?php
/** IQSkool — email: a child's Olympiad result is final (to each linked parent). Vars: name, child, contest, score, rank, participants, award, url */
declare(strict_types=1);

return static function (array $v): array {
    $place = ($v['rank'] ?? null) ? " and placed {$v['rank']} of {$v['participants']}" : '';
    $lines = ["Hello {$v['name']}, the results of {$v['contest']} are final.",
              "{$v['child']} scored {$v['score']}{$place}." . (($v['award'] ?? '') !== '' ? " That earns a {$v['award']} award and a certificate." : ''),
              'If you think something was marked wrongly, you can ask for it to be looked at again from your child’s page within 14 days of the contest ending.'];
    return [
        'subject' => "{$v['child']}’s result in {$v['contest']}",
        'text' => implode("\n\n", $lines) . "\n\nSee the result: {$v['url']}\n— IQSkool",
        'html' => mail_html_layout('Olympiad result', $lines, $v['url'], 'See the result'),
    ];
};
