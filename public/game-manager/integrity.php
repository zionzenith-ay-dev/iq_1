<?php
/** IQSkool — fair play (/game-manager/integrity): contest integrity flags to review (clear, warn or disqualify) and past decisions. Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/game-manager/integrity', function (array $user): void {
    $view = ($_GET['view'] ?? '') === 'decided' ? 'decided' : 'open';
    $c = gmc_flag_counts();
    $rows = [];
    foreach (gmc_flags($view) as $f) {
        if ($view === 'open') {
            $act = '<form class="inline-form" method="post" action="/handlers/game-manager">' . csrf_field() . '<input type="hidden" name="action" value="flag_review"><input type="hidden" name="id" value="' . e($f['id']) . '">';
            foreach (t_list('console.gm.outcomes') as $k => $label) {
                $act .= '<button class="btn btn--' . ($k === 'disqualified' ? 'secondary' : 'ghost') . ' btn--sm" type="submit" name="outcome" value="' . e($k) . '">' . e($label) . '</button> ';
            }
            $act .= '</form>';
        } else {
            $act = e(t('console.gm.decided_as.' . $f['outcome']));
        }
        $rows[] = ['learner' => $f['public_name'], 'contest' => $f['contest'], 'signal' => console_label('console.none', (string) $f['signal']), 'severity' => $f['severity'], 'raised' => format_date((string) $f['created_at']), 'decision' => ['html' => $act]];
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.integrity_title')) ?></h2><p class="muted"><?= e(t('console.gm.integrity_lead')) ?></p>
    <p><?= e(t('console.gm.flag_counts', ['open' => (int) ($c['open'] ?? 0), 'cleared' => (int) ($c['cleared'] ?? 0), 'warning' => (int) ($c['warning'] ?? 0), 'disqualified' => (int) ($c['disqualified'] ?? 0)])) ?></p>
    <nav class="diary__stages" aria-label="<?= e(t('console.gm.integrity_title')) ?>"><?php foreach (t_list('console.gm.integrity_tabs') as $k => $label): ?><a class="chip<?= $k === $view ? ' chip--pro' : '' ?>" href="/game-manager/integrity?view=<?= e($k) ?>"<?= $k === $view ? ' aria-current="page"' : '' ?>><?= e($label) ?></a> <?php endforeach; ?></nav>
    <?php view('partials/table', ['caption' => t('console.gm.integrity_tabs.' . $view), 'captionHidden' => true, 'scroll' => true, 'empty' => t('console.gm.flags_none'), 'rowHeader' => 'learner', 'rows' => $rows,
        'columns' => ['learner' => t('console.gm.flag_cols.learner'), 'contest' => t('console.gm.flag_cols.contest'), 'signal' => t('console.gm.flag_cols.signal'), 'severity' => [t('console.gm.flag_cols.severity'), 'num'],
                      'raised' => t('console.gm.flag_cols.raised'), 'decision' => t('console.gm.flag_cols.decision')]]); ?></section>
<?php });
