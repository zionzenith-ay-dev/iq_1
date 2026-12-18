<?php
/** IQSkool — weekly leagues (/game-manager/leagues): each week's leagues by band and tier with members, promotions and relegations. Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/game-manager/leagues', function (array $user): void { ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.leagues_title')) ?></h2><p class="muted"><?= e(t('console.gm.leagues_lead')) ?></p>
    <?php view('partials/table', ['caption' => t('console.gm.leagues_title'), 'captionHidden' => true, 'scroll' => true, 'empty' => t('console.gm.leagues_none'), 'rowHeader' => 'week',
        'columns' => ['week' => t('console.gm.league_cols.week'), 'band' => t('console.gm.league_cols.band'), 'tier' => [t('console.gm.league_cols.tier'), 'num'], 'members' => [t('console.gm.league_cols.members'), 'num'],
                      'promoted' => [t('console.gm.league_cols.promoted'), 'num'], 'relegated' => [t('console.gm.league_cols.relegated'), 'num'], 'status' => t('console.gm.league_cols.status')],
        'rows' => array_map(fn ($l) => ['week' => $l['week'], 'band' => t('bands.names.' . $l['band']), 'tier' => $l['tier'], 'members' => (int) $l['members'], 'promoted' => (int) $l['promoted'], 'relegated' => (int) $l['relegated'],
                                       'status' => t($l['closed_at'] ? 'console.gm.closed' : 'console.gm.open')], gmc_leagues())]); ?></section>
<?php });
