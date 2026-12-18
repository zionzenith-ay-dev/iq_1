<?php
/**
 * IQSkool — Layout manager (/admin/layout, PL-080): switch the dashboards' collapsible right sidebar on or off per
 * dashboard (learner, parent, teacher, … and the shared account pages). On by default; switched off, that
 * dashboard's pages use the full width. Roles: admin · Step 0.5 · layout_save()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/layout', function (array $user): void {
    $rows = layout_settings(); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('layers') ?> <?= e(t('admin.layout_title')) ?></h2><p class="muted"><?= e(t('admin.layout_lead')) ?></p></section>
  <section class="panel">
    <form class="form" method="post" action="/handlers/admin-layout"><?= csrf_field() ?>
      <fieldset class="layout-grid"><legend><?= e(t('admin.layout_rail')) ?></legend>
        <?php foreach ($rows as $d => $r): ?>
          <label class="layout-toggle"><input type="checkbox" name="rail[]" value="<?= e($d) ?>"<?= $r['on'] ? ' checked' : '' ?>>
            <span><strong><?= e($d === 'account' ? t('admin.layout_account') : dashboard_role_label($d)) ?></strong><small><?= e(t($r['on'] ? 'admin.layout_on' : 'admin.layout_off')) ?></small></span></label>
        <?php endforeach; ?>
      </fieldset>
      <button class="btn btn--primary" type="submit"><?= e(t('admin.save')) ?></button>
    </form>
  </section>
<?php });
