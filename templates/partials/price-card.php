<?php
/** Price card with tenure variants for the JS toggle. Vars: $plan (from catalog_plans), $featured?, $badge? (short label above the card) */
declare(strict_types=1);
$copy = t_list('marketing.pricing.plans')[$plan['code']] ?? [];   // plan codes contain dots, so look up by key
$monthly = catalog_price($plan, 'month', 1);
$isYearSeat = $plan['code'] === 'seat.school';
$buyable = in_array($plan['code'], billing_plan_codes(), true) && feature_on('auth.registration');
$cta = $isYearSeat ? ['/schools#demo', t('marketing.pricing.school_cta')]
    : ($buyable ? ['/checkout?type=plan&code=' . rawurlencode($plan['code']) . '&months=3', t('marketing.pricing.buy_cta')]
    : ($plan['code'] === 'bulk.teacher_pro' ? ['/register?role=teacher', t('marketing.pricing.cta')] : ['/contact?topic=waitlist', t('marketing.pricing.cta')]));
?>
<article class="price-card<?= !empty($featured) ? ' price-card--featured' : '' ?><?= !empty($badge) ? ' price-card--badged' : '' ?>">
  <?php if (!empty($badge)): ?><p class="price-card__badge"><?= e($badge) ?></p><?php endif; ?>
  <h3 class="price-card__name"><?= e($plan['name']) ?></h3>
  <p class="price-card__tagline muted"><?= e($copy['tagline'] ?? '') ?></p>
  <?php if ($isYearSeat): $p = $plan['prices'][0]; ?>
    <p class="price-card__price"><?= e(format_money($p['amount_minor'], $p['currency'])) ?> <span><?= e(t('marketing.pricing.per_learner_year')) ?></span></p>
  <?php else: ?>
    <?php foreach ($plan['prices'] as $p): if ($p['interval'] !== 'month' || $p['interval_count'] === 1) { continue; }
        $n = $p['interval_count']; $perMonth = intdiv($p['amount_minor'], $n); ?>
      <p class="price-card__price" data-tenure="<?= $n ?>"<?= $n === 3 ? '' : ' hidden' ?>>
        <?= e(format_money($perMonth, $p['currency'])) ?> <span><?= e(t('marketing.pricing.per_month')) ?></span>
        <?php if ($n >= 3): ?><small class="price-card__billed"><?= e(t('marketing.pricing.billed', ['total' => format_money($p['amount_minor'], $p['currency']), 'n' => $n])) ?></small><?php endif; ?>
      </p>
    <?php endforeach; ?>
  <?php endif; ?>
  <?php view('partials/checklist', ['items' => $copy['features'] ?? []]); ?>
  <a class="btn <?= !empty($featured) ? 'btn--primary' : 'btn--secondary' ?> btn--block" href="<?= e($cta[0]) ?>"><?= e($cta[1]) ?></a>
</article>
