<?php
/** IQSkool — POST /handlers/wordduel-play: start a Sqrabble game (action=new with a level and a language pack), play a word, swap tiles or resign. Roles: learner · Step 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
if ($profile === null) {
    redirect('/play/wordduel');
}
$action = (string) ($_POST['action'] ?? '');
if ($action === 'new') {
    if (!mg_free_use($profile, 'iqword', 'iqword:' . bin2hex(random_bytes(6)))) {
        flash('error', mg_free_refusal($profile));
        redirect('/play/wordduel');
    }
    $id = wd_start($profile, (string) ($_POST['level'] ?? 'easy'), (string) ($_POST['lang'] ?? SQ_DEFAULT));
    redirect('/play/wordduel' . ($id ? '?game=' . rawurlencode($id) : ''));
}
$id = (string) ($_POST['game'] ?? '');
if ($action === 'resign') {
    wd_resign($profile, $id);
} else {
    $_SESSION['wd_result'] = wd_play($profile, $id, ['action' => $action === 'swap' ? 'swap' : 'play'] + $_POST);
}
redirect('/play/wordduel?game=' . rawurlencode($id));
