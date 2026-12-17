<?php
/** IQSkool — POST /handlers/wordgrid-play: start a Word Grid game (action=new, mode practice or cup), play a word, swap tiles or end the game. Roles: learner · Step 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
if ($profile === null) {
    redirect('/play/wordgrid');
}
$action = (string) ($_POST['action'] ?? '');
if ($action === 'new') {
    if (!mg_free_use($profile, 'ninja', 'wordgrid:' . bin2hex(random_bytes(6)))) {
        flash('error', mg_free_refusal($profile));
        redirect('/play/wordgrid');
    }
    $id = wg_start($profile, (string) ($_POST['mode'] ?? 'practice'));
    redirect('/play/wordgrid' . ($id ? '?game=' . rawurlencode($id) : ''));
}
$id = (string) ($_POST['game'] ?? '');
if ($action === 'finish') {
    wg_finish($profile, $id);
} else {
    $_SESSION['wg_result'] = wg_play($profile, $id, ['action' => $action === 'swap' ? 'swap' : 'play'] + $_POST);
}
redirect('/play/wordgrid?game=' . rawurlencode($id));
