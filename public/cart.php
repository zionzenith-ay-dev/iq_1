<?php
/**
 * IQSkool — cart (/cart): the TechKids courses picked with "Select" on /pricing (premium add-ons, one-off fee per
 * learner), an optional plan (Pro, Elite, Genius, Family or Family Plus — "Choose this plan" on /pricing puts it here; 3-month
 * price shown, term chosen at checkout), the total, and "Continue to checkout" (/checkout?type=cart, which asks who it is for).
 * Layout (PL-069): a three-step progress bar (cart → sign in → pay) and a bare currency menu; item cards; plan cards
 * that save as soon as one is picked (forms.js data-submit-on-change; an Update button without JavaScript); a sticky
 * summary card with the total, checkout, trust notes and "Continue free". An empty cart offers three next steps.
 * PL-070: EdNet courses, Resource Hub items and specialist sessions added from their own pages show in their own
 * groups, each with its term (or hours) and a remove button.
 * The cart lives in the session (includes/cart_functions.php), so visitors can fill it before signing in.
 * Roles: public · Step 1.3 · Spec: docs/billing.md §1b
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();   // start the session before any output (the cart forms post a CSRF token)
$cart = cart();
$summary = site_safe(fn () => cart_summary(), ['courses' => [], 'items' => [], 'plan' => null, 'total' => 0]);
$plans = [];
foreach (CART_PLANS as $code) {
    $m = billing_plan_terms($code)[0];   // PL-083: Super is shown at its annual price
    $p = site_safe(fn () => billing_price($code, $m), null);
    if ($p !== null) {
        $plans[$code] = ['name' => (string) $p['name'], 'amount' => (int) $p['amount_minor'], 'months' => $m];
    }
}

public_page(['key' => 'cart', 'title' => t('marketing.cart.meta.title'), 'description' => t('marketing.cart.meta.description'), 'noindex' => true],
    function () use ($cart, $summary, $plans): void {
        $k = 'marketing.cart';
        $empty = $summary['courses'] === [] && $summary['items'] === [] && $summary['plan'] === null;
        $n = count($summary['courses']) + count($summary['items']) + ($summary['plan'] ? 1 : 0); ?>
<section class="section cart-page"><div class="container">
  <div class="cart-head">
    <div class="cart-head__title">
      <h1><?= e(t("$k.title")) ?><?php if (!$empty): ?> <span class="cart-head__count"><?= e(t_count("$k.count", (int) $n)) ?></span><?php endif; ?></h1>
      <p class="lead"><?= e(t("$k.lead")) ?></p>
    </div>
    <?php view('partials/currency-picker', ['bare' => true, 'id' => 'currency-select-cart']); ?>
  </div>
  <?php view('partials/stepper', ['steps' => t_list("$k.steps"), 'current' => 0]); ?>

  <?php if ($empty): ?>
  <div class="cart-empty">
    <span class="cart-empty__icon" aria-hidden="true"><?= icon('cart') ?></span>
    <h2><?= e(t("$k.empty_title")) ?></h2>
    <p class="muted"><?= e(t("$k.empty_text")) ?></p>
    <ul class="cart-empty__links">
      <?php foreach (t_list("$k.empty_links") as $l): ?>
        <li><a class="cart-empty__link" href="<?= e($l['url']) ?>"><span class="cart-empty__link-icon" aria-hidden="true"><?= icon($l['icon']) ?></span>
          <span><strong><?= e($l['title']) ?></strong><small><?= e($l['text']) ?></small></span><?= icon('chevron') ?></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php else: ?>
  <div class="cart-grid">
    <div class="cart-grid__main">
      <?php if ($summary['courses'] !== []): ?>
      <section class="cart-card" aria-labelledby="h-cart-courses">
        <div class="cart-card__head"><h2 id="h-cart-courses"><?= icon('terminal') ?> <?= e(t("$k.courses")) ?></h2>
          <a class="cart-card__link" href="/pricing#course-fees"><?= e(t("$k.more")) ?> <?= icon('chevron') ?></a></div>
        <ul class="cart-list">
          <?php foreach ($summary['courses'] as $c): ?>
          <li class="cart-item">
            <span class="cart-item__thumb cart-item__thumb--<?= e($c['tier']) ?>" aria-hidden="true"><?= icon('terminal') ?></span>
            <div class="cart-item__body">
              <a class="cart-item__title" href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>"><?= e($c['title']) ?></a>
              <span class="cart-item__meta"><span class="badge badge--<?= e($c['tier']) ?>"><?= e(techkids_level_label($c)) ?></span>
                <span><?= e(t('marketing.course.weeks', ['n' => $c['duration_weeks']])) ?></span><span><?= e(t("$k.course_note")) ?></span></span>
            </div>
            <strong class="cart-item__price"><?= money_html($c['amount']) ?></strong>
            <form class="cart-item__remove" method="post" action="/handlers/cart"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="course" value="<?= e($c['slug']) ?>">
              <button class="icon-btn" type="submit" aria-label="<?= e(t('marketing.pricing.fees.remove_label', ['course' => $c['title']])) ?>" title="<?= e(t("$k.remove")) ?>"><?= icon('x') ?></button></form>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
      <?php foreach (CART_ITEM_KINDS as $kind): $group = array_values(array_filter($summary['items'], fn ($i) => $i['kind'] === $kind)); if ($group === []) { continue; } ?>
      <section class="cart-card" aria-labelledby="h-cart-<?= e($kind) ?>">
        <div class="cart-card__head"><h2 id="h-cart-<?= e($kind) ?>"><?= icon(t("$k.icons.$kind")) ?> <?= e(t("$k.groups.$kind")) ?></h2></div>
        <ul class="cart-list">
          <?php foreach ($group as $it): ?>
          <li class="cart-item">
            <span class="cart-item__thumb cart-item__thumb--<?= e($kind) ?>" aria-hidden="true"><?= icon(t("$k.icons.$kind")) ?></span>
            <div class="cart-item__body">
              <a class="cart-item__title" href="<?= e($it['url']) ?>"><?= e($it['title']) ?></a>
              <span class="cart-item__meta"><span class="badge badge--muted"><?= e(t("$k.badges.$kind")) ?></span><span><?= e($it['note']) ?></span></span>
            </div>
            <strong class="cart-item__price"><?= money_html($it['amount']) ?></strong>
            <form class="cart-item__remove" method="post" action="/handlers/cart"><?= csrf_field() ?><input type="hidden" name="action" value="remove_item">
              <input type="hidden" name="kind" value="<?= e($kind) ?>"><input type="hidden" name="ref" value="<?= e($it['ref']) ?>">
              <button class="icon-btn" type="submit" aria-label="<?= e(t("$k.remove_item", ['item' => $it['title']])) ?>" title="<?= e(t("$k.remove")) ?>"><?= icon('x') ?></button></form>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endforeach; ?>
      <?php if ($plans !== []): ?>
      <section class="cart-card" aria-labelledby="h-cart-plan">
        <div class="cart-card__head"><h2 id="h-cart-plan"><?= icon('repeat') ?> <?= e(t("$k.plan_title")) ?></h2></div>
        <p class="muted cart-card__lead"><?= e(t("$k.plan_lead")) ?></p>
        <form class="cart-plans" method="post" action="/handlers/cart" data-submit-on-change><?= csrf_field() ?><input type="hidden" name="action" value="plan">
          <fieldset class="plan-choice"><legend class="visually-hidden"><?= e(t("$k.plan_title")) ?></legend>
            <label class="plan-choice__opt plan-choice__opt--none"><input type="radio" name="plan" value=""<?= $cart['plan'] === null ? ' checked' : '' ?>>
              <span class="plan-choice__body"><strong><?= e(t("$k.plan_none")) ?></strong></span></label>
            <?php foreach ($plans as $code => $p): ?>
              <label class="plan-choice__opt"><input type="radio" name="plan" value="<?= e($code) ?>"<?= $cart['plan'] === $code ? ' checked' : '' ?>>
                <span class="plan-choice__body"><strong><?= e($p['name']) ?></strong><span class="plan-choice__price"><?= money_html($p['amount']) ?></span><small><?= e(t('billing.term_short.' . $p['months'])) ?></small></span>
                <span class="plan-choice__tick" aria-hidden="true"><?= icon('check') ?></span></label>
            <?php endforeach; ?>
          </fieldset>
          <fieldset class="plan-for plan-for--cart"><legend class="plan-for__title"><?= icon('users') ?> <?= e(t('marketing.pricing.for.title')) ?></legend>
            <?php view('partials/plan-for', ['id' => 'cart-for', 'level' => $cart['for']['level'], 'age' => $cart['for']['age'], 'hint' => true]); ?></fieldset>
          <button class="btn btn--secondary" type="submit" data-submit-fallback><?= e(t("$k.plan_save")) ?></button>
        </form>
      </section>
      <?php endif; ?>
    </div>
    <aside class="cart-summary" aria-labelledby="h-cart-summary">
      <h2 id="h-cart-summary"><?= e(t("$k.summary")) ?></h2>
      <ul class="cart-summary__lines">
        <?php foreach ($summary['courses'] as $c): ?><li><span><span class="cart-summary__tag"><?= e(t("$k.course_badge")) ?></span><?= e($c['title']) ?></span><span><?= money_html($c['amount']) ?></span></li><?php endforeach; ?>
        <?php foreach ($summary['items'] as $it): ?><li><span><span class="cart-summary__tag cart-summary__tag--<?= e($it['kind']) ?>"><?= e(t("$k.badges." . $it['kind'])) ?></span><?= e($it['title']) ?></span><span><?= money_html($it['amount']) ?></span></li><?php endforeach; ?>
        <?php if ($summary['plan']): ?><li><span><span class="cart-summary__tag cart-summary__tag--plan"><?= e(t("$k.plan_badge")) ?></span><?= e(t("$k.plan_in_cart", ['plan' => $summary['plan']['name'], 'months' => $summary['plan']['months']])) ?><?php if (($forLabel = cart_for_label($cart)) !== ''): ?><small class="cart-summary__for"><?= e(t('marketing.pricing.for.for_line', ['who' => $forLabel])) ?></small><?php endif; ?></span><span><?= money_html($summary['plan']['amount']) ?></span></li><?php endif; ?>
      </ul>
      <p class="cart-summary__total"><span><?= e(t("$k.total")) ?></span><strong><?= money_html($summary['total']) ?></strong></p>
      <a class="btn btn--primary btn--lg btn--block" href="/checkout?type=cart"><?= icon('lock') ?> <?= e(t("$k.checkout")) ?></a>
      <ul class="cart-summary__trust">
        <?php foreach (t_list("$k.trust") as $tr): ?><li><?= icon($tr['icon']) ?> <?= e($tr['text']) ?></li><?php endforeach; ?>
      </ul>
      <p class="cart-summary__note"><?= e(t("$k.checkout_note")) ?></p>
      <div class="cart-summary__free"><strong><?= e(t("$k.free_title")) ?></strong><p><?= e(t("$k.free_text")) ?></p><a class="btn btn--secondary btn--sm" href="/start"><?= e(t("$k.free_cta")) ?></a></div>
      <form class="cart-summary__clear" method="post" action="/handlers/cart"><?= csrf_field() ?><input type="hidden" name="action" value="clear">
        <button class="link-btn" type="submit"><?= e(t("$k.clear")) ?></button></form>
    </aside>
  </div>
  <?php endif; ?>
</div></section>
<?php });
