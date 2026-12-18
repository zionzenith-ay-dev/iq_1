<?php
/**
 * MindGames leaderboards (/mindgames#leaderboards): tabs for the Weekly Challenge, the Monthly League and the Olympiad,
 * each with its top 10 from mg_public_boards() — first names only, never ages 5–7. The tabs are radio buttons (CSS shows
 * the chosen panel), so they work without JavaScript. Empty boards say so; no sample rows are invented.
 * Vars: $boards (mg_public_boards(), or [] when the database is down)
 */
declare(strict_types=1);
$b = 'marketing.mindgames.boards';
$tabs = t_list("$b.tabs");
$first = array_key_first($tabs);
?>
<section class="section mg-boards" id="leaderboards" aria-labelledby="h-boards"><div class="container">
  <div class="section-head section-head--center">
    <p class="mg-boards__eyebrow"><?= icon('trophy') ?><?= e(t("$b.eyebrow")) ?></p>
    <h2 id="h-boards"><?= e(t("$b.title")) ?></h2>
    <p class="lead"><?= e(t("$b.lead")) ?></p>
  </div>
  <fieldset class="board-tabs">
    <legend class="visually-hidden"><?= e(t("$b.label")) ?></legend>
    <?php foreach ($tabs as $key => $label): ?>
      <input class="board-tabs__input" type="radio" name="mg-board" id="board-<?= e($key) ?>" value="<?= e($key) ?>"<?= $key === $first ? ' checked' : '' ?>>
    <?php endforeach; ?>
    <div class="board-tabs__list">
      <?php foreach ($tabs as $key => $label): ?>
        <label class="board-tabs__tab board-tabs__tab--<?= e($key) ?>" for="board-<?= e($key) ?>"><?= icon($key === 'olympiad' ? 'trophy' : ($key === 'monthly' ? 'calendar' : 'zap')) ?><?= e($label) ?></label>
      <?php endforeach; ?>
    </div>
    <hr class="tabs-rule">
    <?php foreach ($tabs as $key => $label): $board = $boards[$key] ?? ['period' => null, 'rows' => []]; $rows = $board['rows']; ?>
    <div class="board-tabs__panel board-tabs__panel--<?= e($key) ?>">
      <div class="board">
        <div class="board__head">
          <h3 class="board__title"><?= e($label) ?></h3>
          <?php if (!empty($board['period'])): ?><p class="board__period"><?= icon('calendar') ?><?= e($board['period']) ?></p><?php endif; ?>
        </div>
        <?php if ($rows === []): ?>
          <p class="board__empty"><?= icon('info') ?><?= e(t("$b.empty.$key")) ?></p>
        <?php else: ?>
          <ol class="board__rows" aria-label="<?= e(t("$b.caption", ['board' => $label, 'n' => count($rows)])) ?>">
            <?php foreach ($rows as $r): $medal = ['1' => 'gold', '2' => 'silver', '3' => 'bronze'][(string) $r['rank']] ?? null; ?>
            <li class="board__row<?= $medal ? ' board__row--' . $medal : '' ?>">
              <span class="board__rank"><span class="visually-hidden"><?= e(t("$b.rank")) ?> </span><?= e((string) $r['rank']) ?></span>
              <span class="board__avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span>
              <span class="board__name"><?= e($r['name']) ?><small><?= e(t('bands.names.' . $r['band'])) ?></small></span>
              <span class="board__points"><?= e(rtrim(rtrim(number_format((float) $r['points'], 1), '0'), '.')) ?><small><?= e(t($key === 'olympiad' ? "$b.score" : "$b.points")) ?></small></span>
            </li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
        <?php if ($key === 'olympiad'): ?>
        <p class="board__foot">
          <?php if (!empty($board['href'])): ?><a href="<?= e($board['href']) ?>"><?= e(t("$b.contest")) ?></a> · <?php endif; ?>
          <a href="/leaderboard"><?= e(t("$b.full")) ?> <span aria-hidden="true">→</span></a>
        </p>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </fieldset>
</div></section>
