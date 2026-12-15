<?php
/** IQSkool — game manager home (/game-manager): live numbers, contests and fair-play flags to review, shortcuts. Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/game-manager', function (array $user): void {
    $o = gmc_overview();
    $contests = array_slice(gmc_contests(), 0, 6);
    $flags = gmc_flags('open', 5); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.title')) ?></h2><p class="muted"><?= e(t('console.gm.lead')) ?></p>
    <div class="stats stats--small"><?php foreach ($o as $k => $v): ?><div class="stat"><p class="stat__label"><?= e(t('console.gm.stats.' . $k)) ?></p><p class="stat__value"><?= e(number_format($v)) ?></p></div><?php endforeach; ?></div></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.upcoming')) ?></h2>
    <?php view('partials/table', ['caption' => t('console.gm.upcoming'), 'captionHidden' => true, 'scroll' => true, 'rowHeader' => 'name',
        'columns' => ['name' => t('console.gm.contest_cols.name'), 'starts' => t('console.gm.contest_cols.starts'), 'status' => t('console.gm.contest_cols.status'), 'registered' => [t('console.gm.contest_cols.registered'), 'num']],
        'rows' => array_map(fn ($c) => ['name' => $c['name'], 'starts' => format_date((string) $c['starts_at']), 'status' => console_label('console.none', (string) $c['status']), 'registered' => $c['registered']], $contests)]); ?>
    <p><a href="/game-manager/contests"><?= e(t('console.gm.all')) ?></a></p></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.flags_open')) ?></h2>
    <?php view('partials/table', ['caption' => t('console.gm.flags_open'), 'captionHidden' => true, 'scroll' => true, 'empty' => t('console.gm.flags_none'),
        'columns' => ['learner' => t('console.gm.flag_cols.learner'), 'contest' => t('console.gm.flag_cols.contest'), 'signal' => t('console.gm.flag_cols.signal'), 'severity' => [t('console.gm.flag_cols.severity'), 'num']],
        'rows' => array_map(fn ($f) => ['learner' => $f['public_name'], 'contest' => $f['contest'], 'signal' => console_label('console.none', (string) $f['signal']), 'severity' => $f['severity']], $flags)]); ?>
    <p><a href="/game-manager/integrity"><?= e(t('console.gm.all')) ?></a></p></section>
<?php });
