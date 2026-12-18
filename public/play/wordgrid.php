<?php
/**
 * IQSkool — Word Grid (/play/wordgrid?game=…): IQSkool's own word board game. Place words across or down from a rack of
 * seven tiles, crossing words already on the board; every word made is checked on the server against the reviewed word
 * list. Practice games any time; one Weekly Cup board a week (same tiles for the whole age group). Works without
 * JavaScript: the board is a table and a move is a short form (word, row, column, direction).
 * Roles: learner · Step 2.2 · includes/games/wordgrid_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play/wordgrid', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/mg-free-allowance', ['profile' => $profile, 'upgrade' => learner_upgrade_url($user, $profile, 'pro')]);
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $game = isset($_GET['game']) ? wg_game($profile, (string) $_GET['game']) : (wg_active_practice($profile) ?? null);
    $cup = wg_cup_game($profile);
    $flash = $_SESSION['wg_result'] ?? null;
    unset($_SESSION['wg_result']);
    $best = wg_best($profile); ?>
  <section class="panel"><p class="eyebrow"><a href="/play"><?= e(t('play.back_hub')) ?></a></p>
    <h2 class="panel__title"><?= icon('grid') ?> <?= e(t('play.wg_title')) ?></h2>
    <p class="muted"><?= e(t('play.wg_lead', ['bonus' => WG_ALL_TILES_BONUS, 'turns' => WG_TURNS])) ?></p>
    <div class="form-actions">
      <form class="form form--inline" method="post" action="/handlers/wordgrid-play"><?= csrf_field() ?><input type="hidden" name="action" value="new"><input type="hidden" name="mode" value="practice">
        <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('play.wg_new')) ?></button></form>
      <?php if ($cup === null): ?><form class="form form--inline" method="post" action="/handlers/wordgrid-play"><?= csrf_field() ?><input type="hidden" name="action" value="new"><input type="hidden" name="mode" value="cup">
        <button class="btn btn--primary btn--sm" type="submit"><?= e(t('play.wg_cup')) ?></button></form>
      <?php elseif ($game === null || $game['id'] !== $cup['id']): ?><a class="btn btn--primary btn--sm" href="/play/wordgrid?game=<?= e($cup['id']) ?>"><?= e(t('play.wg_cup')) ?></a><?php endif; ?>
    </div>
    <?php if ($best !== null): ?><p class="muted"><small><?= e(t('play.wg_best', ['n' => $best])) ?></small></p><?php endif; ?>
  </section>
  <?php if ($game === null) {
      return;
  }
  $active = $game['status'] === 'active'; ?>
  <section class="panel" aria-labelledby="wg-board">
    <h2 class="panel__title" id="wg-board"><?= e(t('play.wg_board')) ?> <span class="chip"><?= e(t('play.wg_score', ['n' => $game['score']])) ?></span> <span class="chip"><?= e(t('play.wg_turn', ['n' => min(WG_TURNS, (int) $game['turn'] + 1), 'max' => WG_TURNS])) ?></span></h2>
    <?php if ($game['mode'] === 'cup'): ?><p class="alert alert--info"><?= e(t('play.wg_cup_note')) ?></p><?php endif; ?>
    <?php if ($flash !== null): ?><p class="alert alert--<?= $flash['ok'] ? 'success' : 'warning' ?>" role="status"><?= e($flash['ok']
        ? ($flash['words'] === [] ? t('play.wg_swap_ok') : t('play.wg_ok', ['words' => implode(', ', array_map('strtoupper', $flash['words'])), 'n' => $flash['points']]))
        : t('play.wg_reasons.' . $flash['reason'], ['cross' => strtoupper((string) ($flash['cross'] ?? ''))])) ?></p><?php endif; ?>
    <?php if (!$active): ?><p class="alert alert--success" role="status"><?= e(t('play.wg_over', ['n' => $game['score']])) ?></p><?php endif; ?>
    <div class="table-wrap"><table class="wg-grid"><caption class="visually-hidden"><?= e(t('play.wg_caption')) ?></caption>
      <thead><tr><td></td><?php for ($c = 1; $c <= WG_SIZE; $c++): ?><th scope="col"><?= $c ?></th><?php endfor; ?></tr></thead>
      <tbody><?php for ($r = 0; $r < WG_SIZE; $r++): ?><tr><th scope="row"><?= $r + 1 ?></th>
        <?php for ($c = 0; $c < WG_SIZE; $c++): $ch = $game['board'][$r * WG_SIZE + $c]; ?>
          <td class="<?= $ch === '.' ? 'wg-empty' : 'wg-tile' ?><?= $r === intdiv(WG_SIZE, 2) && $c === intdiv(WG_SIZE, 2) ? ' wg-centre' : '' ?>"><?= $ch === '.' ? '<span class="visually-hidden">' . e(t('play.wg_empty')) . '</span>' : e(strtoupper($ch)) ?></td>
        <?php endfor; ?></tr><?php endfor; ?></tbody></table></div>
  </section>
  <?php if ($active): ?>
  <section class="panel" aria-labelledby="wg-move">
    <h2 class="panel__title" id="wg-move"><?= e(t('play.wg_rack')) ?></h2>
    <p class="tiles"><span class="visually-hidden"><?= e(implode(' ', str_split(strtoupper($game['rack'])))) ?></span><?php foreach (str_split($game['rack']) as $ch): ?><span class="tile" aria-hidden="true"><?= e(strtoupper($ch)) ?><sub><?= e((string) WG_VALUES[$ch]) ?></sub></span><?php endforeach; ?></p>
    <p class="muted"><small><?= e(t('play.wg_tiles_left', ['n' => strlen($game['bag'])])) ?></small></p>
    <form class="form" method="post" action="/handlers/wordgrid-play"><?= csrf_field() ?><input type="hidden" name="action" value="play"><input type="hidden" name="game" value="<?= e($game['id']) ?>">
      <div class="grid grid--2">
        <div class="field"><label for="wg-word"><?= e(t('play.wg_word')) ?></label><input id="wg-word" name="word" maxlength="7" autocomplete="off" autocapitalize="none" spellcheck="false" required></div>
        <div class="field"><label for="wg-row"><?= e(t('play.wg_row')) ?></label><input id="wg-row" name="row" type="number" min="1" max="<?= WG_SIZE ?>" required></div>
        <div class="field"><label for="wg-col"><?= e(t('play.wg_col')) ?></label><input id="wg-col" name="col" type="number" min="1" max="<?= WG_SIZE ?>" required></div>
        <fieldset class="role-picker"><legend><?= e(t('play.wg_dir')) ?></legend>
          <label class="role-option"><input type="radio" name="dir" value="a" checked><span><?= e(t('play.wg_across')) ?></span></label>
          <label class="role-option"><input type="radio" name="dir" value="d"><span><?= e(t('play.wg_down')) ?></span></label></fieldset>
      </div>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('play.wg_play')) ?></button></p>
    </form>
    <div class="form-actions">
      <form class="form form--inline" method="post" action="/handlers/wordgrid-play"><?= csrf_field() ?><input type="hidden" name="action" value="swap"><input type="hidden" name="game" value="<?= e($game['id']) ?>">
        <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('play.wg_swap')) ?></button></form>
      <form class="form form--inline" method="post" action="/handlers/wordgrid-play"><?= csrf_field() ?><input type="hidden" name="action" value="finish"><input type="hidden" name="game" value="<?= e($game['id']) ?>">
        <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('play.wg_finish')) ?></button></form>
    </div>
  </section>
  <?php endif; ?>
  <section class="panel" aria-labelledby="wg-moves"><h2 class="panel__title" id="wg-moves"><?= e(t('play.wg_moves')) ?></h2>
    <?php $moves = wg_moves((string) $game['id']); if ($moves === []): ?><p class="muted">—</p><?php endif; ?>
    <ol><?php foreach ($moves as $m): ?><li><?= $m['kind'] === 'swap' ? e(t('play.wg_swapped')) : e(strtoupper((string) $m['word'])) . ' · ' . e(t('play.points', ['n' => $m['points']])) ?></li><?php endforeach; ?></ol>
    <p class="muted"><small><?= e(t('play.wg_values')) ?>: <?php $byVal = []; foreach (WG_VALUES as $l => $v) { $byVal[$v][] = strtoupper($l); } ksort($byVal); echo e(implode(' · ', array_map(fn ($v, $ls) => "$v: " . implode(' ', $ls), array_keys($byVal), $byVal))); ?></small></p>
  </section>
<?php });
