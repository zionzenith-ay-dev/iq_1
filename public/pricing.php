<?php
/**
 * IQSkool — Pricing (/pricing). Individual plans (Pro, Elite, Genius per learner) and bulk plans (Family, Family Plus,
 * Teacher Pro, School) read from the price book (cat_prices) — never hard-coded. Tenure toggle: monthly / 6 / 12 months.
 * Roles: public · Step 0.6 · Spec: docs/billing.md §1
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$plans = catalog_plans_safe((string) config('app.region'));
$individual = array_values(array_filter($plans, fn ($p) => $p['kind'] === 'plan'));
$bulk = array_values(array_filter($plans, fn ($p) => $p['kind'] !== 'plan'));

public_page(['key' => 'pricing', 'title' => t('marketing.pricing.meta.title'), 'description' => t('marketing.pricing.meta.description')], function () use ($individual, $bulk): void { ?>
<section class="section"><div class="container">
  <h1><?= e(t('marketing.pricing.title')) ?></h1>
  <p class="lead"><?= e(t('marketing.pricing.intro')) ?></p>
  <?php if ($individual === [] && $bulk === []): ?>
    <?php view('partials/empty-state', ['text' => t('marketing.pricing.unavailable')]); ?>
  <?php else: ?>
    <div class="tenure-toggle" data-tenure-toggle role="group" aria-label="<?= e(t('marketing.pricing.tenure.label')) ?>" hidden>
      <button type="button" data-tenure="1" aria-pressed="true"><?= e(t('marketing.pricing.tenure.month')) ?></button>
      <button type="button" data-tenure="6" aria-pressed="false"><?= e(t('marketing.pricing.tenure.six')) ?></button>
      <button type="button" data-tenure="12" aria-pressed="false"><?= e(t('marketing.pricing.tenure.twelve')) ?></button>
    </div>
    <h2><?= e(t('marketing.pricing.individual')) ?></h2>
    <div class="price-grid"><?php foreach ($individual as $plan) { view('partials/price-card', ['plan' => $plan, 'featured' => $plan['code'] === 'plan.pro']); } ?></div>
    <h2><?= e(t('marketing.pricing.bulk')) ?></h2>
    <div class="price-grid"><?php foreach ($bulk as $plan) { view('partials/price-card', ['plan' => $plan, 'featured' => $plan['code'] === 'bulk.family']); } ?></div>
  <?php endif; ?>
</div></section>
<section class="section section--alt"><div class="container prose">
  <?php view('partials/section-head', ['title' => t('marketing.module.faq_title')]); view('partials/faq', ['items' => t_list('marketing.pricing.faq')]); ?>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
