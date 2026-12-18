<?php
/** Results of a scheduled mock: sittings with first names and scores, average and readiness spread. Vars: $r (ep_scheduled_results), $back. Step 2.1 */
declare(strict_types=1);
$m = $r['mock']; ?>
<section class="panel"><p class="eyebrow no-print"><a href="<?= e($back) ?>"><?= e(t('examprep.em_mocks')) ?></a></p>
  <h2 class="panel__title"><?= e($m['title']) ?> · <?= e($m['exam_name']) ?></h2>
  <p class="muted"><?= e(t('examprep.sm_window', ['from' => format_date($m['opens_at'], 'j M Y, H:i'), 'to' => format_date($m['closes_at'], 'j M Y, H:i')])) ?></p>
  <div class="grid grid--4 stats">
    <div class="stat"><span class="stat__value"><?= e((string) count($r['rows'])) ?></span><span class="stat__label"><?= e(t('examprep.sm_sittings', ['n' => ''])) ?></span></div>
    <div class="stat"><span class="stat__value"><?= $r['avg'] === null ? '—' : e($r['avg'] . '%') ?></span><span class="stat__label"><?= e(t('examprep.sm_average')) ?></span></div>
    <?php foreach ($r['bands'] as $band => $n): ?><div class="stat"><span class="stat__value"><?= e((string) $n) ?></span><span class="stat__label"><?= e(t('examprep.band_' . $band)) ?></span></div><?php endforeach; ?>
  </div>
  <?php if ($r['rows'] === []): ?><p class="muted"><?= e(t('examprep.sm_no_sittings')) ?></p><?php else: ?>
  <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e($m['title']) ?></caption>
    <thead><tr><th scope="col"><?= e(t('teach.gb_learner')) ?></th><th scope="col"><?= e(t('examprep.sm_score')) ?></th><th scope="col"><?= e(t('examprep.sm_state')) ?></th></tr></thead>
    <tbody><?php foreach ($r['rows'] as $row): ?><tr><th scope="row"><?= e(ol_public_name((string) $row['display_name'])) ?></th><td><?= $row['pct'] === null ? '—' : e($row['pct'] . '%') ?></td><td><?= e(t('examprep.sm_state_' . $row['status'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>
