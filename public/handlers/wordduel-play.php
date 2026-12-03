<?php
/** IQSkool — POST /handlers/wordduel-play: start a Word Duel (action=new with a level), play a word, swap tiles or resign. Roles: learner · Step 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
if ($profile === null || !learner_has_tier((string) $profile['id'], 'pro')) {
    redirect('/play/wordduel');
}
$action = (string) ($_POST['action'] ?? '');
if ($action === 'new') {
    $id = wd_start($profile, (string) ($_POST['level'] ?? 'easy'));
    redirect('/play/wordduel' . ($id ? '?game=' . rawurlencode($id) : ''));
}
$id = (string) ($_POST['game'] ?? '');
if ($action === 'resign') {
    wd_resign($profile, $id);
} else {
    $_SESSION['wd_result'] = wd_play($profile, $id, ['action' => $action === 'swap' ? 'swap' : 'play'] + $_POST);
}
redirect('/play/wordduel?game=' . rawurlencode($id));
