<?php
/**
 * IQSkool — Sqrabble (/play/wordduel?game=…): IQSkool's own word board game against the computer (easy, medium or
 * hard). Take turns placing words across or down from a rack of seven tiles, crossing words already on the board; bonus
 * squares double a letter or a word. Every word is checked on the server against the reviewed word list. Works without
 * JavaScript: the board is a table and a move is a short form (word, row, column, direction).
 * PL-085: each duel is in a language pack (English, French, Yorùbá, Hausa, Igbo, Naija Pidgin) with its own tiles and
 * word list; letters with marks have tap-to-add buttons (sqrabble.js; without JavaScript, type or paste them).
 * Roles: learner · Step 2.2 · includes/games/wordduel_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play/wordduel', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/mg-head', ['profile' => $profile, 'active' => 'duel', 'title' => t('play.wd_title'), 'lead' => t('mindgames.wordduel_lead')]);
    view('partials/mg-free-allowance', ['profile' => $profile, 'upgrade' => learner_upgrade_url($user, $profile, 'pro')]);
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $game = isset($_GET['game']) ? wd_game($profile, (string) $_GET['game']) : wd_active($profile);
    $flash = $_SESSION['wd_result'] ?? null;
    unset($_SESSION['wd_result']);
    $rec = wd_record($profile);
    $levels = (array) trans_raw('play.wd_levels'); ?>
  <section class="panel"><p class="eyebrow"><a href="/play"><?= e(t('play.back_hub')) ?></a></p>
    <h2 class="panel__title"><?= icon('grid') ?> <?= e(t('play.wd_title')) ?></h2>
    <p class="muted"><?= e(t('play.wd_lead', ['bonus' => WG_ALL_TILES_BONUS, 'rounds' => WD_ROUNDS])) ?></p>
    <p class="muted"><?= e(t('play.wd_lang_lead')) ?></p>
    <form class="form form--inline" method="post" action="/handlers/wordduel-play"><?= csrf_field() ?><input type="hidden" name="action" value="new">
      <div class="field"><label for="wd-lang"><?= e(t('play.wd_lang')) ?></label>
        <select id="wd-lang" name="lang"><?php foreach (sq_packs() as $code => $pk): ?><option value="<?= e($code) ?>"<?= $code === sq_lang($game['lang'] ?? null) ? ' selected' : '' ?>><?= e($pk['native'] === $pk['name'] ? $pk['name'] : $pk['native'] . ' (' . $pk['name'] . ')') ?><?= $pk['status'] === 'beta' ? ' · ' . e(t('play.wd_beta')) : '' ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="wd-level"><?= e(t('play.wd_level')) ?></label>
        <select id="wd-level" name="level"><?php foreach (WD_LEVELS as $lv): ?><option value="<?= e($lv) ?>"><?= e((string) $levels[$lv]) ?></option><?php endforeach; ?></select></div>
      <button class="btn btn--primary btn--sm" type="submit"><?= e(t('play.wd_new')) ?></button></form>
    <p class="muted"><small><?= e(t('play.wd_record', $rec)) ?> · <?= e(t('play.wd_beta_note')) ?></small></p>
  </section>
  <?php if ($game === null) {
      $recent = wd_recent($profile);
      if ($recent !== []): $res = (array) trans_raw('play.wd_results'); ?>
  <section class="panel" aria-labelledby="wd-history"><h2 class="panel__title" id="wd-history"><?= e(t('play.wd_history')) ?></h2>
    <ul class="list-plain"><?php foreach ($recent as $d): ?><li class="row-card"><span><?= e((string) $res[$d['result']]) ?> · <?= e(t('play.wd_vs', ['me' => $d['score'], 'cpu' => $d['cpu_score'], 'level' => (string) $levels[$d['level']]])) ?> · <?= e((string) sq_packs()[sq_lang($d['lang'] ?? null)]['native']) ?></span>
      <span class="row-card__actions"><a href="/play/wordduel?game=<?= e($d['id']) ?>"><?= e(t('play.wd_moves')) ?><span class="visually-hidden"> — <?= e(format_date((string) $d['finished_at'], 'j M H:i')) ?></span></a></span></li><?php endforeach; ?></ul></section>
      <?php endif;
      return;
  }
  $active = $game['status'] === 'active';
  $lang = sq_lang($game['lang'] ?? null);
  $pack = sq_pack($lang);
  $packInfo = sq_packs()[$lang]; ?>
  <section class="panel" aria-labelledby="wd-board">
    <h2 class="panel__title" id="wd-board"><?= e(t('play.wd_board')) ?> <span class="chip"><?= e(t('play.wd_you', ['n' => $game['score']])) ?></span> <span class="chip"><?= e(t('play.wd_cpu', ['n' => $game['cpu_score']])) ?></span>
      <span class="chip"><?= e(t('play.wd_round', ['n' => min(WD_ROUNDS, (int) $game['round'] + ($active ? 1 : 0)), 'max' => WD_ROUNDS])) ?></span> <span class="chip"><?= e((string) $levels[$game['level']]) ?></span>
      <span class="chip chip--pro"><?= icon('type') ?> <?= e(t('play.wd_language', ['lang' => $packInfo['native']])) ?><?= $packInfo['status'] === 'beta' ? ' · ' . e(t('play.wd_beta')) : '' ?></span></h2>
    <?php if ($flash !== null): ?><p class="alert alert--<?= $flash['ok'] ? 'success' : 'warning' ?>" role="status"><?= e($flash['ok']
        ? ($flash['words'] === [] ? t('play.wd_swap_ok') : t('play.wd_ok', ['words' => implode(', ', array_map(fn ($w) => sq_display($lang, (string) $w), $flash['words'])), 'n' => $flash['points']]))
        : t('play.wg_reasons.' . $flash['reason'], ['cross' => sq_display($lang, (string) ($flash['cross'] ?? ''))])) ?>
      <?php if ($flash['ok'] && ($flash['cpu'] ?? null) !== null): $cpu = $flash['cpu']; ?> <?= e($cpu['kind'] === 'play' ? t('play.wd_cpu_play', ['word' => sq_display($lang, (string) $cpu['word']), 'n' => $cpu['points']]) : t('play.wd_cpu_' . $cpu['kind'])) ?><?php endif; ?></p><?php endif; ?>
    <?php if (!$active): ?><p class="alert alert--<?= $game['result'] === 'won' ? 'success' : 'info' ?>" role="status"><?= e(t('play.wd_over.' . $game['result'], ['me' => $game['score'], 'cpu' => $game['cpu_score']])) ?></p><?php endif; ?>
    <div class="table-wrap"><table class="wg-grid"><caption class="visually-hidden"><?= e(t('play.wd_caption')) ?></caption>
      <thead><tr><td></td><?php for ($c = 1; $c <= WG_SIZE; $c++): ?><th scope="col"><?= $c ?></th><?php endfor; ?></tr></thead>
      <tbody><?php for ($r = 0; $r < WG_SIZE; $r++): ?><tr><th scope="row"><?= $r + 1 ?></th>
        <?php for ($c = 0; $c < WG_SIZE; $c++): $ch = $game['board'][$r * WG_SIZE + $c]; $b = wd_bonus($r, $c); ?>
          <td class="<?= $ch === '.' ? 'wg-empty' : 'wg-tile' ?><?= $b !== '' && $ch === '.' ? ' wd-' . $b : '' ?>"><?php if ($ch !== '.'): ?><?= e(sq_display($lang, $ch)) ?><?php elseif ($b !== ''): ?><abbr title="<?= e(t('play.wd_' . $b . '_long')) ?>"><?= e(t('play.wd_' . $b)) ?></abbr><?php else: ?><span class="visually-hidden"><?= e(t('play.wg_empty')) ?></span><?php endif; ?></td>
        <?php endfor; ?></tr><?php endfor; ?></tbody></table></div>
  </section>
  <?php if ($active): ?>
  <section class="panel" aria-labelledby="wd-move">
    <h2 class="panel__title" id="wd-move"><?= e(t('play.wd_rack')) ?></h2>
    <p class="tiles"><span class="visually-hidden"><?= e(implode(' ', array_map(fn ($c) => sq_display($lang, $c), str_split($game['rack'])))) ?></span><?php foreach (str_split($game['rack']) as $ch): ?><span class="tile" aria-hidden="true"><?= e(sq_display($lang, $ch)) ?><sub><?= e((string) ($pack['values'][$ch] ?? 0)) ?></sub></span><?php endforeach; ?></p>
    <p class="muted"><small><?= e(t('play.wg_tiles_left', ['n' => strlen($game['bag'])])) ?> · <?= e(t('play.wd_cpu_tiles', ['n' => strlen($game['cpu_rack'])])) ?></small></p>
    <form class="form" method="post" action="/handlers/wordduel-play"><?= csrf_field() ?><input type="hidden" name="action" value="play"><input type="hidden" name="game" value="<?= e($game['id']) ?>">
      <div class="grid grid--2">
        <div class="field"><label for="wd-word"><?= e(t('play.wg_word')) ?></label><input id="wd-word" name="word" maxlength="21" autocomplete="off" autocapitalize="none" spellcheck="false" lang="<?= e($lang) ?>" required>
          <?php if (($special = sq_special_letters($lang)) !== []): ?>
          <div class="sq-letters" data-sq-letters="wd-word" role="group" aria-label="<?= e(t('play.wd_special')) ?>"><?php foreach ($special as $letter): ?><button class="sq-letters__btn" type="button" data-sq-letter="<?= e($letter) ?>" aria-label="<?= e(t('play.wd_add_letter', ['letter' => $letter])) ?>"><?= e($letter) ?></button><?php endforeach; ?></div>
          <small class="field__hint"><?= e(t('play.wd_special_hint')) ?></small>
          <?php elseif ($lang === 'fr'): ?><small class="field__hint"><?= e(t('play.wd_accents')) ?></small><?php endif; ?></div>
        <div class="field"><label for="wd-row"><?= e(t('play.wg_row')) ?></label><input id="wd-row" name="row" type="number" min="1" max="<?= WG_SIZE ?>" required></div>
        <div class="field"><label for="wd-col"><?= e(t('play.wg_col')) ?></label><input id="wd-col" name="col" type="number" min="1" max="<?= WG_SIZE ?>" required></div>
        <fieldset class="role-picker"><legend><?= e(t('play.wg_dir')) ?></legend>
          <label class="role-option"><input type="radio" name="dir" value="a" checked><span><?= e(t('play.wg_across')) ?></span></label>
          <label class="role-option"><input type="radio" name="dir" value="d"><span><?= e(t('play.wg_down')) ?></span></label></fieldset>
      </div>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('play.wg_play')) ?></button></p>
    </form>
    <div class="form-actions">
      <form class="form form--inline" method="post" action="/handlers/wordduel-play"><?= csrf_field() ?><input type="hidden" name="action" value="swap"><input type="hidden" name="game" value="<?= e($game['id']) ?>">
        <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('play.wd_swap')) ?></button></form>
      <form class="form form--inline" method="post" action="/handlers/wordduel-play" data-confirm="<?= e(t('play.wd_resign_confirm')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="resign"><input type="hidden" name="game" value="<?= e($game['id']) ?>">
        <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('play.wd_resign')) ?></button></form>
    </div>
  </section>
  <?php endif; ?>
  <section class="panel" aria-labelledby="wd-moves"><h2 class="panel__title" id="wd-moves"><?= e(t('play.wd_moves')) ?></h2>
    <?php $moves = wd_moves((string) $game['id']); $who = (array) trans_raw('play.wd_who'); if ($moves === []): ?><p class="muted"><?= e(t('play.wd_no_moves')) ?></p><?php endif; ?>
    <ol><?php foreach ($moves as $m): ?><li><?= e((string) $who[$m['who']]) ?>: <?= $m['kind'] === 'play' ? e(sq_display($lang, (string) $m['word'])) . ' · ' . e(t('play.points', ['n' => $m['points']])) : e(t($m['kind'] === 'swap' ? 'play.wd_swapped' : 'play.wd_passed')) ?></li><?php endforeach; ?></ol>
    <p class="muted"><small><?= e(t('play.wg_values')) ?>: <?php $byVal = []; foreach ($pack['values'] as $l => $v) { $byVal[$v][] = sq_display($lang, (string) $l); } ksort($byVal); echo e(implode(' · ', array_map(fn ($v, $ls) => "$v: " . implode(' ', $ls), array_keys($byVal), $byVal))); ?></small></p>
  </section>
<?php });
