<?php
/**
 * IQSkool — Home page (/). Hero, modules, pathways, how it works, audiences, pricing preview, safety, FAQ, CTA.
 * Roles: public · Step 0.6 (docs/a0_dev.md) · Copy: lang/en/marketing.php (home)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$plans = catalog_plans_safe((string) config('app.region'));
$preview = array_values(array_filter($plans, fn ($p) => in_array($p['code'], ['plan.pro', 'bulk.family', 'seat.school'], true)));

public_page(['key' => 'home', 'title' => t('marketing.home.meta.title'), 'description' => t('marketing.home.meta.description')], function () use ($preview): void { ?>
<section class="hero">
  <div class="container">
    <p class="eyebrow"><?= e(t('marketing.home.hero.eyebrow')) ?></p>
    <h1><?= e(t('marketing.home.hero.title')) ?></h1>
    <p class="lead"><?= e(t('marketing.home.hero.subtitle')) ?></p>
    <div class="hero__actions">
      <a class="btn btn--primary btn--lg" href="/contact?topic=waitlist"><?= e(t('marketing.home.hero.primary')) ?></a>
      <a class="btn btn--secondary btn--lg" href="/pricing"><?= e(t('marketing.home.hero.secondary')) ?></a>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="modules">
  <div class="container">
    <?php view('partials/section-head', ['id' => 'modules', 'title' => t('marketing.home.modules_title'), 'intro' => t('marketing.home.modules_intro')]); ?>
    <div class="grid grid--3">
      <?php foreach (array_keys(site_modules()) as $code) { view('partials/module-card', ['code' => $code]); } ?>
    </div>
  </div>
</section>

<section class="section section--alt">
  <div class="container">
    <?php view('partials/section-head', ['title' => t('marketing.home.pathways_title')]); ?>
    <?php view('partials/feature-grid', ['items' => t_list('marketing.home.pathways')]); ?>
  </div>
</section>

<section class="section">
  <div class="container grid grid--2">
    <div>
      <?php view('partials/section-head', ['title' => t('marketing.home.how_title')]); ?>
      <?php view('partials/steps', ['items' => t_list('marketing.home.how')]); ?>
    </div>
    <div>
      <?php view('partials/section-head', ['title' => t('marketing.home.safety_title')]); ?>
      <?php view('partials/checklist', ['items' => t_list('marketing.home.safety')]); ?>
    </div>
  </div>
</section>

<section class="section section--alt">
  <div class="container">
    <?php view('partials/section-head', ['title' => t('marketing.home.audiences_title')]); ?>
    <div class="grid grid--4">
      <?php foreach (t_list('marketing.home.audiences') as $a): ?>
        <a class="card" href="<?= e($a['url']) ?>"><h3 class="card__title"><?= e($a['title']) ?></h3><p><?= e($a['text']) ?></p><span class="card__link"><?= e(t('common.actions.learn_more')) ?> →</span></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php view('partials/section-head', ['title' => t('marketing.home.pricing_title'), 'intro' => t('marketing.home.pricing_intro')]); ?>
    <?php if ($preview === []): ?>
      <?php view('partials/empty-state', ['text' => t('marketing.pricing.unavailable')]); ?>
    <?php else: ?>
      <div class="price-grid"><?php foreach ($preview as $i => $plan) { view('partials/price-card', ['plan' => $plan, 'featured' => $i === 0]); } ?></div>
    <?php endif; ?>
    <a class="btn btn--secondary" href="/pricing"><?= e(t('common.actions.see_pricing')) ?></a>
  </div>
</section>

<section class="section section--alt">
  <div class="container prose">
    <?php view('partials/section-head', ['title' => t('marketing.home.faq_title')]); ?>
    <?php view('partials/faq', ['items' => t_list('marketing.home.faq')]); ?>
  </div>
</section>

<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
