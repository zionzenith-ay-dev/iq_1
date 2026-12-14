<?php
/**
 * IQSkool — Q-fit Academy (/q-fit-academy): a new feature, coming soon. Daily brain workouts, movement breaks and study
 * habits; what it will include, how it will work, who it is for, questions and the waitlist. Linked from the footer's
 * "New Features" column.
 * Roles: public · Copy: lang/en/marketing.php (qfit)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'qfit', 'title' => t('marketing.qfit.meta.title'), 'description' => t('marketing.qfit.meta.description')], function (): void {
    $k = 'marketing.qfit'; ?>
<section class="hero hero--audience hero--qfit">
  <div class="container">
    <p class="eyebrow"><?= e(t("$k.eyebrow")) ?></p>
    <h1><?= e(t("$k.title")) ?></h1>
    <p class="lead"><?= e(t("$k.lead")) ?></p>
    <div class="hero__actions">
      <a class="btn btn--primary btn--lg" href="/contact?topic=waitlist"><?= e(t("$k.cta")) ?></a>
      <a class="btn btn--secondary btn--lg" href="/mindgames"><?= e(t("$k.secondary")) ?></a>
    </div>
  </div>
</section>
<section class="section" id="features" aria-labelledby="h-qfit-features"><div class="container">
  <div class="section-head section-head--center"><h2 id="h-qfit-features"><?= e(t("$k.features_title")) ?></h2></div>
  <?php view('partials/feature-grid', ['items' => t_list("$k.features")]); ?>
</div></section>
<section class="section section--alt"><div class="container qfit-for">
  <div><h2><?= e(t("$k.how_title")) ?></h2><?php view('partials/steps', ['items' => t_list("$k.how")]); ?></div>
  <div><h2><?= e(t("$k.for_title")) ?></h2><?php view('partials/checklist', ['items' => t_list("$k.for")]); ?></div>
</div></section>
<section class="section" id="faq" aria-labelledby="h-qfit-faq"><div class="container prose">
  <h2 id="h-qfit-faq"><?= e(t('marketing.module.faq_title')) ?></h2>
  <?php view('partials/faq', ['items' => t_list("$k.faq"), 'openFirst' => true]); ?>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
