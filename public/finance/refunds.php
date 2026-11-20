<?php
/** IQSkool — refunds (/finance/refunds): approve or reject refunds someone else requested; history. Roles: finance, admin · Step 0.10 · docs/billing.md §8 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/finance/refunds', function (array $user): void {
    $waiting = array_merge(billing_refunds(['status' => 'requested']), billing_refunds(['status' => 'approved']));
    $history = array_values(array_filter(billing_refunds([], 100), fn ($r) => in_array($r['status'], ['processed', 'rejected'], true))); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('repeat') ?> <?= e(t('admin.refunds_title')) ?></h2>
    <p class="muted"><?= e(t('admin.refunds_lead')) ?></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.waiting')) ?></h2>
    <?php if ($waiting === []): ?><p class="muted"><?= e(t('admin.no_waiting')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($waiting as $r): $mine = $r['requested_by'] === $user['id']; ?>
      <li class="row-card"><span><strong><?= e(format_money((int) $r['amount_minor'])) ?></strong> · <a href="/finance/orders?invoice=<?= e($r['invoice_id']) ?>"><?= e($r['number']) ?></a> — <?= e($r['reason']) ?>
        <br><small class="muted"><?= e(t('admin.requested_by')) ?> <?= e((string) $r['requested_name']) ?> · <?= e(format_date($r['created_at'])) ?> · <?= e(t('admin.refund_statuses.' . $r['status'])) ?></small></span>
        <?php if ($mine): ?><small class="muted"><?= e(t('admin.refund_two_people')) ?></small><?php else: ?>
        <form class="row-card__actions" method="post" action="/handlers/admin-refund"><?= csrf_field() ?><input type="hidden" name="refund" value="<?= e($r['id']) ?>">
          <button class="btn btn--primary btn--sm" type="submit" name="action" value="approve"><?= e(t($r['status'] === 'approved' ? 'admin.retry' : 'admin.approve')) ?><span class="visually-hidden"> <?= e($r['number']) ?></span></button>
          <?php if ($r['status'] === 'requested'): ?><button class="btn btn--secondary btn--sm" type="submit" name="action" value="reject"><?= e(t('admin.reject')) ?><span class="visually-hidden"> <?= e($r['number']) ?></span></button><?php endif; ?>
        </form><?php endif; ?></li>
    <?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.history')) ?></h2>
    <?php if ($history === []): ?><p class="muted"><?= e(t('admin.no_history')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($history as $r): ?>
      <li class="row-card"><span><strong><?= e(format_money((int) $r['amount_minor'])) ?></strong> · <?= e($r['number']) ?> — <?= e($r['reason']) ?>
        <br><small class="muted"><?= e(t('admin.requested_by')) ?> <?= e((string) $r['requested_name']) ?> · <?= e(t('admin.approved_by')) ?> <?= e((string) $r['approved_name']) ?> · <?= e(format_date($r['updated_at'])) ?></small></span>
        <span class="chip"><?= e(t('admin.refund_statuses.' . $r['status'])) ?></span></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
<?php });
