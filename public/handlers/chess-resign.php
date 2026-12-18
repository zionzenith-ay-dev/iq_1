<?php
/** IQSkool — POST /handlers/chess-resign: resign a game against the computer. Roles: learner · Step 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
$id = (string) ($_POST['id'] ?? '');
if ($profile) {
    mg_chess_resign($profile, $id);
}
redirect('/play/chess/game?id=' . rawurlencode($id) . '#game');
