<?php
/**
 * IQSkool — results (/exam-manager/results?days=&exam=): per exam, sittings, learners, average, readiness spread and
 * predictions; item analysis (attempts and share correct per question, flagging those too hard or too easy) for one
 * exam or all. Roles: exam-manager · Step 2.1 · em_results(), em_item_analysis()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/exam-manager/results', function (array $user): void {
    $days = (int) ($_GET['days'] ?? 90);
    $days = in_array($days, [30, 90, 365], true) ? $days : 90;
    $exam = (string) ($_GET['exam'] ?? '');
    $rows = em_results($days);
    $items = array_slice(em_item_analysis($exam !== '' ? $exam : null), 0, 50); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('examprep.em_results')) ?></h2><p class="muted"><?= e(t('examprep.em_results_lead')) ?></p>
    <nav class="chips" aria-label="<?= e(t('examprep.em_period')) ?>"><?php foreach ([30, 90, 365] as $d): ?><a class="chip<?= $d === $days ? ' chip--active' : '' ?>" href="/exam-manager/results?days=<?= e((string) $d) ?>"<?= $d === $days ? ' aria-current="page"' : '' ?>><?= e(t('examprep.em_days', ['n' => $d])) ?></a><?php endforeach; ?></nav>
    <?php if ($rows === []): ?><p class="muted"><?= e(t('examprep.em_no_results')) ?></p><?php else: ?>
    <div class="table-wrap"><table class="table" data-chart data-chart-col="3" data-chart-max="100"><caption class="visually-hidden"><?= e(t('examprep.em_results')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('examprep.em_exam')) ?></th><th scope="col"><?= e(t('examprep.em_sittings_h')) ?></th><th scope="col"><?= e(t('examprep.em_learners')) ?></th>
        <th scope="col"><?= e(t('examprep.sm_average')) ?></th><th scope="col"><?= e(t('examprep.band_ready')) ?></th><th scope="col"><?= e(t('examprep.band_nearly')) ?></th><th scope="col"><?= e(t('examprep.band_not_yet')) ?></th><th scope="col"><?= e(t('examprep.em_predicted')) ?></th></tr></thead>
      <tbody><?php foreach ($rows as $r): ?><tr><th scope="row"><a href="/exam-manager/results?days=<?= e((string) $days) ?>&amp;exam=<?= e(rawurlencode($r['exam_code'])) ?>#em-items"><?= e($r['name']) ?></a></th>
        <td><?= e((string) $r['sittings']) ?></td><td><?= e((string) $r['learners']) ?></td><td><?= e($r['avg_pct'] . '%') ?></td><td><?= e((string) $r['ready']) ?></td><td><?= e((string) $r['nearly']) ?></td><td><?= e((string) $r['not_yet']) ?></td>
        <td><?= (int) $r['predicted']['n'] > 0 ? e(t('examprep.em_predicted_n', ['n' => $r['predicted']['n'], 'pct' => $r['predicted']['avg']])) : '—' ?></td></tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?></section>
  <section class="panel" id="em-items" aria-labelledby="em-items-h"><h2 class="panel__title" id="em-items-h"><?= e(t('examprep.em_items_h')) ?><?= $exam !== '' ? ' · ' . e($exam) : '' ?></h2>
    <p class="muted"><?= e(t('examprep.em_items_lead')) ?></p>
    <?php if ($items === []): ?><p class="muted"><?= e(t('examprep.em_no_attempts')) ?></p><?php else: ?>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('examprep.em_items_h')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('examprep.em_question')) ?></th><th scope="col"><?= e(t('examprep.em_topic')) ?></th><th scope="col"><?= e(t('examprep.em_attempts')) ?></th><th scope="col"><?= e(t('examprep.em_correct')) ?></th></tr></thead>
      <tbody><?php foreach ($items as $it): ?><tr><td><?= e(mb_strimwidth($it['q'], 0, 120, '…')) ?><?php if ($it['flag']): ?> <span class="chip chip--danger"><?= e(t('examprep.em_flag_' . $it['flag'])) ?></span><?php endif; ?></td>
        <td><?= e($it['subject'] . ' · ' . $it['topic']) ?></td><td><?= e((string) $it['attempts']) ?></td><td><?= $it['facility'] === null ? '—' : e((int) round($it['facility'] * 100) . '%') ?></td></tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?></section>
<?php });
