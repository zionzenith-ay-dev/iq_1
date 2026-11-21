<?php
/** IQSkool — POST /handlers/qlang-submit: check a Q-Lang round (rebuilt from its seed on the server). Roles: learner · Step 3.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
$deck = (string) ($_POST['deck'] ?? '');
if ($profile === null || !learner_has_tier((string) $profile['id'], 'pro')) {
    redirect('/play/qlang');
}
$r = ql_submit($profile, $deck, (int) ($_POST['seed'] ?? 0), (array) ($_POST['a'] ?? []));
if ($r['ok']) {
    $_SESSION['ql_result'] = $r + ['deck' => $deck];
}
redirect('/play/qlang?deck=' . rawurlencode($deck));
