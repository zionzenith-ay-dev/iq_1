<?php
/** IQSkool — appraisal framework (/school/appraisal/frameworks): the standards, indicators and rating levels in use. Roles: school or club admin · Step 3.4 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/school/appraisal/frameworks', function (array $user): void {
    $f = appraisal_framework();
    if ($f === null) {
        echo '<section class="panel"><p>' . e(t('appraisal.no_framework')) . '</p></section>';
        return;
    } ?>
  <section class="panel"><p class="eyebrow"><?= e(t('appraisal.framework')) ?></p><h2 class="panel__title"><?= e($f['name']) ?> v<?= e($f['version']) ?></h2>
    <p class="muted"><?= e(t('appraisal.framework_lead')) ?></p>
    <table class="table"><tbody><?php foreach ($f['standards']['levels'] as $l): ?><tr><th><?= e($l['value'] . ' · ' . $l['label']) ?></th><td><?= e($l['descriptor']) ?></td></tr><?php endforeach; ?></tbody></table></section>
  <?php foreach ($f['standards']['domains'] as $d): ?>
    <section class="panel"><h3><span class="chip"><?= e($d['code']) ?></span> <?= e($d['title']) ?></h3>
      <ul class="feature-list"><?php foreach ($d['indicators'] as $i): ?><li class="feature-list__item"><?= icon('check') ?><span><strong><?= e($i['code']) ?></strong> <?= e($i['text']) ?></span></li><?php endforeach; ?></ul></section>
  <?php endforeach; ?>
<?php });
