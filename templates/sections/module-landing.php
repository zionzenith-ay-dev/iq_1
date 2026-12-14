<?php
/**
 * Module landing page body (StudyMate, TechKids, ExamPrep, MindGames and its Olympiad, EdNet, Resource Hub).
 * Vars: $code (module), $copyKey (marketing.<key>), $extra (callable|null) rendered after the features,
 *       $featuresLast? (true: "What you get" comes after $extra instead — TechKids puts it after its courses).
 * Ends with the module's questions (marketing.<key>.faq, when present) and the call to action.
 */
declare(strict_types=1);
$m = site_module($code);
$k = 'marketing.' . $copyKey;
?>
<section class="hero hero--module hero--<?= e($m['color']) ?>">
  <div class="container">
    <p class="eyebrow"><span aria-hidden="true"><?= e($m['icon']) ?></span> <?php if (!empty($m['parent'])): ?><a href="<?= e(site_module($m['parent'])['url']) ?>"><?= e(t('common.modules.' . $m['parent'] . '.name')) ?></a> › <?php endif; ?><?= e(t("common.modules.$code.name")) ?> · <?= e(t('marketing.module.status', ['when' => t("$k.when")])) ?></p>
    <h1><?= e(t("$k.hero.title")) ?></h1>
    <p class="lead"><?= e(t("$k.hero.subtitle")) ?></p>
    <div class="hero__actions">
      <a class="btn btn--primary btn--lg" href="/contact?topic=waitlist"><?= e(t('marketing.module.cta')) ?></a>
      <a class="btn btn--secondary btn--lg" href="/pricing"><?= e(t('common.actions.see_pricing')) ?></a>
    </div>
  </div>
</section>
<?php $features = function () use ($k): void { ?>
<section class="section" id="what-you-get"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.module.features_title')]); ?>
  <?php view('partials/feature-grid', ['items' => t_list("$k.features")]); ?>
</div></section>
<?php };
$featuresLast = !empty($featuresLast);
if (!$featuresLast) { $features(); }
if (isset($extra) && is_callable($extra)) { $extra(); }
if ($featuresLast) { $features(); } ?>
<section class="section section--alt"><div class="container grid grid--2">
  <div><?php view('partials/section-head', ['title' => t('marketing.module.how_title')]); view('partials/steps', ['items' => t_list("$k.how")]); ?></div>
  <div>
    <?php view('partials/section-head', ['title' => t('marketing.module.outcomes_title')]); view('partials/checklist', ['items' => t_list("$k.outcomes")]); ?>
    <h3><?= e(t('marketing.module.plans_title')) ?></h3><p><?= e(t("$k.plans")) ?></p>
    <?php if (is_string(trans_raw("$k.safety"))): ?><h3><?= e(t('marketing.module.safety_title')) ?></h3><p><?= e(t("$k.safety")) ?></p><?php endif; ?>
  </div>
</div></section>
<?php if (t_list("$k.faq") !== []): ?>
<section class="section" id="faq" aria-labelledby="h-module-faq"><div class="container prose">
  <h2 id="h-module-faq"><?= e(t('marketing.module.faq_title')) ?></h2>
  <?php view('partials/faq', ['items' => t_list("$k.faq"), 'openFirst' => true]); ?>
</div></section>
<?php endif; ?>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]); ?>
