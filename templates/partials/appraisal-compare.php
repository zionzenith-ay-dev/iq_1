<?php
/** Self vs appraiser (and observation) averages per domain as a table. Vars: $a */
declare(strict_types=1);
$self = appraisal_domain_averages($a['framework'], $a['ratings']['self'] ?? []);
$mgr = appraisal_domain_averages($a['framework'], $a['ratings']['manager'] ?? []);
$obsScores = [];
foreach (appraisal_observations($a['id']) as $o) { foreach ($o['scores'] as $c => $v) { $obsScores[$c][] = $v; } }
$obs = appraisal_domain_averages($a['framework'], array_map(fn ($v) => round(array_sum($v) / count($v)), $obsScores));
?>
<table class="table">
  <thead><tr><th><?= e(t('appraisal.area')) ?></th><th><?= e(t('appraisal.self')) ?></th><th><?= e(t('appraisal.observed')) ?></th><th><?= e(t('appraisal.appraiser_short')) ?></th></tr></thead>
  <tbody><?php foreach ($a['framework']['standards']['domains'] as $d): ?>
    <tr><td><?= e($d['code'] . ' ' . $d['title']) ?></td><td><?= e($self[$d['code']] ?? '—') ?></td><td><?= e($obs[$d['code']] ?? '—') ?></td><td><?= e($mgr[$d['code']] ?? '—') ?></td></tr>
  <?php endforeach; ?></tbody>
</table>
