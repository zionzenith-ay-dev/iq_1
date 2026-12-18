<?php
/** IQSkool — email to the appraiser: an educator submitted their self-review. Vars: name, educator, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", "{$v['educator']} has submitted their self-review. You can now add your ratings, observations and summary, then sign the review."];
    return ['subject' => "Self-review submitted: {$v['educator']}", 'text' => implode("\n\n", $lines) . "\n\nReview: {$v['url']}\n— IQSkool EdNet",
            'html' => mail_html_layout('Self-review ready for you', $lines, $v['url'], 'Open the review')];
};
