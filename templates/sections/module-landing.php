<?php
/**
 * Module landing page body (StudyMate, TechKids, ExamPrep, MindGames and its Olympiad, EdNet, Resource Hub).
 * With marketing.<key>.engage (StudyMate, MindGames, Resource Hub, EdNet) the hero gets a photo with sample app cards,
 * and the page gains "why they come back" (after the features) and the first-term journey (before how it works).
 * Vars: $code (module), $copyKey (marketing.<key>), $extra (callable|null) rendered after the features,
 *       $featuresLast? (true: "What you get" comes after $extra instead — TechKids puts it after its courses),
 *       $endAfterExtra? (true: the page ends with $extra — the Resource Hub stops after its loop and sample resources),
 *       $replaceFeatures? (callable: rendered where "What you get" would be, instead of it — StudyMate's class categories).
 * Ends with a link to the module's questions on /faq (when marketing.<key>.faq exists) and the call to action.
 */
declare(strict_types=1);
$m = site_module($code);
$k = 'marketing.' . $copyKey;
?>
<?php $engage = is_array(trans_raw("$k.engage")) ? "$k.engage" : null; ?>
<?php if ($code === 'ednet') { view('partials/ednet-tabs'); } ?>
<section class="hero hero--module hero--<?= e($m['color']) ?><?= $engage ? ' hero--split' : '' ?>">
  <div class="container<?= $engage ? ' hero-split' : '' ?>">
    <div class="hero-split__text">
      <p class="eyebrow"><span aria-hidden="true"><?= e($m['icon']) ?></span> <?php if (!empty($m['parent'])): ?><a href="<?= e(site_module($m['parent'])['url']) ?>"><?= e(t('common.modules.' . $m['parent'] . '.name')) ?></a> › <?php endif; ?><?= e(t("common.modules.$code.name")) ?> · <?= e(t('marketing.module.status', ['when' => t("$k.when")])) ?></p>
      <h1><?= e(t("$k.hero.title")) ?></h1>
      <p class="lead"><?= e(t("$k.hero.subtitle")) ?></p>
      <div class="hero__actions">
        <a class="btn btn--primary btn--lg" href="/contact?topic=waitlist"><?= e(t('marketing.module.cta')) ?></a>
        <a class="btn btn--secondary btn--lg" href="/pricing"><?= e(t('common.actions.see_pricing')) ?></a>
      </div>
    </div>
    <?php if ($engage): ?><div class="hero-split__media"><?php view('partials/hero-media', ['photo' => page_photo($copyKey, t("$engage.photo"), false), 'cards' => t_list("$engage.cards")]); ?></div><?php endif; ?>
  </div>
</section>
<?php $features = isset($replaceFeatures) && is_callable($replaceFeatures) ? $replaceFeatures : function () use ($k): void { ?>
<section class="section" id="what-you-get"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.module.features_title')]); ?>
  <?php view('partials/feature-grid', ['items' => t_list("$k.features")]); ?>
</div></section>
<?php };
$featuresLast = !empty($featuresLast);
if (!$featuresLast) { $features(); }
if ($engage) { view('partials/engage-loop', ['c' => $engage]); }
if (isset($extra) && is_callable($extra)) { $extra(); }
if ($featuresLast) { $features(); }
if (!empty($endAfterExtra)) { return; }
if ($engage) { view('partials/journey', ['c' => $engage]); } ?>
<section class="section section--alt"><div class="container grid grid--2">
  <div><?php view('partials/section-head', ['title' => t('marketing.module.how_title')]); view('partials/steps', ['items' => t_list("$k.how")]); ?></div>
  <div>
    <?php view('partials/section-head', ['title' => t('marketing.module.outcomes_title')]); view('partials/checklist', ['items' => t_list("$k.outcomes")]); ?>
    <?php if (is_string(trans_raw("$k.plans"))): ?><h3><?= e(t('marketing.module.plans_title')) ?></h3><p><?= e(t("$k.plans")) ?></p>
    <?php elseif (is_array(trans_raw("$k.fees"))): ?><h3><?= e(t("$k.fees.title")) ?></h3><p><?= e(t("$k.fees.text")) ?> <a href="<?= e(t("$k.fees.href")) ?>"><?= e(t("$k.fees.link")) ?></a></p><?php endif; ?>
    <?php if (is_string(trans_raw("$k.safety"))): ?><h3><?= e(t('marketing.module.safety_title')) ?></h3><p><?= e(t("$k.safety")) ?></p><?php endif; ?>
  </div>
</div></section>
<?php if (t_list("$k.faq") !== []): ?>
<section class="section section--tight"><div class="container"><?php view('partials/faq-link', ['topic' => $copyKey]); ?></div></section>
<?php endif; ?>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]); ?>
