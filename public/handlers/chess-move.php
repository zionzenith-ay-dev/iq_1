<?php
/** IQSkool — POST /handlers/chess-move: play a move (board click or typed), then the computer replies. Roles: learner · Step 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
$id = (string) ($_POST['id'] ?? '');
$move = trim((string) ($_POST['move'] ?? '')) !== '' ? (string) $_POST['move'] : (string) ($_POST['from'] ?? '') . (string) ($_POST['to'] ?? '');
$r = $profile ? mg_chess_move($profile, $id, $move) : ['ok' => false, 'error' => t('learner.no_profile')];
if (!$r['ok']) {
    flash('error', $r['error']);
}
redirect('/play/chess/game?id=' . rawurlencode($id) . '#game');
