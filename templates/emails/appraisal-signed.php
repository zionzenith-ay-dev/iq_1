<?php
/** IQSkool — email to the educator: the appraiser signed the review. Vars: name, appraiser, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", "{$v['appraiser']} has completed and signed your appraisal review. Please read it, add your comments and acknowledge it to finish the cycle."];
    return ['subject' => 'Your appraisal review is ready', 'text' => implode("\n\n", $lines) . "\n\nRead it: {$v['url']}\n— IQSkool EdNet",
            'html' => mail_html_layout('Your review is ready', $lines, $v['url'], 'Read and acknowledge')];
};
