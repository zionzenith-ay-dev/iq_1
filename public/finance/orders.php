<?php
/** IQSkool — orders (/finance/orders, ?invoice=… for one): search invoices, see payment and refunds, request a refund. Roles: finance, admin · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/finance/orders', function (array $user): void {
    $inv = isset($_GET['invoice']) ? finance_order((string) $_GET['invoice']) : null;
    $statuses = (array) trans_raw('billing.statuses');
    if ($inv !== null):
        $max = billing_refundable($inv['id']);
        [$errs, $old] = form_state('refund'); ?>
  <section class="panel">
    <p><a href="/finance/orders">← <?= e(t('admin.back_orders')) ?></a></p>
    <h2 class="panel__title"><?= e(t('billing.receipt', ['number' => $inv['number']])) ?> <span class="chip"><?= e($statuses[$inv['status']] ?? $inv['status']) ?></span></h2>
    <p class="muted"><?= e((string) $inv['display_name']) ?> · <?= e((string) $inv['email']) ?> · <?= e(format_date((string) ($inv['paid_at'] ?? $inv['issued_at']))) ?></p>
    <table class="table"><thead><tr><th><?= e(t('admin.lines')) ?></th><th class="num"><?= e(t('billing.amount')) ?></th></tr></thead><tbody>
      <?php foreach ($inv['lines'] as $l): ?><tr><td><?= e($l['description']) ?></td><td class="num"><?= (int) $l['amount_minor'] > 0 ? e(format_money((int) $l['amount_minor'])) : '' ?></td></tr><?php endforeach; ?>
      <tr class="order__total"><th><?= e(t('admin.total')) ?></th><th class="num"><?= e(format_money((int) $inv['total_minor'])) ?></th></tr></tbody></table>
    <h3><?= e(t('admin.payment')) ?></h3>
    <?php if ($inv['payment'] === null): ?><p class="muted"><?= e(t('admin.no_payment')) ?></p><?php else: ?>
      <p><?= e(format_money((int) $inv['payment']['amount_minor'])) ?> · <?= e(t('admin.method')) ?>: <?= e((string) $inv['payment']['method']) ?> · <?= e(t('admin.reference')) ?>: <code><?= e($inv['payment']['provider_ref']) ?></code></p>
    <?php endif; ?>
  </section>
  <?php if ($inv['refunds'] !== []): ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('repeat') ?> <?= e(t('admin.refunds_title')) ?></h2>
    <ul class="list-plain"><?php foreach ($inv['refunds'] as $r): ?>
      <li class="row-card"><span><strong><?= e(format_money((int) $r['amount_minor'])) ?></strong> — <?= e($r['reason']) ?><br><small class="muted"><?= e(t('admin.requested_by')) ?> <?= e((string) $r['requested_name']) ?> · <?= e(format_date($r['created_at'])) ?></small></span>
        <span class="chip"><?= e(t('admin.refund_statuses.' . $r['status'])) ?></span></li>
    <?php endforeach; ?></ul>
  </section>
  <?php endif; ?>
  <?php if ($max > 0): ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.refund_request')) ?></h2>
    <p class="muted"><?= e(t('admin.refund_lead', ['max' => format_money($max)])) ?></p>
    <form class="form" method="post" action="/handlers/admin-refund"><?= csrf_field() ?><input type="hidden" name="action" value="request"><input type="hidden" name="invoice" value="<?= e($inv['id']) ?>">
      <?php view('partials/field', ['name' => 'naira', 'label' => t('admin.amount'), 'type' => 'number', 'required' => true, 'errors' => $errs, 'old' => $old + ['naira' => intdiv($max, 100)]]); ?>
      <?php view('partials/field', ['name' => 'reason', 'label' => t('admin.reason'), 'type' => 'textarea', 'required' => true, 'errors' => $errs, 'old' => $old]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('admin.request')) ?></button>
    </form>
  </section>
  <?php endif; ?>
    <?php return; endif;
    $filters = ['q' => (string) ($_GET['q'] ?? ''), 'status' => (string) ($_GET['status'] ?? '')];
    $rows = finance_orders($filters); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('cart') ?> <?= e(t('admin.orders_title')) ?></h2>
    <p class="muted"><?= e(t('admin.orders_lead')) ?></p>
    <form class="inline-form" method="get" action="/finance/orders">
      <?php view('partials/field', ['name' => 'q', 'label' => t('admin.search_orders'), 'errors' => [], 'old' => $filters]); ?>
      <?php view('partials/field', ['name' => 'status', 'label' => t('admin.status'), 'type' => 'select', 'errors' => [], 'old' => $filters, 'options' => ['' => t('admin.any')] + $statuses]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('admin.filter')) ?></button>
    </form>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('admin.no_orders')) ?></p><?php else: ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.orders_title')) ?>"><table class="table">
      <thead><tr><th><?= e(t('admin.invoice')) ?></th><th><?= e(t('admin.buyer')) ?></th><th><?= e(t('admin.status')) ?></th><th class="num"><?= e(t('admin.total')) ?></th><th class="num"><?= e(t('admin.refunded')) ?></th><th><?= e(t('admin.date')) ?></th><th></th></tr></thead>
      <tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['number']) ?></td><td><?= e((string) $r['email']) ?></td><td><?= e($statuses[$r['status']] ?? $r['status']) ?></td>
        <td class="num"><?= e(format_money((int) $r['total_minor'])) ?></td><td class="num"><?= (int) $r['refunded'] > 0 ? e(format_money((int) $r['refunded'])) : '' ?></td>
        <td><?= e(format_date($r['issued_at'])) ?></td><td><a href="/finance/orders?invoice=<?= e($r['id']) ?>"><?= e(t('admin.view')) ?><span class="visually-hidden"> <?= e($r['number']) ?></span></a></td></tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
  </section>
<?php });
