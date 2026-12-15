<?php
/**
 * IQSkool — cart (/cart): the TechKids courses picked with "Select" on /pricing (premium add-ons, one-off fee per
 * learner), an optional plan (Pro, Elite, Genius, Family or Family Plus — "Choose this plan" on /pricing puts it here; 3-month
 * price shown, term chosen at checkout),
 * the total with the currency menu, and "Continue to checkout" (/checkout?type=cart, which asks who it is for).
 * The cart lives in the session (includes/cart_functions.php), so visitors can fill it before signing in.
 * Roles: public · Step 1.3 · Spec: docs/billing.md §1b
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();   // start the session before any output (the cart forms post a CSRF token)
$cart = cart();
$summary = site_safe(fn () => cart_summary(), ['courses' => [], 'plan' => null, 'total' => 0]);
$plans = [];
foreach (CART_PLANS as $code) {
    $p = site_safe(fn () => billing_price($code, 3), null);
    if ($p !== null) {
        $plans[$code] = ['name' => (string) $p['name'], 'amount' => (int) $p['amount_minor']];
    }
}

public_page(['key' => 'cart', 'title' => t('marketing.cart.meta.title'), 'description' => t('marketing.cart.meta.description'), 'noindex' => true],
    function () use ($cart, $summary, $plans): void { $k = 'marketing.cart'; $empty = $summary['courses'] === [] && $summary['plan'] === null; ?>
<section class="section"><div class="container cart-page">
  <div class="pricing-head">
    <div><p class="eyebrow"><?= icon('cart') ?> <?= e(t("$k.eyebrow")) ?></p><h1><?= e(t("$k.title")) ?></h1><p class="lead"><?= e(t("$k.lead")) ?></p></div>
    <?php view('partials/currency-picker'); ?>
  </div>
  <?php if ($empty): ?>
    <?php view('partials/empty-state', ['text' => t("$k.empty")]); ?>
    <p><a class="btn btn--primary" href="/pricing#course-fees"><?= e(t("$k.browse")) ?></a></p>
  <?php else: ?>
  <div class="cart-grid">
    <div class="cart-grid__main">
      <?php if ($summary['courses'] !== []): ?>
      <section class="panel" aria-labelledby="h-cart-courses">
        <h2 class="panel__title" id="h-cart-courses"><?= icon('terminal') ?> <?= e(t("$k.courses")) ?></h2>
        <ul class="cart-list">
          <?php foreach ($summary['courses'] as $c): ?>
          <li class="cart-item">
            <div class="cart-item__body"><a href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>"><strong><?= e($c['title']) ?></strong></a>
              <small class="muted"><span class="badge badge--<?= e($c['tier']) ?>"><?= e(t('common.tiers.' . $c['tier'])) ?></span> <?= e(t('marketing.course.weeks', ['n' => $c['duration_weeks']])) ?> · <?= e(t("$k.course_note")) ?></small></div>
            <strong class="cart-item__price"><?= money_html($c['amount']) ?></strong>
            <form method="post" action="/handlers/cart"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="course" value="<?= e($c['slug']) ?>">
              <button class="btn btn--ghost btn--sm" type="submit" aria-label="<?= e(t('marketing.pricing.fees.remove_label', ['course' => $c['title']])) ?>"><?= icon('x') ?> <?= e(t("$k.remove")) ?></button></form>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
      <?php if ($plans !== []): ?>
      <section class="panel" aria-labelledby="h-cart-plan">
        <h2 class="panel__title" id="h-cart-plan"><?= icon('repeat') ?> <?= e(t("$k.plan_title")) ?></h2>
        <p class="muted"><?= e(t("$k.plan_lead")) ?></p>
        <form class="cart-plans" method="post" action="/handlers/cart"><?= csrf_field() ?><input type="hidden" name="action" value="plan">
          <fieldset class="role-picker"><legend class="visually-hidden"><?= e(t("$k.plan_title")) ?></legend>
            <label class="role-option"><input type="radio" name="plan" value=""<?= $cart['plan'] === null ? ' checked' : '' ?>><span><strong><?= e(t("$k.plan_none")) ?></strong></span></label>
            <?php foreach ($plans as $code => $p): ?>
              <label class="role-option"><input type="radio" name="plan" value="<?= e($code) ?>"<?= $cart['plan'] === $code ? ' checked' : '' ?>><span><strong><?= e($p['name']) ?></strong><small><?= money_html($p['amount']) ?> · <?= e(t('billing.term_short.3')) ?></small></span></label>
            <?php endforeach; ?>
          </fieldset>
          <button class="btn btn--secondary" type="submit"><?= e(t("$k.plan_save")) ?></button>
        </form>
      </section>
      <?php endif; ?>
    </div>
    <aside class="panel cart-summary" aria-labelledby="h-cart-summary">
      <h2 class="panel__title" id="h-cart-summary"><?= e(t("$k.summary")) ?></h2>
      <ul class="cart-summary__lines">
        <?php foreach ($summary['courses'] as $c): ?><li><span><?= e($c['title']) ?></span><span><?= money_html($c['amount']) ?></span></li><?php endforeach; ?>
        <?php if ($summary['plan']): ?><li><span><?= e(t("$k.plan_in_cart", ['plan' => $summary['plan']['name']])) ?></span><span><?= money_html($summary['plan']['amount']) ?></span></li><?php endif; ?>
      </ul>
      <p class="cart-summary__total"><span><?= e(t("$k.total")) ?></span><strong><?= money_html($summary['total']) ?></strong></p>
      <a class="btn btn--primary btn--lg btn--block" href="/checkout?type=cart"><?= icon('lock') ?> <?= e(t("$k.checkout")) ?></a>
      <p class="field__hint"><?= e(t("$k.checkout_note")) ?></p>
      <div class="cart-summary__free"><strong><?= e(t("$k.free_title")) ?></strong><p class="muted"><?= e(t("$k.free_text")) ?></p><a class="btn btn--secondary btn--sm" href="/start"><?= e(t("$k.free_cta")) ?></a></div>
      <form method="post" action="/handlers/cart"><?= csrf_field() ?><input type="hidden" name="action" value="clear">
        <button class="btn btn--ghost btn--sm" type="submit"><?= e(t("$k.clear")) ?></button></form>
    </aside>
  </div>
  <?php endif; ?>
</div></section>
<?php });
