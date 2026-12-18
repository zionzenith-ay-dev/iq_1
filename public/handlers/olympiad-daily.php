<?php
/** IQSkool — POST /handlers/olympiad-daily: answer today's daily challenge (once). Roles: learner · Step 3.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
if ($profile !== null) {
    $r = ol_daily_submit($profile, (int) ($_POST['choice'] ?? -1));
    if ($r['ok']) {
        $_SESSION['daily_result'] = $r;
    }
}
redirect('/learn/olympiad');
