<?php
/**
 * IQSkool — appraisal cycles (/school/appraisal/cycles, ?id= for one cycle): open a cycle for every teacher in the
 * school or club, follow progress, open each review. Roles: school or club admin · Step 3.4
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/school/appraisal/cycles', function (array $user): void {
    [$errors, $old] = form_state('cycle');
    $orgs = appraisal_admin_orgs($user['id']);
    $cycles = appraisal_cycles_for_admin($user['id']);
    $selected = null;
    foreach ($cycles as $c) { if ($c['id'] === ($_GET['id'] ?? '')) { $selected = $c; } }
    if ($selected !== null): ?>
      <section class="panel"><p><a href="/school/appraisal/cycles">← <?= e(t('appraisal.back')) ?></a></p>
        <h2 class="panel__title"><?= e($selected['name']) ?></h2><p class="muted"><?= e($selected['org_name']) ?> · <?= e(format_date($selected['opens_on'])) ?> – <?= e(format_date($selected['closes_on'])) ?></p>
        <table class="table"><thead><tr><th><?= e(t('appraisal.educator')) ?></th><th><?= e(t('appraisal.status')) ?></th><th><?= e(t('appraisal.observations')) ?></th><th></th></tr></thead><tbody>
        <?php foreach (appraisal_list_for_cycle($selected['id']) as $r): $st = $r['manager_signed_at'] && $r['status'] !== 'signed_off' ? 'awaiting_ack' : $r['status']; ?>
          <tr><td><?= e($r['educator_name']) ?></td><td><span class="chip"><?= e(t("appraisal.statuses.$st")) ?></span></td><td><?= e($r['observations']) ?></td>
            <td><a class="btn btn--secondary btn--sm" href="/school/appraisal/review?id=<?= e($r['id']) ?>"><?= e(t('appraisal.review')) ?></a></td></tr>
        <?php endforeach; ?></tbody></table></section>
    <?php return; endif; ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('appraisal.cycles')) ?></h2>
    <p class="muted"><?= e(t('appraisal.cycles_lead')) ?></p>
    <?php if ($cycles === []): ?><p class="muted"><?= e(t('appraisal.no_cycles')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($cycles as $c): ?>
      <li class="row-card"><span><strong><?= e($c['name']) ?></strong><br><small class="muted"><?= e($c['org_name']) ?> · <?= e(t('appraisal.educators', ['n' => $c['total']])) ?> ·
        <?= e(t('appraisal.with_educator')) ?> <?= e((int) $c['with_educator']) ?> · <?= e(t('appraisal.with_appraiser')) ?> <?= e((int) $c['with_appraiser']) ?> ·
        <?= e(t('appraisal.awaiting_ack')) ?> <?= e((int) $c['awaiting_ack']) ?> · <?= e(t('appraisal.signed_off_n')) ?> <?= e((int) $c['signed_off']) ?></small></span>
        <a class="btn btn--secondary btn--sm" href="/school/appraisal/cycles?id=<?= e($c['id']) ?>"><?= e(t('appraisal.open')) ?></a></li>
    <?php endforeach; ?></ul>
  </section>
  <?php if ($orgs !== []): ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('appraisal.new_cycle')) ?></h2>
    <form class="form" method="post" action="/handlers/appraisal-cycle-create"><?= csrf_field() ?>
      <?php view('partials/field', ['name' => 'org_id', 'label' => t('appraisal.organisation'), 'type' => 'select', 'options' => array_column($orgs, 'name', 'id'), 'errors' => $errors, 'old' => $old]); ?>
      <?php view('partials/field', ['name' => 'name', 'label' => t('appraisal.cycle_name'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <div class="field-row">
        <?php view('partials/field', ['name' => 'opens_on', 'label' => t('appraisal.opens_on'), 'type' => 'date', 'errors' => $errors, 'old' => $old + ['opens_on' => gmdate('Y-m-d')], 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'closes_on', 'label' => t('appraisal.closes_on'), 'type' => 'date', 'errors' => $errors, 'old' => $old + ['closes_on' => gmdate('Y-m-d', time() + 90 * 86400)], 'required' => true]); ?>
      </div>
      <button class="btn btn--primary" type="submit"><?= e(t('appraisal.create_cycle')) ?></button></form>
  </section>
  <?php endif; ?>
<?php });
