<?php
/** IQSkool — POST /handlers/chess-new: start a chess game against the computer. Roles: learner · Step 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
$id = $profile ? mg_chess_new($profile, (int) ($_POST['level'] ?? 1), (string) ($_POST['color'] ?? 'w')) : null;
if ($id === null) {
    flash('error', t('learner.no_consent'));
    redirect('/play/chess');
}
redirect('/play/chess/game?id=' . rawurlencode($id) . '#game');
