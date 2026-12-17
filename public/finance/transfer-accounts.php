<?php
/**
 * IQSkool — /finance/transfer-accounts (PL-080): the accounts payers transfer to directly — USD with Grey or Cleva,
 * or a plain bank account. Finance enters the details here (they live in the database only, never in the code or
 * seeds) and switches accounts on or off. The group plan page (/group-plan) shows the active Grey/Cleva USD account
 * with the amount in dollars and the invoice number as the reference; finance confirms the money on /finance/invoices.
 * Roles: finance, admin · Step 0.9 · gp_transfer_account_save()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/finance/transfer-accounts', function (array $user): void {
    $a = 'admin.fin_ta';
    $rows = gp_transfer_accounts();
    [$errors, $old] = form_state('finance-transfer-account'); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('dollar') ?> <?= e(t("{$a}_title")) ?></h2><p class="muted"><?= e(t("{$a}_lead")) ?></p>
    <?php foreach ($errors as $msg): ?><p class="alert alert--warning" role="alert"><?= e($msg) ?></p><?php endforeach; ?>
  </section>
  <section class="panel"><h3 class="panel__title"><?= e(t("{$a}_list")) ?></h3>
    <?php if ($rows === []): ?><p class="muted"><?= e(t("{$a}_none")) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $r): ?>
      <li class="row-card"><span><strong><?= e($r['label']) ?></strong> <span class="chip"><?= e(t("{$a}_p_{$r['provider']}")) ?> · <?= e($r['currency']) ?></span><?php if (!$r['active']): ?> <span class="chip chip--muted"><?= e(t("{$a}_off")) ?></span><?php endif; ?><br>
        <small class="muted"><?= e($r['account_name']) ?> · <?= e($r['bank_name']) ?> · ••••<?= e(substr((string) $r['account_number'], -4)) ?></small></span>
        <form class="form form--inline" method="post" action="/handlers/finance-transfer-account"><?= csrf_field() ?><input type="hidden" name="op" value="<?= $r['active'] ? 'off' : 'on' ?>"><input type="hidden" name="id" value="<?= e($r['id']) ?>">
          <button class="btn btn--ghost btn--sm" type="submit"><?= e(t($r['active'] ? "{$a}_turn_off" : "{$a}_turn_on")) ?><span class="visually-hidden"> — <?= e($r['label']) ?></span></button></form></li>
    <?php endforeach; ?></ul>
  </section>
  <section class="panel"><h3 class="panel__title"><?= e(t("{$a}_add")) ?></h3>
    <form class="form form--grid" method="post" action="/handlers/finance-transfer-account"><?= csrf_field() ?><input type="hidden" name="op" value="add">
      <label class="field"><span class="field__label"><?= e(t("{$a}_provider")) ?></span><select name="provider"><?php foreach (['grey', 'cleva', 'bank'] as $p): ?><option value="<?= $p ?>"<?= ($old['provider'] ?? '') === $p ? ' selected' : '' ?>><?= e(t("{$a}_p_$p")) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span class="field__label"><?= e(t("{$a}_currency")) ?></span><select name="currency"><?php foreach (['USD', 'NGN', 'GBP', 'EUR'] as $c): ?><option<?= ($old['currency'] ?? 'USD') === $c ? ' selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></label>
      <?php foreach (['label' => 80, 'bank_name' => 120, 'account_name' => 120, 'account_number' => 40, 'routing_number' => 20, 'swift_code' => 11, 'bank_address' => 200] as $k => $max): ?>
        <label class="field"><span class="field__label"><?= e(t("{$a}_f_$k")) ?></span><input name="<?= $k ?>" maxlength="<?= $max ?>" value="<?= e((string) ($old[$k] ?? '')) ?>" autocomplete="off"<?= in_array($k, ['account_name', 'account_number'], true) ? ' required' : '' ?>></label>
      <?php endforeach; ?>
      <label class="field field--wide"><span class="field__label"><?= e(t("{$a}_f_instructions")) ?></span><textarea name="instructions" maxlength="400" rows="2"><?= e((string) ($old['instructions'] ?? '')) ?></textarea></label>
      <p class="muted field--wide"><?= e(t("{$a}_privacy")) ?></p>
      <button class="btn btn--primary" type="submit"><?= e(t("{$a}_save")) ?></button>
    </form>
  </section>
<?php });
