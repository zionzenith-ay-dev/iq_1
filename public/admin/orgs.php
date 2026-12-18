<?php
/** IQSkool — organisations (/admin/orgs): find schools, clubs and tutor organisations and verify them. Roles: admin · Step 0.10 · ADR-005 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/orgs', function (array $user): void {
    $filters = ['q' => (string) ($_GET['q'] ?? ''), 'type' => (string) ($_GET['type'] ?? ''), 'unverified' => !empty($_GET['unverified'])];
    $rows = org_list($filters);
    $types = (array) trans_raw('admin.types'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('building') ?> <?= e(t('admin.orgs_title')) ?></h2>
    <p class="muted"><?= e(t('admin.orgs_lead')) ?></p>
    <form class="inline-form" method="get" action="/admin/orgs">
      <?php view('partials/field', ['name' => 'q', 'label' => t('admin.search_orgs'), 'errors' => [], 'old' => $filters]); ?>
      <?php view('partials/field', ['name' => 'type', 'label' => t('admin.type'), 'type' => 'select', 'errors' => [], 'old' => $filters, 'options' => ['' => t('admin.any')] + $types]); ?>
      <label class="check"><input type="checkbox" name="unverified" value="1"<?= $filters['unverified'] ? ' checked' : '' ?>> <?= e(t('admin.unverified_only')) ?></label>
      <button class="btn btn--secondary" type="submit"><?= e(t('admin.filter')) ?></button>
    </form>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('admin.no_orgs')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($rows as $o): $verifiable = $o['type'] !== 'household'; ?>
      <li class="row-card"><span><strong><?= e($o['name']) ?></strong><br><small class="muted"><?= e($types[$o['type']] ?? $o['type']) ?> · <?= e(t('admin.members')) ?>: <?= e($o['members']) ?>
        <?php if ($verifiable): ?> · <?= e($o['verified_at'] ? t('admin.verified') . ' ' . format_date($o['verified_at']) : t('admin.not_verified')) ?><?php endif; ?></small></span>
        <?php if ($verifiable): ?><form method="post" action="/handlers/admin-org-verify"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($o['id']) ?>">
          <button class="btn btn--<?= $o['verified_at'] ? 'secondary' : 'primary' ?> btn--sm" type="submit" name="verified" value="<?= $o['verified_at'] ? '0' : '1' ?>"><?= e(t($o['verified_at'] ? 'admin.unverify' : 'admin.verify')) ?><span class="visually-hidden"> <?= e($o['name']) ?></span></button></form><?php endif; ?>
      </li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
<?php });
