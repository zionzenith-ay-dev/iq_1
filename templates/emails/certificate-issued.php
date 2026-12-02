<?php
/** IQSkool — email: an educator completed a course and their certificate is ready. Vars: name, course, hours, code, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Well done, {$v['name']} — you completed {$v['course']}" . (($v['hours'] ?? '') !== '' ? " ({$v['hours']} CPD hours)." : '.'),
              "Your certificate is signed by IQSkool. Anyone you share it with can check it with the code {$v['code']}.",
              'It is also listed on your Growth page with your other certificates and CPD hours.'];
    return [
        'subject' => "Your certificate: {$v['course']}",
        'text' => implode("\n\n", $lines) . "\n\nView or print your certificate: {$v['url']}\n— IQSkool",
        'html' => mail_html_layout('Your certificate is ready', $lines, $v['url'], 'View certificate'),
    ];
};
