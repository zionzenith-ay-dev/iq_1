<?php
/**
 * IQSkool — checkout (/checkout?type=plan|course|resource|cart|tutoring|etutoring|mentoring&code=…|slug=…|booking=…&months=3|6|12&learner=…).
 * type=cart pays the cart (/cart): TechKids course add-ons and an optional plan. Courses and a single-learner plan are for one
 * learner (learner[]); a Family plan in the cart covers the ticked children (plan_learner[]). PL-070: EdNet courses in the
 * cart are for the buyer; Resource Hub items for the chosen child or "Myself"; specialist sessions for the chosen child.
 * Shows the order with term and learner choices (an annual-only plan such as Super offers 12 months alone, PL-083); "Pay" posts to /handlers/checkout-create, which sends the payer to
 * Paystack. Roles: signed-in adults (children are asked to involve a parent) · Step 0.9 · docs/billing.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$user = require_login();
csrf_token();
$type = (string) ($_GET['type'] ?? 'plan');
$months = (int) ($_GET['months'] ?? 3);
$learnersChosen = array_values(array_filter((array) ($_GET['learner'] ?? []), fn ($v) => is_string($v) && $v !== ''));   // "" = Myself
$payable = empty($user['is_child']) ? billing_payable_learners($user) : [];
if (!isset($_GET['learner']) && $learnersChosen === [] && in_array($type, ['plan', 'cart'], true) && count($payable) >= 1) {   // first visit: the first child
    $learnersChosen = [array_key_first($payable)];
}
$item = ['type' => $type, 'code' => (string) ($_GET['code'] ?? ''), 'slug' => (string) ($_GET['slug'] ?? ''), 'booking' => (string) ($_GET['booking'] ?? ''),
         'months' => $months, 'learners' => $learnersChosen];
$cartFamily = false;
if ($type === 'cart') {
    $item['cart'] = cart();
    $cartFamily = in_array($item['cart']['plan'], CART_FAMILY_PLANS, true);
    $item['plan_learners'] = array_values(array_filter((array) ($_GET['plan_learner'] ?? []), 'is_string'));
    if ($cartFamily && $item['plan_learners'] === [] && count($payable) >= 2) {
        $item['plan_learners'] = array_slice(array_keys($payable), 0, $item['cart']['plan'] === 'bulk.family' ? 2 : 5);   // tick the first children
    }
}
$termless = in_array($type, ['tutoring', 'etutoring', 'mentoring', 'resource'], true) || ($type === 'cart' && $item['cart']['plan'] === null);
// PL-083: an annual-only plan (Super) offers 12 months alone; any other term asked for becomes 12.
$terms = billing_plan_terms($type === 'cart' ? $item['cart']['plan'] : ($type === 'plan' ? $item['code'] : null));
if (!$termless && !in_array($months, $terms, true)) {
    $months = $item['months'] = $terms[0];
}
$quote = empty($user['is_child']) ? billing_quote($user, $item) : ['ok' => false, 'error' => t('billing.ask_parent')];

auth_page(['key' => 'checkout', 'title' => t('billing.checkout') . ' | IQSkool', 'aside' => 'none'], function () use ($type, $months, $item, $quote, $payable, $learnersChosen, $termless, $cartFamily, $terms): void { ?>
  <h1><?= e(t('billing.checkout')) ?></h1>
  <p class="muted"><?= e(t('billing.checkout_lead')) ?></p>
  <form class="form" method="get" action="/checkout">
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <?php foreach (['code', 'slug', 'booking'] as $k): if ($item[$k] !== ''): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($item[$k]) ?>"><?php endif; endforeach; ?>
    <?php if (!$termless): ?>
      <fieldset class="role-picker"><legend><?= e(t('billing.term')) ?></legend>
        <?php foreach ($terms as $m): ?>
          <label class="role-option"><input type="radio" name="months" value="<?= e($m) ?>"<?= $m === $months ? ' checked' : '' ?>><span><strong><?= e(count($terms) === 1 ? t("billing.term_short.$m") : t("billing.terms.$m")) ?></strong></span></label>
        <?php endforeach; ?>
      </fieldset>
    <?php endif; ?>
    <?php if ($cartFamily && $payable !== []): ?>
      <fieldset class="role-picker"><legend><?= e(t('billing.cart_family')) ?></legend>
        <?php foreach ($payable as $id => $name): ?>
          <label class="role-option"><input type="checkbox" name="plan_learner[]" value="<?= e($id) ?>"<?= in_array($id, $item['plan_learners'], true) ? ' checked' : '' ?>><span><strong><?= e($name) ?></strong><small><?= e(learner_plan($id)['name']) ?></small></span></label>
        <?php endforeach; ?>
      </fieldset>
    <?php endif; ?>
    <?php $cartAsk = $type === 'cart' && (cart_needs_learner($item['cart']) || in_array('resource', array_column($item['cart']['items'], 'kind'), true));
      $cartSelf = $type === 'cart' && !cart_needs_learner($item['cart']);   // only Resource Hub items need a "who for": the buyer may keep them
      if ((in_array($type, ['plan', 'resource'], true) || $cartAsk) && $payable !== []):
        $bulk = $type === 'plan' && str_starts_with($item['code'], 'bulk.'); ?>
      <fieldset class="role-picker"><legend><?= e(t($bulk ? 'billing.learners' : ($type === 'cart' ? ($cartFamily ? 'billing.cart_course_learner' : 'billing.cart_learner') : 'billing.learner'))) ?></legend>
        <?php if ($type === 'resource' || $cartSelf): ?><label class="role-option"><input type="radio" name="learner[]" value=""<?= $learnersChosen === [] ? ' checked' : '' ?>><span><strong><?= e(t('billing.myself')) ?></strong></span></label><?php endif; ?>
        <?php foreach ($payable as $id => $name): ?>
          <label class="role-option"><input type="<?= $bulk ? 'checkbox' : 'radio' ?>" name="learner[]" value="<?= e($id) ?>"<?= in_array($id, $learnersChosen, true) ? ' checked' : '' ?>><span><strong><?= e($name) ?></strong><small><?= e(learner_plan($id)['name']) ?></small></span></label>
        <?php endforeach; ?>
      </fieldset>
    <?php endif; ?>
    <?php if (!in_array($type, ['tutoring', 'etutoring', 'mentoring'], true)): ?><button class="btn btn--secondary" type="submit"><?= e(t('billing.update')) ?></button><?php endif; ?>
    <?php if ($type === 'cart'): ?><a class="btn btn--ghost" href="/cart"><?= e(t('marketing.cart.edit')) ?></a><?php endif; ?>
  </form>
  <?php if (!$quote['ok']): ?>
    <div class="alert alert--warning" role="status"><?= e($quote['error']) ?></div>
    <?php if ($payable === [] && in_array($type, ['plan', 'cart'], true)): ?>
      <p><?= e(t('billing.no_children')) ?> <a class="btn btn--primary btn--sm" href="/parent/children"><?= e(t('billing.add_child')) ?></a> <a class="btn btn--ghost btn--sm" href="/start"><?= e(t('billing.continue_free')) ?></a></p>
    <?php endif; ?>
  <?php else: ?>
    <section class="order" aria-label="<?= e(t('billing.order')) ?>">
      <h2><?= e(t('billing.order')) ?></h2>
      <table class="table"><tbody>
        <?php foreach ($quote['lines'] as $l): ?><tr><td><?= e($l['description']) ?></td><td class="num"><?= $l['unit'] > 0 ? money_html($l['unit'] * $l['quantity'], true) : '' ?></td></tr><?php endforeach; ?>
        <tr class="order__total"><th><?= e(t('billing.total')) ?></th><th class="num"><?= money_html($quote['total'], true) ?></th></tr>
      </tbody></table>
      <?php if (!in_array($type, ['tutoring', 'etutoring', 'mentoring', 'cart', 'resource'], true)): ?><p class="muted"><?= t_money('billing.per_month', ['amount' => intdiv($quote['total'], max(1, $months))], [], true) ?></p><?php endif; ?>
      <p class="field__hint"><?= e(t('billing.no_renew')) ?></p>
      <form method="post" action="/handlers/checkout-create"><?= csrf_field() ?>
        <?php foreach (['type' => $type, 'code' => $item['code'], 'slug' => $item['slug'], 'booking' => $item['booking'], 'months' => $months] as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
        <?php foreach ($item['learners'] as $lid): ?><input type="hidden" name="learner[]" value="<?= e($lid) ?>"><?php endforeach; ?>
        <?php foreach ($item['plan_learners'] ?? [] as $lid): ?><input type="hidden" name="plan_learner[]" value="<?= e($lid) ?>"><?php endforeach; ?>
        <button class="btn btn--primary btn--lg btn--block" type="submit"><?= icon('lock') ?> <?= e(t('billing.pay', ['amount' => format_money($quote['total'])])) ?></button>
      </form>
      <p class="field__hint"><?= e(t('billing.secure')) ?></p>
    </section>
  <?php endif; ?>
<?php });
