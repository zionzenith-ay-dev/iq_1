<?php
/** IQSkool — finance home (/finance): cash in, monthly plan revenue, failed payments, refunds, plans ending soon. Roles: finance, admin · Step 0.10 · docs/billing.md §8 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/finance', function (array $user): void {
    $o = finance_overview();
    $failed = finance_failed_payments();
    $money = ['revenue_30d', 'mrr', 'refunded_30d']; ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('chart') ?> <?= e(t('admin.finance_title')) ?></h2>
    <p class="muted"><?= e(t('admin.finance_lead')) ?></p>
    <div class="stats stats--small">
      <?php foreach (['revenue_30d' => 'stat_revenue', 'mrr' => 'stat_mrr', 'active_plans' => 'stat_active_plans', 'failed_30d' => 'stat_failed',
                      'refunds_waiting' => 'stat_refunds_waiting', 'refunded_30d' => 'stat_refunded', 'ending_14d' => 'stat_ending'] as $k => $label): ?>
        <div class="stat"><p class="stat__label"><?= e(t('admin.' . $label)) ?></p><p class="stat__value"><?= e(in_array($k, $money, true) ? format_money($o[$k]) : number_format($o[$k])) ?></p></div>
      <?php endforeach; ?>
    </div>
    <?php if ($o['refunds_waiting'] > 0): ?><p class="form-actions"><a class="btn btn--primary btn--sm" href="/finance/refunds"><?= e(t('admin.refunds_title')) ?></a></p><?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= icon('alert') ?> <?= e(t('admin.failed_title')) ?></h2>
    <?php if ($failed === []): ?><p class="muted"><?= e(t('admin.no_failed')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($failed as $f): ?>
      <li class="row-card"><span><strong><?= e($f['number']) ?></strong> · <?= e(format_money((int) $f['total_minor'])) ?><br><small class="muted"><?= e((string) $f['display_name']) ?> · <?= e((string) $f['email']) ?> · <?= e(format_date($f['updated_at'])) ?></small></span>
        <a href="/finance/orders?invoice=<?= e($f['id']) ?>"><?= e(t('admin.view')) ?><span class="visually-hidden"> <?= e($f['number']) ?></span></a></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
<?php });
