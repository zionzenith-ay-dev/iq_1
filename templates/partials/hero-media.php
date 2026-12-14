<?php
/**
 * Hero photo with floating sample cards (what a learner or educator sees in the app). The cards are labelled as a
 * sample: they show the kind of thing the app shows, not real figures. Vars: $photo (page_photo() array), $cards
 * ([['icon','label','value'], …], up to 3)
 */
declare(strict_types=1);
?>
<div class="hero-media">
  <?php view('partials/photo', $photo + ['class' => 'hero-media__photo']); ?>
  <?php foreach (array_slice($cards ?? [], 0, 3) as $i => $card): ?>
    <div class="hero-media__card hero-media__card--<?= $i + 1 ?>"><span class="hero-media__icon" aria-hidden="true"><?= icon($card['icon']) ?></span><span><small><?= e($card['label']) ?></small><strong><?= e($card['value']) ?></strong></span></div>
  <?php endforeach; ?>
  <?php if (($cards ?? []) !== []): ?><p class="hero-media__sample"><?= e(t('marketing.module.sample')) ?></p><?php endif; ?>
</div>
