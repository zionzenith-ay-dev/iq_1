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
        <form method="post" action="/handlers/invoice-download" class="no-print form-actions"><?= csrf_field() ?><input type="hidden" name="invoice" value="<?= e($inv['id']) ?>"><button class="btn btn--secondary btn--sm" type="submit"><?= e(t('billing.download')) ?></button></form>
        <p class="eyebrow">IQSkool</p>
        <h2 class="panel__title"><?= e(t('billing.receipt', ['number' => $inv['number']])) ?></h2>
        <p class="muted"><?= e(format_date((string) ($inv['paid_at'] ?? $inv['issued_at']))) ?> · <span class="chip"><?= e(t('billing.statuses.' . $inv['status'])) ?></span> · <?= e($user['name']) ?></p>
        <table class="table"><thead><tr><th><?= e(t('billing.item')) ?></th><th class="num"><?= e(t('billing.amount')) ?></th></tr></thead><tbody>
          <?php foreach ($inv['lines'] as $l): ?><tr><td><?= e($l['description']) ?></td><td class="num"><?= (int) $l['amount_minor'] > 0 ? e(format_money((int) $l['amount_minor'])) : '' ?></td></tr><?php endforeach; ?>
          <tr class="order__total"><th><?= e(t('billing.total')) ?></th><th class="num"><?= e(format_money((int) $inv['total_minor'])) ?></th></tr>
          <?php if ((int) $inv['tax_minor'] > 0): ?><tr><td><?= e(t('billing.vat')) ?></td><td class="num"><?= e(format_money((int) $inv['tax_minor'])) ?></td></tr><?php endif; ?>
        </tbody></table>
        <p class="field__hint"><?= e(t('billing.no_renew')) ?></p>
      </section>
    <?php return; endif;
    $access = billing_active_access($user['id']);
    $invoices = billing_invoices_for($user['id']);
    $periods = billing_plan_periods($user['id']);
    $plans = ['plan.pro' => 'Pro', 'plan.elite' => 'Elite', 'plan.genius' => 'Genius']; ?>
  <?php if ($periods !== []): ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('calendar') ?> <?= e(t('billing.periods')) ?></h2>
    <p class="muted"><?= e(t('billing.periods_lead')) ?></p>
    <ul class="list-plain"><?php foreach ($periods as $p): $off = (int) $p['cancel_at_period_end'] === 1; $extended = $p['plan_until'] !== null && $p['plan_until'] > $p['current_period_end']; ?>
      <li class="row-card">
        <span><strong><?= e(t('billing.period_line', ['plan' => $p['name'], 'name' => (string) $p['learner_name']])) ?></strong>
          <br><small class="muted"><?= e(t('billing.period_until', ['date' => format_date($p['current_period_end'])])) ?>
          · <?= e($extended ? t('billing.extended_until', ['date' => format_date((string) $p['plan_until'])]) : t($off ? 'billing.reminders_off' : 'billing.reminders_on')) ?></small></span>
        <span class="row-card__actions">
          <form method="post" action="/handlers/subscription-cancel"><?= csrf_field() ?><input type="hidden" name="subscription" value="<?= e($p['id']) ?>">
            <button class="btn btn--secondary btn--sm" type="submit" name="action" value="<?= $off ? 'resume' : 'stop' ?>"><?= e(t($off ? 'billing.resume_reminders' : 'billing.stop_reminders')) ?></button></form>
          <a class="btn btn--primary btn--sm" href="/checkout?<?= e(http_build_query(['type' => 'plan', 'code' => $p['code'], 'months' => (int) $p['months'], 'learner' => [$p['learner_id']]])) ?>"><?= e(t('billing.renew')) ?></a>
        </span>
        <details class="row-card__more"><summary><?= e(t('billing.change_plan')) ?></summary>
          <form class="form" method="post" action="/handlers/subscription-change"><?= csrf_field() ?><input type="hidden" name="subscription" value="<?= e($p['id']) ?>">
            <div class="field"><label class="field__label" for="code-<?= e($p['id']) ?>"><?= e(t('billing.change_to')) ?></label>
              <select class="field__input" id="code-<?= e($p['id']) ?>" name="code"><?php foreach ($plans as $code => $label): ?><option value="<?= e($code) ?>"<?= $code === $p['code'] ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label class="field__label" for="months-<?= e($p['id']) ?>"><?= e(t('billing.change_term')) ?></label>
              <select class="field__input" id="months-<?= e($p['id']) ?>" name="months"><?php foreach (billing_terms() as $m): ?><option value="<?= (int) $m ?>"><?= e(t('billing.terms.' . $m)) ?></option><?php endforeach; ?></select></div>
            <p class="field__hint"><?= e(t('billing.change_note')) ?></p>
            <button class="btn btn--primary btn--sm" type="submit"><?= e(t('billing.change_go')) ?></button>
          </form></details>
      </li>
    <?php endforeach; ?></ul>
  </section>
  <?php endif; ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('check') ?> <?= e(t('billing.active_access')) ?></h2>
    <?php if ($access === []): ?><p class="muted"><?= e(t('billing.none_active')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($access as $a): [$kind, $ref] = array_pad(explode(':', $a['feature'], 2), 2, ''); $l = json_decode((string) $a['limits'], true) ?: []; ?>
      <li class="row-card"><span><strong><?= e($kind === 'plan' ? ($l['name'] ?? 'Plan') . ' — ' . billing_learner_name((string) $a['learner_id'])
          : billing_item_title(in_array($kind, ['course', 'techkids'], true) ? $kind : 'resource', $ref) . ($kind === 'techkids' ? ' — ' . billing_learner_name((string) $a['learner_id']) : '')) ?></strong>
        <br><small class="muted"><?= e(t('billing.feature_names.' . $kind)) ?> · <?= e($a['expires_at'] === null ? t('billing.yours_to_keep') : t('billing.until', ['date' => format_date($a['expires_at'])])) ?></small></span></li>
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
