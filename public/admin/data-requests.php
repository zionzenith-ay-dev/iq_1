<?php
/** IQSkool — data requests (/admin/data-requests): deletions waiting with deadlines, erase or cancel; recent exports. Roles: admin · Step L.1 · privacy-engineering.md §3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/data-requests', function (array $user): void {
    $d = admin_data_requests(); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('database') ?> <?= e(t('admin.dr_title')) ?></h2>
    <p class="muted"><?= e(t('admin.dr_lead')) ?></p>
    <p class="field__hint"><?= e(t('admin.dr_job')) ?> · <?= e(t('admin.dr_erased', ['n' => $d['erased_90d']])) ?></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.dr_deletions')) ?></h2>
    <?php if ($d['deletions'] === []): ?><p class="muted"><?= e(t('admin.dr_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($d['deletions'] as $r): $due = (int) $r['days_to_due'] <= 0; $late = (int) $r['days_to_deadline'] < 0; ?>
      <li class="row-card<?= $late ? ' sg-row--urgent' : '' ?>"><span><strong><?= e($r['display_name']) ?></strong> · <?= e((string) $r['email']) ?>
        <br><small class="muted"><?= e(t('admin.dr_requested')) ?> <?= e(format_date((string) $r['deletion_requested_at'])) ?> · <?= e(t('admin.dr_due')) ?> <?= e(format_date($r['deletion_due_at'])) ?>
          · <?= e(t('admin.dr_deadline')) ?>: <?= e($late ? t('admin.dr_overdue') : t('admin.dr_days', ['n' => $r['days_to_deadline']])) ?></small></span>
        <form class="row-card__actions" method="post" action="/handlers/admin-data-request"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($r['id']) ?>">
          <?php if ($due): ?><button class="btn btn--primary btn--sm" type="submit" name="action" value="erase"><?= e(t('admin.dr_erase')) ?><span class="visually-hidden"> — <?= e($r['display_name']) ?></span></button>
          <?php else: ?><span class="chip"><?= e(t('admin.dr_not_due')) ?></span><?php endif; ?>
          <button class="btn btn--secondary btn--sm" type="submit" name="action" value="cancel"><?= e(t('admin.dr_cancel')) ?><span class="visually-hidden"> — <?= e($r['display_name']) ?></span></button></form></li>
    <?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.dr_exports')) ?></h2>
    <?php if ($d['exports'] === []): ?><p class="muted"><?= e(t('admin.dr_no_exports')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($d['exports'] as $x): ?><li class="row-card"><span><?= e((string) ($x['display_name'] ?? '—')) ?> · <?= e((string) $x['email']) ?></span><small class="muted"><?= e(format_date($x['at'], 'j M Y H:i')) ?></small></li><?php endforeach; ?></ul>
  </section>
<?php });
