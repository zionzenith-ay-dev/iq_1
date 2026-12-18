<?php
/**
 * IQSkool — /group-plan?t=<token> (PL-080): review and pay a Family or School group plan built on /pricing-v2. Shows each
 * student's class, plan, add-ons, list price and discounted price, then the totals. Family: the signed-in parent links
 * each row to one of their children and pays by Paystack, Flutterwave or a USD transfer (Grey or Cleva, to the account
 * finance entered in bil_transfer_accounts; finance confirms it). School: request a quote and invoice.
 * Only the browser that built the group, or its signed-in buyer, can open it (gp_can_view).
 * Roles: public (no children's sessions) · Step 0.9 · Spec: docs/billing.md §1c
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

session_boot();
$user = current_user();
$g = gp_load((string) ($_GET['t'] ?? ''));
if (!cart_can_shop() || $g === null || !gp_can_view($g, $user)) {
    http_response_code(404);
}
if ($g !== null && $user === null) {
    $_SESSION['after_login'] = '/group-plan?t=' . $g['token'];   // sign in, then come back here
}

public_page(['key' => 'pricing', 'title' => t('pricingv2.review.meta_title'), 'noindex' => true], function () use ($g, $user): void {
    $r = 'pricingv2.review';
    if ($g === null || !cart_can_shop() || !gp_can_view($g, $user)): ?>
<section class="section"><div class="container gpr"><p class="gpr-empty"><?= e(t("$r.not_found")) ?></p><p><a class="btn btn--primary" href="/pricing-v2"><?= e(t('pricingv2.builder.submit')) ?></a></p></div></section>
    <?php return; endif;
    $n = count($g['members']);
    $months = (int) $g['term_months'];
    $addonsTotal = 0;
    foreach ($g['members'] as $m) {
        $addonsTotal += array_sum(array_map(fn ($a) => (int) $a['amount_minor'], $m['addons']));
    }
    $kids = $user !== null && empty($user['is_child']) ? billing_payable_learners($user) : [];
    $methods = gp_pay_methods();
    [$account, $invoice] = gp_payment_refs($g);
    ?>
<section class="section gpr"><div class="container">
  <header class="gpr-head">
    <p class="pv2-eyebrow"><span class="gpr-status gpr-status--<?= e($g['status']) ?>"><?= e(t("$r.status.{$g['status']}")) ?></span></p>
    <h1><?= e(t("$r.title", ['kind' => mb_strtolower(t("pricingv2.builder.kinds.{$g['kind']}"))])) ?><?= $g['school_name'] ? ' · ' . e($g['school_name']) : '' ?></h1>
    <p class="pv2-lead"><?= e(t("$r.lead", ['n' => $n, 'months' => $months])) ?></p>
  </header>

  <div class="gpr-grid">
    <div class="gpr-card">
      <div class="table-wrap">
        <table class="gpr-table">
          <thead><tr><th scope="col"><?= e(t("$r.student")) ?></th><th scope="col"><?= e(t("$r.class")) ?></th><th scope="col"><?= e(t("$r.plan")) ?></th><th scope="col"><?= e(t("$r.addons")) ?></th><th scope="col" class="num"><?= e(t("$r.price")) ?></th></tr></thead>
          <tbody>
          <?php foreach ($g['members'] as $m): ?>
            <tr>
              <th scope="row"><?= e($m['student_name']) ?></th>
              <td><?= e(t("pricingv2.level_names.{$m['level_code']}")) ?></td>
              <td><span class="gpr-tier gpr-tier--<?= e($m['tier']) ?>"><?= e(t("pricingv2.plans.{$m['tier']}.name")) ?></span></td>
              <td><?php if ($m['addons'] === []): ?><span class="pv2-no">—</span><?php else: foreach ($m['addons'] as $a): ?><span class="gpr-addon"><?= icon($a['kind'] === 'techkids' ? 'code' : 'folder') ?> <span><?= e($a['title']) ?><small><?= money_html((int) $a['amount_minor']) ?></small></span></span><?php endforeach; endif; ?></td>
              <td class="num"><?php if ((int) $m['amount_minor'] !== (int) $m['list_amount_minor']): ?><s class="gpr-list"><?= money_html((int) $m['list_amount_minor']) ?></s> <?php endif; ?><strong><?= money_html((int) $m['amount_minor']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <dl class="gpr-totals">
        <div><dt><?= e(t("$r.subtotal")) ?></dt><dd><?= money_html((int) $g['subtotal_minor']) ?></dd></div>
        <?php if ((int) $g['discount_minor'] > 0): ?><div class="gpr-totals__off"><dt><?= e(t("$r.discount", ['pct' => intdiv((int) $g['discount_bps'], 100)])) ?></dt><dd>−<?= money_html((int) $g['discount_minor']) ?></dd></div><?php endif; ?>
        <?php if ($addonsTotal > 0): ?><div><dt><?= e(t("$r.addons_total")) ?></dt><dd><?= money_html($addonsTotal) ?></dd></div><?php endif; ?>
        <div class="gpr-totals__total"><dt><?= e(t("$r.total", ['months' => $months])) ?></dt><dd><?= money_html((int) $g['total_minor']) ?></dd></div>
      </dl>
      <?php if ($g['status'] === 'draft'): ?><p><a class="btn btn--ghost btn--sm" href="/pricing-v2"><?= e(t("$r.edit")) ?></a></p><?php endif; ?>
    </div>

    <div class="gpr-card gpr-pay">
    <?php if ($g['status'] === 'active'): ?>
      <p class="gpr-ok"><?= icon('check') ?> <?= e(t("$r.active_note", ['date' => substr((string) $g['ends_at'], 0, 10)])) ?></p>
    <?php elseif ($g['status'] === 'awaiting_transfer' && $account !== null): ?>
      <h2><?= icon('dollar') ?> <?= e(t("$r.methods.{$g['pay_method']}.name")) ?></h2>
      <p class="gpr-usd"><?= e(t("$r.usd_amount", ['amount' => '$' . number_format((int) $g['pay_amount_minor'] / 100, 2)])) ?></p>
      <p class="gpr-muted"><?= e(t("$r.usd_rate", ['total' => format_money((int) $g['total_minor']), 'rate' => number_format((float) $g['fx_rate'], 2)])) ?></p>
      <h3><?= e(t("$r.account")) ?></h3>
      <dl class="gpr-acct">
        <?php foreach (t_list("$r.acct") as $col => $label): if ((string) ($account[$col] ?? '') === '') { continue; } ?>
          <div><dt><?= e($label) ?></dt><dd><?= e((string) $account[$col]) ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php if ((string) $account['instructions'] !== ''): ?><p class="gpr-muted"><?= e((string) $account['instructions']) ?></p><?php endif; ?>
      <p class="gpr-ref"><?= e(t("$r.usd_reference", ['ref' => $invoice['number'] ?? ''])) ?></p>
      <p class="gpr-muted"><?= e(t("$r.usd_after")) ?></p>
    <?php elseif ($g['status'] === 'quote_requested'): ?>
      <p class="gpr-ok"><?= icon('check') ?> <?= e(t("$r.quote_sent")) ?></p>
    <?php elseif ($g['kind'] === 'school'): ?>
      <h2><?= icon('building') ?> <?= e(t("$r.school_title")) ?></h2>
      <p class="gpr-muted"><?= e(t("$r.school_help")) ?></p>
      <form method="post" action="/handlers/group-plan" class="gpr-form"><?= csrf_field() ?>
        <input type="hidden" name="op" value="quote"><input type="hidden" name="t" value="<?= e($g['token']) ?>">
        <label class="gp-field"><span><?= e(t('pricingv2.builder.school_name')) ?></span><input type="text" name="school_name" required maxlength="160" value="<?= e((string) $g['school_name']) ?>" autocomplete="organization"></label>
        <label class="gp-field"><span><?= e(t("$r.school_email")) ?></span><input type="email" name="email" required maxlength="190" value="<?= e((string) ($user['email'] ?? '')) ?>" autocomplete="email"></label>
        <button class="btn btn--primary btn--block" type="submit"><?= e(t("$r.school_cta")) ?></button>
      </form>
    <?php elseif ($user === null): ?>
      <h2><?= icon('lock') ?> <?= e(t("$r.pay_title")) ?></h2>
      <p class="gpr-muted"><?= e(t("$r.signin")) ?></p>
      <a class="btn btn--primary btn--block" href="/login"><?= e(t("$r.signin_cta")) ?></a>
    <?php else: ?>
      <h2><?= icon('wallet') ?> <?= e(t("$r.pay_title")) ?></h2>
      <form method="post" action="/handlers/group-plan" class="gpr-form"><?= csrf_field() ?>
        <input type="hidden" name="op" value="pay"><input type="hidden" name="t" value="<?= e($g['token']) ?>">
        <fieldset class="gpr-links"><legend><?= e(t("$r.link_title")) ?></legend>
          <p class="gpr-muted"><?= e(t("$r.link_help")) ?></p>
          <?php if ($kids === []): ?><p><a class="btn btn--secondary btn--sm" href="/children/add"><?= e(t("$r.add_child")) ?></a></p><?php endif; ?>
          <?php foreach ($g['members'] as $m): ?>
            <label class="gp-field"><span><?= e($m['student_name']) ?> · <?= e(t("pricingv2.level_names.{$m['level_code']}")) ?></span>
              <select name="link[<?= e($m['id']) ?>]" required><option value=""><?= e(t("$r.choose_child")) ?></option>
                <?php foreach ($kids as $id => $name): ?><option value="<?= e($id) ?>"<?= $m['learner_id'] === $id || ($m['learner_id'] === null && mb_strtolower(trim($name)) === mb_strtolower($m['student_name'])) ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></label>
          <?php endforeach; ?>
        </fieldset>
        <fieldset class="gpr-methods"><legend><?= e(t("$r.method")) ?></legend>
          <?php if ($methods === []): ?><p class="gpr-muted"><?= e(t("$r.no_methods")) ?></p><?php endif; ?>
          <?php foreach ($methods as $i => $method): ?>
            <label class="gpr-method"><input type="radio" name="method" value="<?= e($method) ?>"<?= $i === 0 ? ' checked' : '' ?> required>
              <span><strong><?= e(t("$r.methods.$method.name")) ?></strong><small><?= e(t("$r.methods.$method.note")) ?></small></span></label>
          <?php endforeach; ?>
        </fieldset>
        <?php if ($methods !== []): ?><button class="btn btn--primary btn--block" type="submit"><?= t("$r.pay", ['total' => money_html((int) $g['total_minor'])]) ?></button><?php endif; ?>
      </form>
    <?php endif; ?>
    </div>
  </div>
</div></section>
<?php });
