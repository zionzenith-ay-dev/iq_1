<?php
/**
 * Price card with tenure variants for the JS toggle (amounts carry data-money for the currency menu): a coloured head with the plan name, the price (3/6/12-month
 * lines; Free shows ₦0; School shows per learner per year), the tagline and a divided tick list.
 * Vars: $plan (from catalog_plans / catalog_plans_safe), $featured?, $badge? (short label above the card),
 *       $for? (['level' => code|null, 'age' => int|null] from the pricing page's "Plan for" menus, PL-075; sent with Choose this plan)
 * "Choose this plan" on a plan that can be bought (Pro, Elite, Genius, Family, Family Plus) puts it in the cart (POST
 * /handlers/cart, action=plan) and opens /cart; checkout then asks the visitor to sign in or sign up (PL-067).
 * Free goes to sign-up; School asks for a quote.
 */
declare(strict_types=1);
$copy = t_list('marketing.pricing.plans')[$plan['code']] ?? [];   // plan codes contain dots, so look up by key
$variant = str_replace('_', '-', substr((string) strrchr('.' . $plan['code'], '.'), 1));   // plan.pro → pro, bulk.family_plus → family-plus
$isYearSeat = $plan['code'] === 'seat.school';
$isFree = $plan['code'] === 'plan.free';
$signupOpen = feature_on('auth.registration');
$buyable = in_array($plan['code'], billing_plan_codes(), true) && in_array($plan['code'], CART_PLANS, true) && $signupOpen;
$inCart = $buyable && cart()['plan'] === $plan['code'];
$cta = $isFree ? [$signupOpen ? '/register' : '/contact?topic=waitlist', t($signupOpen ? 'marketing.pricing.free_cta' : 'marketing.pricing.cta')]
    : ($isYearSeat ? ['/ednet#demo', t('marketing.pricing.school_cta')]
    : ($buyable ? ['/cart', t('marketing.pricing.buy_cta')]
    : ($plan['code'] === 'bulk.teacher_pro' ? ['/register?role=teacher', t('marketing.pricing.cta')] : ['/contact?topic=waitlist', t('marketing.pricing.cta')])));
?>
<article class="price-card price-card--<?= e($variant) ?><?= !empty($featured) ? ' price-card--featured' : '' ?><?= !empty($badge) ? ' price-card--badged' : '' ?>">
  <?php if (!empty($badge)): ?><p class="price-card__badge"><?= e($badge) ?></p><?php endif; ?>
  <div class="price-card__head"><h3 class="price-card__name"><?= e($plan['name']) ?></h3></div>
  <div class="price-card__body">
    <?php if ($isFree): ?>
      <p class="price-card__price"><?= money_text(t('marketing.pricing.free_price')) ?> <span><?= e(t('marketing.pricing.free_period')) ?></span></p>
    <?php elseif ($isYearSeat): $p = $plan['prices'][0]; ?>
      <p class="price-card__price"><?= money_html((int) $p['amount_minor']) ?> <span><?= e(t('marketing.pricing.per_learner_year')) ?></span></p>
    <?php else: ?>
      <?php foreach ($plan['prices'] as $p): if ($p['interval'] !== 'month' || $p['interval_count'] === 1) { continue; }
          $n = $p['interval_count']; $perMonth = intdiv($p['amount_minor'], $n); ?>
        <p class="price-card__price" data-tenure="<?= $n ?>"<?= $n === 3 ? '' : ' hidden' ?>>
          <?= money_html($perMonth) ?> <span><?= e(t('marketing.pricing.per_month')) ?></span>
          <small class="price-card__billed"><?= str_replace('@@total@@', money_html((int) $p['amount_minor']), e(t('marketing.pricing.billed', ['total' => '@@total@@', 'n' => $n]))) ?></small>
        </p>
      <?php endforeach; ?>
    <?php endif; ?>
    <p class="price-card__tagline"><?= e($copy['tagline'] ?? '') ?></p>
    <?php view('partials/checklist', ['items' => $copy['features'] ?? []]); ?>
    <?php if ($buyable): ?>
      <form class="price-card__form" method="post" action="/handlers/cart"><?= csrf_field() ?>
        <input type="hidden" name="action" value="plan"><input type="hidden" name="plan" value="<?= e($plan['code']) ?>"><input type="hidden" name="return" value="/cart">
        <input type="hidden" name="level" value="<?= e((string) ($for['level'] ?? '')) ?>" data-plan-for-level><input type="hidden" name="age" value="<?= e((string) ($for['age'] ?? '')) ?>" data-plan-for-age>
        <button class="btn <?= $inCart ? 'btn--selected' : (!empty($featured) ? 'btn--primary' : 'btn--secondary') ?> btn--block" type="submit" aria-label="<?= e(t('marketing.pricing.buy_label', ['plan' => $plan['name']])) ?>"><?= icon($inCart ? 'check' : 'cart') ?> <?= e(t($inCart ? 'marketing.pricing.in_cart' : 'marketing.pricing.buy_cta')) ?></button>
      </form>
    <?php else: ?>
    <a class="btn <?= !empty($featured) ? 'btn--primary' : 'btn--secondary' ?> btn--block" href="<?= e($cta[0]) ?>"><?= e($cta[1]) ?></a>
    <?php endif; ?>
  </div>
</article>
