<?php
/** IQSkool — POST /handlers/ai-helper: ask the study helper about a topic (12+ with a guardian's OK). Roles: learner · Step 2.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
$subject = (string) ($_POST['subject'] ?? '');
$topic = (string) ($_POST['topic'] ?? '');
$back = '/learn/studymate/helper?' . http_build_query(['subject' => $subject, 'topic' => $topic]);
if ($profile === null || !learner_has_tier((string) $profile['id'], 'pro') || !rate_limit('ai:' . $profile['id'], 60, 3600)) {
    redirect($back);
}
$conv = ai_conversation($profile, sm_level_for_band((string) $profile['band']), $subject, $topic);
if ($conv !== null) {
    $r = ai_ask($profile, $conv, (string) ($_POST['text'] ?? ''));
    if (!$r['ok'] && $r['error'] === 'empty') {
        flash('error', t('ai.empty'));
    }
}
redirect($back);
