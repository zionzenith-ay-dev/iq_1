<?php
/** IQSkool — tournaments (/game-manager/tournaments): weekly Q-Maths sprints and other tournaments with entries, finishers and the best score. Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/game-manager/tournaments', function (array $user): void { ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.tournaments_title')) ?></h2><p class="muted"><?= e(t('console.gm.tournaments_lead')) ?></p>
    <?php view('partials/table', ['caption' => t('console.gm.tournaments_title'), 'captionHidden' => true, 'scroll' => true, 'empty' => t('console.gm.tournaments_none'), 'rowHeader' => 'title',
        'columns' => ['title' => t('console.gm.tournament_cols.title'), 'band' => t('console.gm.tournament_cols.band'), 'dates' => t('console.gm.tournament_cols.dates'), 'entries' => [t('console.gm.tournament_cols.entries'), 'num'],
                      'finished' => [t('console.gm.tournament_cols.finished'), 'num'], 'best' => [t('console.gm.tournament_cols.best'), 'num']],
        'rows' => array_map(fn ($x) => ['title' => $x['title'], 'band' => t('bands.names.' . $x['band']), 'dates' => t('console.gm.season_dates', ['from' => format_date((string) $x['starts_at']), 'to' => format_date((string) $x['ends_at'])]),
                                       'entries' => (int) $x['entries'], 'finished' => (int) $x['finished'], 'best' => $x['best']], gmc_tournaments())]); ?></section>
<?php });
