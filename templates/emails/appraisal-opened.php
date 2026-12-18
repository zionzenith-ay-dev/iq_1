<?php
/** IQSkool — email: an appraisal cycle opened for an educator. Vars: name, cycle, closes, url */
declare(strict_types=1);

return static function (array $v): array {
    $lines = ["Hi {$v['name']},", "Your school has opened the appraisal cycle “{$v['cycle']}”. Start your self-review when you are ready: rate yourself against each standard, add evidence and set development goals.", "The cycle closes on {$v['closes']}."];
    return ['subject' => "Appraisal open: {$v['cycle']}", 'text' => implode("\n\n", $lines) . "\n\nOpen your appraisal: {$v['url']}\n— IQSkool EdNet",
            'html' => mail_html_layout('Your appraisal is open', $lines, $v['url'], 'Start my self-review')];
};
