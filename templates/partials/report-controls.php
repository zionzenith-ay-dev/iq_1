<?php
/** Report picker (GET form, works without JavaScript). Vars: $action, $type, $days, $children (list|null), $child (id|null) */
declare(strict_types=1);
?>
<form class="report-controls" method="get" action="<?= e($action) ?>">
  <?php if (!empty($children)): ?>
    <div class="field"><label for="r-child"><?= e(t('report.child')) ?></label>
      <select id="r-child" name="child"><?php foreach ($children as $c): ?><option value="<?= e($c['id']) ?>"<?= $c['id'] === $child ? ' selected' : '' ?>><?= e($c['display_name']) ?></option><?php endforeach; ?></select></div>
  <?php endif; ?>
  <div class="field"><label for="r-type"><?= e(t('report.type')) ?></label>
    <select id="r-type" name="type"><?php foreach (REPORT_TYPES as $tp): ?><option value="<?= e($tp) ?>"<?= $tp === $type ? ' selected' : '' ?>><?= e(t("report.types.$tp")) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="r-days"><?= e(t('report.period')) ?></label>
    <select id="r-days" name="days"><?php foreach (REPORT_PERIODS as $p): ?><option value="<?= e($p) ?>"<?= $p === $days ? ' selected' : '' ?>><?= e(t("report.periods.$p")) ?></option><?php endforeach; ?></select></div>
  <button class="btn btn--primary" type="submit"><?= e(t('report.view')) ?></button>
</form>
