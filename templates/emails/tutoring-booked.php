<?php
/** IQSkool — email to a tutor: a parent booked live tutoring. Vars: name, learner, exam, months, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", "A parent has booked {$v['months']} months of {$v['exam']} tutoring with you for {$v['learner']}. Payment is confirmed.",
              'Please agree your first session time through IQSkool within 48 hours. Keep all contact on the platform.'];
    return ['subject' => "New tutoring booking: {$v['exam']}", 'text' => implode("\n\n", $lines) . "\n\nYour learners: {$v['url']}\n— IQSkool",
            'html' => mail_html_layout('New tutoring booking', $lines, $v['url'], 'See your learners')];
};
