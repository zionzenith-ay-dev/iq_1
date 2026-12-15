<?php
/** IQSkool — ratings (/game-manager/ratings): each game pool's players, average and peak rating, and its top ten by public name. Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/game-manager/ratings', function (array $user): void {
    $pools = gmc_ratings(); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.ratings_title')) ?></h2><p class="muted"><?= e(t('console.gm.ratings_lead')) ?></p>
    <?php if ($pools === []): ?><p class="muted"><?= e(t('console.gm.ratings_none')) ?></p><?php endif; ?></section>
  <div class="grid grid--2"><?php foreach ($pools as $pool => $p): ?>
    <section class="panel"><h2 class="panel__title"><?= e(console_label('console.gm.pools', (string) $pool)) ?></h2>
      <p class="muted"><?= e(t('console.gm.pool_line', ['players' => (int) $p['players'], 'avg' => (int) round((float) $p['avg_rating']), 'peak' => (int) round((float) $p['peak']), 'games' => (int) $p['games']])) ?></p>
      <?php view('partials/table', ['caption' => console_label('console.gm.pools', (string) $pool), 'captionHidden' => true, 'rowHeader' => 'name',
          'columns' => ['rank' => [t('console.gm.rating_cols.rank'), 'num'], 'name' => t('console.gm.rating_cols.name'), 'rating' => [t('console.gm.rating_cols.rating'), 'num'], 'games' => [t('console.gm.rating_cols.games'), 'num']],
          'rows' => array_map(fn ($r, $i) => ['rank' => $i + 1] + $r, $p['top'], array_keys($p['top']))]); ?></section>
  <?php endforeach; ?></div>
<?php });
