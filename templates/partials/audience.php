<?php
/**
 * EdNet audience page body (/parents, /schools, /teachers): hero with a photo and sample app cards, problem and solution,
 * what you get, why they stay (engage loop), the matching plans from the price book (price cards and the 3/6/12-month
 * toggle), the first-term journey, getting started and a link to the questions on /faq.
 * Vars: $key (parents|schools|teachers), $ctaUrl? (hero button; default: registration for the role, or the waitlist)
 * Copy: lang/en/marketing.php (<key>, audience)
 */
declare(strict_types=1);
$c = 'marketing.' . $key;
$a = 'marketing.audience';
$role = ['parents' => 'parent', 'schools' => 'school', 'teachers' => 'teacher'][$key] ?? 'parent';
$ctaUrl ??= feature_on('auth.registration') ? '/register?role=' . $role : '/contact?topic=waitlist';
$byCode = array_column(catalog_plans_safe((string) config('app.region')), null, 'code');
$plans = array_values(array_filter(array_map(fn ($code) => $byCode[$code] ?? null, t_list("$c.plans"))));
$monthly = array_filter($plans, fn ($p) => $p['code'] !== 'seat.school') !== [];
?>
<?php view('partials/ednet-tabs'); ?>
<section class="hero hero--audience hero--split hero--<?= e($key) ?>">
  <div class="container hero-split">
    <div class="hero-split__text">
      <p class="eyebrow"><?= e(t("$a.eyebrow")) ?> · <?= e(t("common.nav.$key")) ?></p>
      <h1><?= e(t("$c.title")) ?></h1>
      <p class="lead"><?= e(t("$c.lead")) ?></p>
      <div class="hero__actions">
        <a class="btn btn--primary btn--lg" href="<?= e($ctaUrl) ?>"><?= e(t("$c.cta")) ?></a>
        <a class="btn btn--secondary btn--lg" href="#plans"><?= e(t("$a.see_plans")) ?></a>
      </div>
    </div>
    <div class="hero-split__media"><?php view('partials/hero-media', ['photo' => page_photo($key, t("$c.engage.photo"), false), 'cards' => t_list("$c.engage.cards")]); ?></div>
  </div>
</section>
<section class="section"><div class="container">
  <div class="grid grid--2 audience">
    <div class="card"><h2><?= e(t("$a.problems_title")) ?></h2><?php view('partials/checklist', ['items' => t_list("$c.problems"), 'variant' => 'problem']); ?></div>
    <div class="card card--accent"><h2><?= e(t("$a.solutions_title")) ?></h2><?php view('partials/checklist', ['items' => t_list("$c.solutions")]); ?></div>
  </div>
</div></section>
<section class="section section--alt"><div class="container">
  <?php view('partials/section-head', ['title' => t("$a.features_title")]); ?>
  <?php view('partials/feature-grid', ['items' => t_list("$c.features")]); ?>
</div></section>
<?php view('partials/engage-loop', ['c' => "$c.engage"]); ?>
<section class="section" id="plans" aria-labelledby="h-plans"><div class="container">
  <div class="section-head section-head--center"><h2 id="h-plans"><?= e(t("$c.plans_title")) ?></h2><p class="lead"><?= e(t("$c.plans_note")) ?></p></div>
  <?php if ($monthly): ?>
    <div class="tenure-toggle tenure-toggle--center" data-tenure-toggle role="group" aria-label="<?= e(t('marketing.pricing.tenure.label')) ?>" hidden>
      <button type="button" data-tenure="3" aria-pressed="true"><?= e(t('marketing.pricing.tenure.three')) ?></button>
      <button type="button" data-tenure="6" aria-pressed="false"><?= e(t('marketing.pricing.tenure.six')) ?></button>
      <button type="button" data-tenure="12" aria-pressed="false"><?= e(t('marketing.pricing.tenure.twelve')) ?></button>
    </div>
  <?php endif; ?>
  <div class="price-grid price-grid--audience price-grid--n<?= count($plans) ?>">
    <?php foreach ($plans as $i => $plan) { view('partials/price-card', ['plan' => $plan, 'featured' => $i === 0]); } ?>
  </div>
  <p class="center"><a class="card__link" href="/pricing"><?= e(t('marketing.home.pricing.all')) ?> <span aria-hidden="true">→</span></a></p>
</div></section>
<?php view('partials/journey', ['c' => "$c.engage"]); ?>
<section class="section section--alt"><div class="container grid grid--2">
  <div><?php view('partials/section-head', ['title' => t("$a.steps_title")]); view('partials/steps', ['items' => t_list("$c.steps")]); ?></div>
  <div class="audience-faq"><?php view('partials/faq-link', ['topic' => $key]); ?></div>
</div></section>
