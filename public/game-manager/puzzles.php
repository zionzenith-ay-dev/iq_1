<?php
/** IQSkool — chess puzzles (/game-manager/puzzles): every puzzle with tries and solves; switch one on or off. Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/game-manager/puzzles', function (array $user): void {
    $rows = [];
    foreach (gmc_puzzles() as $p) {
        $form = '<form class="inline-form" method="post" action="/handlers/game-manager">' . csrf_field() . '<input type="hidden" name="action" value="puzzle_toggle"><input type="hidden" name="code" value="' . e($p['code']) . '">'
            . '<span class="chip' . ($p['active'] ? ' chip--win' : '') . '">' . e(t($p['active'] ? 'console.gm.on' : 'console.gm.off')) . '</span> <button class="btn btn--ghost btn--sm" type="submit">' . e(t($p['active'] ? 'console.gm.toggle_off' : 'console.gm.toggle_on')) . '</button></form>';
        $rows[] = ['title' => $p['title'] . ' · ' . $p['code'], 'theme' => $p['theme'], 'goal' => $p['goal'], 'rating' => $p['rating'], 'tried' => (int) $p['tried'], 'solved' => (int) $p['solved'], 'active' => ['html' => $form]];
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.puzzles_title')) ?></h2><p class="muted"><?= e(t('console.gm.puzzles_lead')) ?></p>
    <?php view('partials/table', ['caption' => t('console.gm.puzzles_title'), 'captionHidden' => true, 'scroll' => true, 'rowHeader' => 'title', 'rows' => $rows,
        'columns' => ['title' => t('console.gm.puzzle_cols.title'), 'theme' => t('console.gm.puzzle_cols.theme'), 'goal' => t('console.gm.puzzle_cols.goal'), 'rating' => [t('console.gm.puzzle_cols.rating'), 'num'],
                      'tried' => [t('console.gm.puzzle_cols.tried'), 'num'], 'solved' => [t('console.gm.puzzle_cols.solved'), 'num'], 'active' => t('console.gm.puzzle_cols.active')]]); ?></section>
<?php });
