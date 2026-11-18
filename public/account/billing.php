<?php
/**
 * IQSkool — billing (/account/billing, ?invoice=… for one receipt): what is active and until when, receipts and
 * invoices, printable receipt. Roles: signed-in adults · Step 0.9 · docs/billing.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/account/billing', function (array $user): void {
    $inv = isset($_GET['invoice']) ? billing_invoice($user['id'], (string) $_GET['invoice']) : null;
    if ($inv !== null): ?>
      <section class="panel receipt">
        <p class="no-print"><a href="/account/billing">← <?= e(t('billing.back')) ?></a> <button class="btn btn--secondary btn--sm" type="button" data-print><?= e(t('billing.print')) ?></button></p>
        <p class="eyebrow">IQSkool</p>
        <h2 class="panel__title"><?= e(t('billing.receipt', ['number' => $inv['number']])) ?></h2>
        <p class="muted"><?= e(format_date((string) ($inv['paid_at'] ?? $inv['issued_at']))) ?> · <span class="chip"><?= e(t('billing.statuses.' . $inv['status'])) ?></span> · <?= e($user['name']) ?></p>
        <table class="table"><thead><tr><th><?= e(t('billing.item')) ?></th><th class="num"><?= e(t('billing.amount')) ?></th></tr></thead><tbody>
          <?php foreach ($inv['lines'] as $l): ?><tr><td><?= e($l['description']) ?></td><td class="num"><?= (int) $l['amount_minor'] > 0 ? e(format_money((int) $l['amount_minor'])) : '' ?></td></tr><?php endforeach; ?>
          <tr class="order__total"><th><?= e(t('billing.total')) ?></th><th class="num"><?= e(format_money((int) $inv['total_minor'])) ?></th></tr>
        </tbody></table>
        <p class="field__hint"><?= e(t('billing.no_renew')) ?></p>
      </section>
    <?php return; endif;
    $access = billing_active_access($user['id']);
    $invoices = billing_invoices_for($user['id']); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('check') ?> <?= e(t('billing.active_access')) ?></h2>
    <?php if ($access === []): ?><p class="muted"><?= e(t('billing.none_active')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($access as $a): [$kind, $ref] = array_pad(explode(':', $a['feature'], 2), 2, ''); $l = json_decode((string) $a['limits'], true) ?: []; ?>
      <li class="row-card"><span><strong><?= e($kind === 'plan' ? ($l['name'] ?? 'Plan') . ' — ' . billing_learner_name((string) $a['learner_id'])
          : ($kind === 'course' ? (cpd_course($ref)['title'] ?? $ref) : (db_one('SELECT title FROM rs_items WHERE slug = ?', [$ref])['title'] ?? $ref))) ?></strong>
        <br><small class="muted"><?= e(t('billing.feature_names.' . $kind)) ?> · <?= e(t('billing.until', ['date' => format_date($a['expires_at'])])) ?></small></span></li>
    <?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= icon('file') ?> <?= e(t('billing.invoices')) ?></h2>
    <?php if ($invoices === []): ?><p class="muted"><?= e(t('billing.no_invoices')) ?></p><?php else: ?>
    <table class="table"><thead><tr><th><?= e(t('billing.number')) ?></th><th><?= e(t('billing.date')) ?></th><th><?= e(t('billing.status')) ?></th><th class="num"><?= e(t('billing.total')) ?></th><th></th></tr></thead><tbody>
      <?php foreach ($invoices as $i): ?><tr><td><?= e($i['number']) ?></td><td><?= e(format_date($i['issued_at'])) ?></td><td><span class="chip"><?= e(t('billing.statuses.' . $i['status'])) ?></span></td>
        <td class="num"><?= e(format_money((int) $i['total_minor'])) ?></td><td><a href="/account/billing?invoice=<?= e($i['id']) ?>"><?= e(t('billing.view_receipt')) ?></a></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
<?php });
