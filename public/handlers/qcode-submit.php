<?php
/** IQSkool — POST /handlers/qcode-submit: run a Q-Code program for a level on the server and record stars. Roles: learner · Step 3.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
$world = (string) ($_POST['world'] ?? '');
$n = (int) ($_POST['level'] ?? 0);
if ($profile === null) {
    redirect('/play/qcode');
}
if (!mg_free_use($profile, 'ninja', 'qc:' . $world . ':' . $n)) {
    flash('error', mg_free_refusal($profile));
    redirect('/play/qcode');
}
$program = mb_substr((string) ($_POST['program'] ?? ''), 0, QC_MAX_PROGRAM);
$r = qc_submit($profile, $world, $n, $program);
$_SESSION['qc_result'] = ['code' => "qcode:$world:$n", 'program' => $program] + ($r['ok'] ? $r : ['error' => $r['error']]);
redirect('/play/qcode?world=' . rawurlencode($world) . '&level=' . $n);
