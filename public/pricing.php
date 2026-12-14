<?php
/**
 * IQSkool — Pricing (/pricing). One row: Pro, Elite and Genius (per learner), then a group card whose mini tabs switch
 * between Family, Family Plus, Teacher Pro and School. Free is not listed here: free users start at /start.
 * Prices come from the price book (cat_prices) — never hard-coded. Tenure toggle: 3 / 6 / 12 months.
 * The mini tabs are radio buttons (CSS shows the chosen panel), so they work without JavaScript.
 * Roles: public · Step 0.6 · Spec: docs/billing.md §1
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$plans = catalog_plans_safe((string) config('app.region'));
$individual = array_values(array_filter($plans, fn ($p) => $p['kind'] === 'plan' && $p['code'] !== 'plan.free'));
$bulk = array_values(array_filter($plans, fn ($p) => $p['kind'] !== 'plan'));

public_page(['key' => 'pricing', 'title' => t('marketing.pricing.meta.title'), 'description' => t('marketing.pricing.meta.description')], function () use ($individual, $bulk): void { ?>
<section class="section"><div class="container">
  <h1><?= e(t('marketing.pricing.title')) ?></h1>
  <p class="lead"><?= e(t('marketing.pricing.intro')) ?></p>
  <?php if ($individual === [] && $bulk === []): ?>
    <?php view('partials/empty-state', ['text' => t('marketing.pricing.unavailable')]); ?>
  <?php else: ?>
    <div class="tenure-toggle" data-tenure-toggle role="group" aria-label="<?= e(t('marketing.pricing.tenure.label')) ?>" hidden>
      <button type="button" data-tenure="3" aria-pressed="true"><?= e(t('marketing.pricing.tenure.three')) ?></button>
      <button type="button" data-tenure="6" aria-pressed="false"><?= e(t('marketing.pricing.tenure.six')) ?></button>
      <button type="button" data-tenure="12" aria-pressed="false"><?= e(t('marketing.pricing.tenure.twelve')) ?></button>
    </div>
    <h2 class="visually-hidden"><?= e(t('marketing.pricing.individual')) ?> · <?= e(t('marketing.pricing.bulk')) ?></h2>
    <div class="price-grid price-grid--row">
      <?php foreach ($individual as $plan) { view('partials/price-card', ['plan' => $plan, 'featured' => $plan['code'] === 'plan.pro']); } ?>
      <?php if ($bulk !== []): ?>
      <fieldset class="plan-tabs">
        <legend class="plan-tabs__legend"><?= e(t('marketing.pricing.bulk')) ?></legend>
        <?php foreach ($bulk as $i => $plan): $v = str_replace('_', '-', substr((string) strrchr('.' . $plan['code'], '.'), 1)); ?>
          <input class="plan-tabs__input" type="radio" name="group-plan" id="group-<?= e($v) ?>" value="<?= e($v) ?>"<?= $i === 0 ? ' checked' : '' ?>>
        <?php endforeach; ?>
        <div class="plan-tabs__list">
          <?php foreach ($bulk as $plan): $v = str_replace('_', '-', substr((string) strrchr('.' . $plan['code'], '.'), 1)); ?>
            <label class="plan-tabs__tab plan-tabs__tab--<?= e($v) ?>" for="group-<?= e($v) ?>"><?= e($plan['name']) ?></label>
          <?php endforeach; ?>
        </div>
        <div class="plan-tabs__panels">
          <?php foreach ($bulk as $plan): $v = str_replace('_', '-', substr((string) strrchr('.' . $plan['code'], '.'), 1)); ?>
            <div class="plan-tabs__panel plan-tabs__panel--<?= e($v) ?>"><?php view('partials/price-card', ['plan' => $plan, 'featured' => true]); ?></div>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <?php endif; ?>
    </div>
    <p class="pricing-free"><?= icon('gift') ?> <?= e(t('marketing.pricing.free_note')) ?> <a href="/start"><?= e(t('marketing.pricing.free_link')) ?></a></p>
  <?php endif; ?>
</div></section>
<section class="section section--alt"><div class="container"><?php view('partials/faq-link', ['topic' => 'pricing']); ?></div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
