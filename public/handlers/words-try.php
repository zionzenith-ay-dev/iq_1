<?php
/** IQSkool — POST /handlers/words-try: try a word on today's word-tile board. Roles: learner · Step 3.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
if ($profile === null || !learner_has_tier((string) $profile['id'], 'pro') || !rate_limit('words:' . $profile['id'], 120, 3600)) {
    redirect('/play/words');
}
$word = strtolower(trim((string) ($_POST['word'] ?? '')));
$_SESSION['wt_result'] = wt_try($profile, gmdate('Y-m-d'), $word) + ['word' => $word];
redirect('/play/words');
