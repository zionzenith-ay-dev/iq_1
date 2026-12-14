<?php
/**
 * IQSkool — Platform roadmap (/roadmap): the platforms that follow StudyMate and TechKids (EdNet, Olympiad, MindGames,
 * Resource Hub, ExamPrep), each with its launch date and a link to its product section, and a waitlist card. Moved
 * here from the home page; linked from the footer and the home hero ("See what's next").
 * Roles: public · Copy: lang/en/marketing.php (roadmap) · Styles: assets/css/home.css
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'roadmap', 'title' => t('marketing.roadmap.meta.title'), 'description' => t('marketing.roadmap.meta.description'), 'css' => ['home']], function (): void {
    $k = 'marketing.roadmap'; ?>
<section class="section section--alt" id="whats-next" aria-labelledby="h-next">
  <div class="container">
    <div class="section-head section-head--center">
      <p class="home-pill home-pill--dark"><?= icon('layers') ?><?= e(t("$k.eyebrow")) ?></p>
      <h1 id="h-next"><?= e(t("$k.title")) ?></h1>
      <p class="lead"><?= e(t("$k.lead")) ?></p>
    </div>
    <ul class="next-grid">
      <?php foreach (t_list("$k.items") as $item): $m = site_module($item['code']); $name = t('common.modules.' . $item['code'] . '.name'); ?>
        <li class="next-card" id="<?= e($item['code']) ?>">
          <span class="next-card__ribbon" aria-hidden="true"><?= e(t("$k.ribbon")) ?></span>
          <span class="next-card__dot" aria-hidden="true"><?= e($m['icon']) ?></span>
          <h2><?= e($name) ?></h2>
          <p><?= e($item['text']) ?></p>
          <p class="next-card__when"><?= e(t("$k.when", ['when' => t('marketing.' . $item['code'] . '.when')])) ?> · <a href="/products#<?= e($item['code']) ?>"><?= e(t("$k.learn")) ?><span class="visually-hidden">: <?= e($name) ?></span></a></p>
        </li>
      <?php endforeach; ?>
      <li class="next-card next-card--waitlist">
        <span class="next-card__icon" aria-hidden="true"><?= icon('bell') ?></span>
        <h2><?= e(t("$k.waitlist_title")) ?></h2>
        <p><?= e(t("$k.waitlist_text")) ?></p>
        <a class="btn btn--gradient btn--sm" href="/contact?topic=waitlist"><?= e(t("$k.waitlist_cta")) ?></a>
      </li>
    </ul>
  </div>
</section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
