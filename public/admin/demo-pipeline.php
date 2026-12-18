<?php
/** IQSkool — demo pipeline (/admin/demo-pipeline): readiness checks for a demo, then the journey to walk. Roles: admin · Step L.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/demo-pipeline', function (array $user): void {
    $checks = admin_demo_checks();
    $ok = count(array_filter($checks, fn ($c) => $c['ok']));
    $groups = (array) trans_raw('admin.demo_groups'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('activity') ?> <?= e(t('admin.demo_title')) ?></h2>
    <p class="muted"><?= e(t('admin.demo_lead')) ?></p>
    <p><strong><?= e(t('admin.demo_summary', ['ok' => $ok, 'total' => count($checks)])) ?></strong> <a class="btn btn--secondary btn--sm" href="/admin/demo-pipeline"><?= e(t('admin.demo_run')) ?></a></p>
  </section>
  <?php foreach ($groups as $code => $label): ?>
  <section class="panel">
    <h2 class="panel__title"><?= e($label) ?></h2>
    <ul class="list-plain"><?php foreach ($checks as $c): if ($c['group'] !== $code) { continue; } ?>
      <li class="row-card<?= $c['ok'] ? '' : ' sg-row--urgent' ?>"><span><strong><?= e($c['label']) ?></strong><?= $c['detail'] !== '' ? ' <small class="muted">' . e($c['detail']) . '</small>' : '' ?></span>
        <span class="chip"><?= e(t($c['ok'] ? 'admin.demo_ok' : 'admin.demo_fail')) ?></span></li>
    <?php endforeach; ?></ul>
  </section>
  <?php endforeach; ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.demo_journey')) ?></h2>
    <ol><?php foreach ((array) trans_raw('admin.demo_steps') as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ol>
  </section>
<?php });
