<?php
/** IQSkool — impact report (/sponsor/impact): learners reached, lessons, mastery and Olympiad entries in funded schools — totals only, small counts hidden; CSV download. Roles: sponsor · Step 3.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/sponsor/impact', function (array $user): void {
    $sp = sponsor_for_user($user);
    if ($sp === null) {
        view('partials/empty-state', ['text' => t('console.sponsor.none')]);
        return;
    }
    $im = sponsor_impact($sp['id']);
    $names = array_column(sponsor_seats($sp['id']), 'org_name', 'org_id'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.sponsor.impact_title')) ?></h2><p class="muted"><?= e(t('console.sponsor.impact_lead')) ?></p>
    <div class="stats stats--small"><?php foreach (t_list('console.sponsor.impact') as $k => $label): ?><div class="stat"><p class="stat__label"><?= e($label) ?></p><p class="stat__value"><?= e(sponsor_count($im[$k])) ?></p></div><?php endforeach; ?></div>
    <?php view('partials/table', ['caption' => t('console.sponsor.impact_title'), 'captionHidden' => true, 'scroll' => true, 'rowHeader' => 'org',
        'columns' => ['org' => t('console.sponsor.impact_cols.org'), 'learners' => [t('console.sponsor.impact_cols.learners'), 'num'], 'lessons' => [t('console.sponsor.impact_cols.lessons'), 'num'],
                      'mastered' => [t('console.sponsor.impact_cols.mastered'), 'num'], 'entries' => [t('console.sponsor.impact_cols.entries'), 'num']],
        'rows' => array_map(fn ($oid, $r) => ['org' => $names[$oid] ?? '', 'learners' => sponsor_count($r['learners']), 'lessons' => sponsor_count($r['lessons']), 'mastered' => sponsor_count($r['mastered']), 'entries' => sponsor_count($r['entries'])],
                            array_keys($im['by_org']), $im['by_org'])]); ?>
    <p><a class="btn btn--secondary" href="/handlers/sponsor-impact"><?= icon('file') ?> <?= e(t('console.sponsor.download')) ?></a></p></section>
<?php });
