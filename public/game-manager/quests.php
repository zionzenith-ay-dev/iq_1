<?php
/** IQSkool — quest levels (/game-manager/quests): Q-Maths worlds, Q-Code levels and Q-Lang decks with players, average stars (the difficulty curve) and completions. Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/game-manager/quests', function (array $user): void {
    $stats = gmc_quest_stats();
    $cols = ['level' => t('console.gm.quest_cols.level'), 'players' => [t('console.gm.quest_cols.players'), 'num'], 'stars' => [t('console.gm.quest_cols.stars'), 'num'], 'done' => [t('console.gm.quest_cols.done'), 'num']];
    $row = fn (string $label, string $code) => ['level' => $label, 'players' => $stats[$code]['players'] ?? 0, 'stars' => $stats[$code]['stars'] ?? '—', 'done' => $stats[$code]['done'] ?? 0]; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.quests_title')) ?></h2><p class="muted"><?= e(t('console.gm.quests_lead')) ?></p></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.qm')) ?></h2><div class="grid grid--2">
    <?php foreach (QM_WORLDS as $w => $name): $rows = []; for ($n = 1; $n <= QM_LEVELS; $n++) { $rows[] = $row(t('console.gm.level_n', ['n' => $n]), qm_level_code($w, $n)); } ?>
      <div><?php view('partials/table', ['caption' => $name, 'columns' => $cols, 'rows' => $rows, 'rowHeader' => 'level']); ?></div>
    <?php endforeach; ?></div></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.qc')) ?></h2>
    <?php $rows = []; foreach (qc_levels() as $w) { foreach ($w['levels'] as $i => $lv) { $rows[] = $row($w['title'] . ' · ' . $lv['title'], 'qcode:' . $w['code'] . ':' . ($i + 1)); } }
    view('partials/table', ['caption' => t('console.gm.qc'), 'captionHidden' => true, 'columns' => $cols, 'rows' => $rows, 'rowHeader' => 'level', 'scroll' => true]); ?></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.ql')) ?></h2>
    <?php view('partials/table', ['caption' => t('console.gm.ql'), 'captionHidden' => true, 'rowHeader' => 'deck', 'scroll' => true,
        'columns' => ['deck' => t('console.gm.deck_cols.deck'), 'band' => t('console.gm.deck_cols.band'), 'cards' => [t('console.gm.deck_cols.cards'), 'num'], 'players' => [t('console.gm.deck_cols.players'), 'num']],
        'rows' => array_map(fn ($d) => ['deck' => $d['title'], 'band' => implode(', ', array_map(fn ($b) => t('bands.names.' . $b), $d['bands'])), 'cards' => count($d['cards']), 'players' => $stats['qlang:' . $d['code']]['players'] ?? 0], ql_decks())]); ?></section>
<?php });
