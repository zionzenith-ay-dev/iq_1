<?php
/** IQSkool — POST /handlers/chess-puzzle-try: try a move on a mate-in-one puzzle. Roles: learner · Step 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
$code = (string) ($_POST['code'] ?? '');
if ($profile !== null && !mg_free_use($profile, 'chess', 'puzzle:' . $code)) {
    flash('error', mg_free_refusal($profile));
    redirect('/play/chess/puzzles');
}
$move = trim((string) ($_POST['move'] ?? '')) !== '' ? (string) $_POST['move'] : (string) ($_POST['from'] ?? '') . (string) ($_POST['to'] ?? '');
$r = $profile ? mg_puzzle_try($profile, $code, $move) : ['ok' => false, 'error' => t('learner.no_profile')];
if ($r['ok']) {
    $_SESSION['mg_puzzle'][$code] = $r['solved'];
} else {
    flash('error', $r['error']);
}
redirect('/play/chess/puzzles?code=' . rawurlencode($code) . '#puzzle');
