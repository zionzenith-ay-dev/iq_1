<?php
/**
 * IQSkool — Start free (/start): onboarding for free users. The limited launch offer, what the free account includes
 * (marketing.pricing.plans → plan.free), the four onboarding steps and the way up to paid plans.
 * The header's "Start free" button lands here. CTA: /register?role=parent while registration is open, else the pilot waitlist.
 * Roles: public · Copy: lang/en/marketing.php (start)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'start', 'title' => t('marketing.start.meta.title'), 'description' => t('marketing.start.meta.description')], function (): void {
    $k = 'marketing.start';
    $open = feature_on('auth.registration');
    $cta = $open ? ['/register?role=parent', t("$k.cta_open")] : ['/contact?topic=waitlist', t("$k.cta_closed")];
    $free = t_list('marketing.pricing.plans')['plan.free']['features'] ?? []; ?>
<section class="hero hero--start"><div class="container start-hero">
  <div class="start-hero__text">
    <p class="eyebrow eyebrow--pill"><?= icon('sparkle') ?> <?= e(t("$k.eyebrow")) ?></p>
    <h1><?= e(t("$k.title")) ?></h1>
    <p class="lead"><?= e(t("$k.lead")) ?></p>
    <div class="hero__actions">
      <a class="btn btn--primary btn--lg" href="<?= e($cta[0]) ?>"><?= e($cta[1]) ?></a>
      <a class="btn btn--secondary btn--lg" href="/pricing-v2"><?= e(t("$k.secondary")) ?></a>
    </div>
    <p class="start-hero__safety"><?= icon('shield') ?> <?= e(t("$k.safety")) ?></p>
  </div>
  <aside class="start-offer" aria-labelledby="h-offer">
    <p class="start-offer__label"><?= icon('gift') ?> <?= e(t("$k.offer.label")) ?></p>
    <h2 id="h-offer"><?= e(t("$k.offer.title")) ?></h2>
    <p><?= e(t("$k.offer.text")) ?></p>
    <a class="btn btn--light btn--block" href="<?= e($cta[0]) ?>"><?= e($cta[1]) ?></a>
    <p class="start-offer__small"><?= e(t("$k.offer.small")) ?></p>
  </aside>
</div></section>

<section class="section" aria-labelledby="h-steps"><div class="container">
  <div class="section-head section-head--center"><h2 id="h-steps"><?= e(t("$k.steps_title")) ?></h2></div>
  <ol class="start-steps">
    <?php foreach (t_list("$k.steps") as $i => $s): ?><li><span class="start-steps__n" aria-hidden="true"><?= $i + 1 ?></span><h3><?= e($s['title']) ?></h3><p><?= e($s['text']) ?></p></li><?php endforeach; ?>
  </ol>
</div></section>

<section class="section section--alt"><div class="container grid grid--2">
  <div><h2><?= e(t("$k.free_title")) ?></h2><?php view('partials/checklist', ['items' => $free]); ?></div>
  <div class="start-upgrade">
    <h2><?= e(t("$k.upgrade_title")) ?></h2>
    <p class="lead"><?= e(t("$k.upgrade_text")) ?></p>
    <a class="btn btn--secondary" href="/pricing-v2"><?= e(t("$k.secondary")) ?></a>
  </div>
</div></section>
<?php });
