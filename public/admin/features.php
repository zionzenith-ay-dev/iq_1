<?php
/** IQSkool — feature switches (/admin/features): on for everyone, or early access per organisation. Roles: admin · Step 0.10 · docs/release-management.md §3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/features', function (array $user): void {
    $rows = admin_features(); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('toggle') ?> <?= e(t('admin.features_title')) ?></h2>
    <p class="muted"><?= e(t('admin.features_lead')) ?></p>
    <?php if ($rows === []): ?><p class="muted"><?= e(t('admin.no_features')) ?></p><?php endif; ?>
  </section>
  <?php foreach ($rows as $f): $deps = json_decode((string) $f['depends_on'], true) ?: []; $early = json_decode((string) $f['early_access_org_ids'], true) ?: []; $id = 'ea-' . preg_replace('/[^a-z0-9]/', '-', $f['code']); ?>
  <section class="panel">
    <h3 class="panel__title"><code><?= e($f['code']) ?></code> <span class="chip"><?= e(t($f['enabled'] ? 'admin.on' : 'admin.off')) ?></span></h3>
    <?php if ($f['description'] !== ''): ?><p><?= e($f['description']) ?></p><?php endif; ?>
    <?php if ($deps !== []): ?><p class="muted"><?= e(t('admin.depends')) ?>: <?= e(implode(', ', $deps)) ?></p><?php endif; ?>
    <form class="form" method="post" action="/handlers/admin-feature-toggle"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($f['code']) ?>">
      <label class="check"><input type="checkbox" name="enabled" value="1"<?= $f['enabled'] ? ' checked' : '' ?>> <?= e(t('admin.on_everyone')) ?></label>
      <div class="field"><label for="<?= e($id) ?>"><?= e(t('admin.early_access')) ?></label>
        <textarea id="<?= e($id) ?>" name="early" rows="2" aria-describedby="<?= e($id) ?>-hint"><?= e(implode("\n", $early)) ?></textarea>
        <p class="field__hint" id="<?= e($id) ?>-hint"><?= e(t('admin.early_hint')) ?></p></div>
      <button class="btn btn--primary btn--sm" type="submit"><?= e(t('admin.save')) ?></button>
    </form>
  </section>
  <?php endforeach; ?>
<?php });
