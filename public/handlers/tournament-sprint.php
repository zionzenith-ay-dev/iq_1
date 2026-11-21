<?php
/** IQSkool — POST /handlers/tournament-sprint: start (action=start) or hand in (action=submit) this week's Q-Maths sprint. Roles: learner · Step 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
if ($profile === null || !learner_has_tier((string) $profile['id'], 'pro')) {
    redirect('/play/tournaments');
}
$t = mg_tournament_current((string) $profile['band']);
if (($_POST['action'] ?? '') === 'start') {
    mg_tournament_start($profile, $t);
} else {
    $r = mg_tournament_submit($profile, $t, (array) ($_POST['a'] ?? []));
    if ($r['ok']) {
        $_SESSION['sprint_result'] = $r;
    }
}
redirect('/play/tournaments');
