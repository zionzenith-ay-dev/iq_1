<?php
/** IQSkool — Olympiad seasons (/game-manager/seasons): each season's dates and its contests in calendar order; special contests listed apart. Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/game-manager/seasons', function (array $user): void {
    $d = gmc_seasons();
    $groups = [];
    foreach ($d['seasons'] as $s) {
        $groups[] = ['title' => $s['name'], 'sub' => t('console.gm.season_dates', ['from' => format_date((string) $s['starts_on']), 'to' => format_date((string) $s['ends_on'])]) . ' · ' . console_label('console.none', (string) $s['status']), 'rows' => $d['contests'][$s['id']] ?? []];
    }
    $known = array_column($d['seasons'], 'id');
    $other = [];
    foreach ($d['contests'] as $sid => $list) {
        if (!in_array($sid, $known, true)) {
            $other = array_merge($other, $list);
        }
    }
    if ($other !== []) {
        $groups[] = ['title' => t('console.gm.no_season'), 'sub' => '', 'rows' => $other];
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.seasons_title')) ?></h2><p class="muted"><?= e(t('console.gm.seasons_lead')) ?></p>
    <?php if ($groups === []): ?><p class="muted"><?= e(t('console.gm.seasons_none')) ?></p><?php endif; ?></section>
  <?php foreach ($groups as $g): usort($g['rows'], fn ($a, $b) => strcmp((string) $a['starts_at'], (string) $b['starts_at'])); ?>
  <section class="panel"><h2 class="panel__title"><?= e($g['title']) ?></h2><?php if ($g['sub']): ?><p class="muted"><?= e($g['sub']) ?></p><?php endif; ?>
    <?php view('partials/table', ['caption' => $g['title'], 'captionHidden' => true, 'scroll' => true, 'rowHeader' => 'name',
        'columns' => ['starts' => t('console.gm.contest_cols.starts'), 'name' => t('console.gm.contest_cols.name'), 'kind' => t('console.gm.contest_cols.kind'), 'status' => t('console.gm.contest_cols.status')],
        'rows' => array_map(fn ($c) => ['starts' => format_date((string) $c['starts_at']), 'name' => $c['name'], 'kind' => console_label('console.none', (string) $c['kind']), 'status' => console_label('console.none', (string) $c['status'])], $g['rows'])]); ?></section>
  <?php endforeach; ?>
<?php });
