<?php
/**
 * IQSkool — Chess game against the computer (/play/chess/game?id=&from=): the board from the learner's side, legal moves
 * only (checked on the server), the move list and resign. Roles: learner · Step 2.2 · Spec: includes/games/chess_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/play/chess/game', function (array $user): void {
    $profile = current_learner_profile();
    $g = $profile ? mg_chess_game($profile, (string) ($_GET['id'] ?? '')) : null;
    if ($g === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('mindgames.not_found')) . '</p><a class="btn btn--secondary" href="/play/chess">' . e(t('mindgames.chess')) . '</a></section>';
        return;
    }
    $s = $g['state'];
    $over = $g['finished_at'] !== null;
    $from = preg_match('/^[a-h][1-8]$/', (string) ($_GET['from'] ?? '')) ? (string) $_GET['from'] : '';
    $msg = $over ? match (true) { $g['result'] === 'won' => 'won_msg', $g['result'] === 'lost' => 'lost_msg', $g['result'] === 'resigned' => 'resigned_msg', default => 'draw_msg' } : null;
    $pairs = array_chunk($g['move_list'], 2); ?>
  <section class="panel" id="game"><p class="eyebrow"><a href="/play/chess"><?= e(t('mindgames.chess')) ?></a> · <?= e(t('mindgames.vs_level', ['level' => CHESS_LEVELS[(int) $g['ai_level']]['name']])) ?></p>
    <h2 class="panel__title"><?= e($over ? t('mindgames.game_over') : t('mindgames.your_move')) ?></h2>
    <?php if ($msg): ?><p class="alert alert--<?= $g['result'] === 'won' ? 'success' : 'warning' ?>" role="status"><?= e(t('mindgames.' . $msg)) ?></p>
    <?php elseif ($g['last_move'] && count($g['move_list']) % 2 === ($g['learner_color'] === 'w' ? 0 : 1)): ?><p role="status"><?= e(t('mindgames.computer_moved', ['move' => substr($g['last_move'], 0, 2) . '–' . substr($g['last_move'], 2)])) ?><?= chess_in_check($s, $s['turn']) ? ' ' . e(t('mindgames.check')) : '' ?></p><?php endif; ?>
    <div class="grid grid--2">
      <div><?php view('partials/chess-board', ['state' => $s, 'color' => $g['learner_color'], 'select' => '/play/chess/game?id=' . $g['id'] . '&from=', 'from' => $from,
          'action' => '/handlers/chess-move', 'hidden' => ['id' => $g['id']], 'active' => !$over && $s['turn'] === $g['learner_color'], 'last' => $g['last_move']]); ?></div>
      <div><h3><?= e(t('mindgames.moves')) ?></h3>
        <ol class="chess-moves"><?php foreach ($pairs as $p): ?><li><?= e(implode('   ', array_map(fn ($m) => substr($m, 0, 2) . '–' . substr($m, 2), $p))) ?></li><?php endforeach; ?></ol>
        <?php if (!$over): ?><form method="post" action="/handlers/chess-resign"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($g['id']) ?>">
          <button class="btn btn--ghost btn--sm" type="submit" data-confirm="<?= e(t('mindgames.resign_confirm')) ?>"><?= e(t('mindgames.resign')) ?></button></form>
        <?php else: ?><a class="btn btn--primary" href="/play/chess"><?= e(t('mindgames.new_game')) ?></a><?php endif; ?></div>
    </div></section>
<?php });
