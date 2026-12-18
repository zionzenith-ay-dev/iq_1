<?php
/** IQSkool — POST /handlers/game-manager: switch a puzzle on or off, or decide a fair-play flag (clear, warn, disqualify). Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('game-manager');
$action = (string) ($_POST['action'] ?? '');
if ($action === 'puzzle_toggle') {
    $ok = gmc_puzzle_toggle($user, (string) ($_POST['code'] ?? ''));
    flash($ok ? 'success' : 'error', t($ok ? 'console.gm.toggled' : 'console.gm.flag_failed'));
    redirect('/game-manager/puzzles');
}
if ($action === 'flag_review') {
    $ok = ol_flag_review($user, (string) ($_POST['id'] ?? ''), (string) ($_POST['outcome'] ?? ''));
    flash($ok ? 'success' : 'error', t($ok ? 'console.gm.flag_saved' : 'console.gm.flag_failed'));
    redirect('/game-manager/integrity');
}
redirect('/game-manager');
