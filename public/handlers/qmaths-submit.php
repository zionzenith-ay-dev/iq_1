<?php
/** IQSkool — POST /handlers/qmaths-submit: mark a Q-Maths Quest round and record stars. Roles: learner · Step 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
$world = (string) ($_POST['world'] ?? '');
$level = (int) ($_POST['level'] ?? 0);
if ($profile !== null && !mg_free_use($profile, 'ninja', 'qm:' . $world . ':' . $level)) {
    flash('error', mg_free_refusal($profile));
    redirect('/play/qmaths');
}
$r = $profile ? qm_submit($profile, $world, $level, (array) ($_POST['a'] ?? [])) : ['ok' => false, 'error' => t('learner.no_profile')];
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect('/play/qmaths');
}
$_SESSION['qm_result'] = $r + ['code' => qm_level_code($world, $level)];
redirect('/play/qmaths?world=' . rawurlencode($world) . '&level=' . $level . '#qm-round');
