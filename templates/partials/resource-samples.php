<?php
/**
 * Resource Hub sample resources: eBooks, eWorkbooks, ed-tools and software, each from IQSkool or a partner (affiliate).
 * Copy: marketing.resources.samples. Labelled as samples (pre-launch). Partner cards show no shop link: those links
 * are only ever shown to signed-in adults on item pages, so children never see them.
 */
declare(strict_types=1);
$s = 'marketing.resources.samples';
$groups = (array) trans_raw("$s.groups");
?>
<section class="section section--alt" id="samples" aria-labelledby="h-samples"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-samples"><?= e(t("$s.title")) ?></h2>
    <p class="lead"><?= e(t("$s.lead")) ?></p>
    <p class="sample-note"><?= icon('info') ?> <?= e(t("$s.note")) ?></p>
  </div>
  <nav class="faq-topics resource-jump" aria-label="<?= e(t("$s.jump")) ?>"><ul>
    <?php foreach ($groups as $g => $group): ?><li><a href="#res-<?= e($g) ?>"><?= icon($group['icon']) ?> <?= e($group['title']) ?></a></li><?php endforeach; ?>
  </ul></nav>
  <?php foreach ($groups as $g => $group): ?>
  <div class="res-group" id="res-<?= e($g) ?>">
    <h3 class="res-group__title"><span class="res-group__icon"><?= icon($group['icon']) ?></span> <?= e($group['title']) ?></h3>
    <ul class="res-grid">
      <?php foreach ($group['items'] as $item): $own = $item['source'] === 'own'; ?>
      <li class="res-card res-card--<?= e($g) ?>">
        <div class="res-card__cover" aria-hidden="true"><?= icon($group['icon']) ?></div>
        <div class="res-card__body">
          <span class="badge badge--<?= $own ? 'own' : 'affiliate' ?>"><?= e(t('marketing.resources.' . ($own ? 'own' : 'affiliate'))) ?></span>
          <h4 class="res-card__title"><?= e($item['title']) ?></h4>
          <p><?= e($item['text']) ?></p>
          <p class="res-card__meta"><?= e($item['meta']) ?></p>
          <?php if (!$own): ?><p class="res-card__partner"><?= icon('lock') ?> <?= e(t("$s.partner_note")) ?></p><?php endif; ?>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endforeach; ?>
  <p class="disclosure"><?= e(t('marketing.resources.disclosure')) ?></p>
  <p class="res-cta"><a class="btn btn--primary btn--lg" href="/contact?topic=waitlist"><?= e(t("$s.cta")) ?></a></p>
</div></section>
