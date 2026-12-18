<?php
/**
 * IQSkool — school invoices (/finance/invoices?status=open|paid|void|all): invoices schools pay by bank transfer;
 * record a transfer (opens the school's seats and books the ledger) or void an invoice raised in error. Overdue
 * invoices are flagged. Roles: finance, admin · Step 2.5 · finance_invoice_mark_paid()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/finance/invoices', function (array $user): void {
    $status = (string) ($_GET['status'] ?? 'open');
    $rows = finance_school_invoices($status);
    [$errors] = form_state('finance-invoice'); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('file') ?> <?= e(t('admin.fin_inv_title')) ?></h2><p class="muted"><?= e(t('admin.fin_inv_lead')) ?></p>
    <nav class="chips" aria-label="<?= e(t('admin.fin_inv_filter')) ?>"><?php foreach (['open', 'paid', 'void', 'all'] as $st): ?>
      <a class="chip<?= $st === $status ? ' chip--active' : '' ?>" href="/finance/invoices?status=<?= e($st) ?>"<?= $st === $status ? ' aria-current="page"' : '' ?>><?= e(t('admin.fin_inv_f_' . $st)) ?></a><?php endforeach; ?></nav>
    <?php foreach ($errors as $msg): ?><p class="alert alert--warning" role="alert"><?= e($msg) ?></p><?php endforeach; ?>
  </section>
  <section class="panel"><?php if ($rows === []): ?><p class="muted"><?= e(t('admin.fin_inv_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $i): ?>
      <li class="row-card"><span><strong><?= e($i['number']) ?></strong> · <?= e($i['school']) ?> <?php if (str_starts_with((string) $i['method'], 'usd_')): ?><span class="chip"><?= e(t('pricingv2.review.methods.' . $i['method'] . '.name')) ?></span> <?php endif; ?><?php if ($i['overdue']): ?><span class="chip chip--danger"><?= e(t('admin.fin_inv_overdue')) ?></span><?php endif; ?><br>
        <small class="muted"><?= e(format_money((int) $i['total_minor'])) ?> · <?= e(t('school.bl_seats_n', ['n' => $i['seats']])) ?><?= $i['po_number'] ? ' · ' . e(t('school.bl_po_show', ['po' => $i['po_number']])) : '' ?>
          · <?= e(t('school.bl_issued', ['date' => format_date(substr((string) $i['issued_at'], 0, 10))])) ?><?= $i['due_at'] ? ' · ' . e(t('school.bl_due', ['date' => format_date(substr((string) $i['due_at'], 0, 10))])) : '' ?></small></span>
        <?php if ($i['status'] === 'open'): ?>
        <span class="chips">
          <form class="form form--inline" method="post" action="/handlers/finance-invoice"><?= csrf_field() ?><input type="hidden" name="action" value="paid"><input type="hidden" name="invoice" value="<?= e($i['id']) ?>">
            <label class="visually-hidden" for="bank-<?= e($i['id']) ?>"><?= e(t('admin.fin_inv_bank_ref')) ?> — <?= e($i['number']) ?></label><input id="bank-<?= e($i['id']) ?>" name="bank_ref" placeholder="<?= e(t('admin.fin_inv_bank_ref')) ?>" maxlength="60" required>
            <button class="btn btn--primary btn--sm" type="submit"><?= e(t('admin.fin_inv_mark_paid')) ?><span class="visually-hidden"> — <?= e($i['number']) ?></span></button></form>
          <form class="form form--inline" method="post" action="/handlers/finance-invoice"><?= csrf_field() ?><input type="hidden" name="action" value="void"><input type="hidden" name="invoice" value="<?= e($i['id']) ?>">
            <label class="visually-hidden" for="void-<?= e($i['id']) ?>"><?= e(t('admin.fin_inv_reason')) ?> — <?= e($i['number']) ?></label><input id="void-<?= e($i['id']) ?>" name="reason" placeholder="<?= e(t('admin.fin_inv_reason')) ?>" maxlength="200" required>
            <button class="btn btn--ghost btn--sm" type="submit" data-confirm="<?= e(t('admin.fin_inv_void_confirm')) ?>"><?= e(t('admin.fin_inv_void')) ?><span class="visually-hidden"> — <?= e($i['number']) ?></span></button></form>
        </span>
        <?php else: ?><span class="chip"><?= e(t('school.bl_status_' . $i['status'])) ?></span><?php endif; ?></li>
    <?php endforeach; ?></ul></section>
<?php });
