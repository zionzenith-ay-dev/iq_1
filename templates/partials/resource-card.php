<?php /** Resource Hub item card. Vars: $item */ declare(strict_types=1); ?>
<a class="card card--resource" href="/resource-hub/item?slug=<?= e(rawurlencode($item['slug'])) ?>">
  <span class="badge badge--<?= $item['ownership'] === 'own' ? 'own' : 'affiliate' ?>"><?= e(t('marketing.resources.' . $item['ownership'])) ?></span>
  <?php if ($item['status'] === 'coming_soon'): ?><span class="badge badge--muted"><?= e(t('marketing.resources.coming_soon')) ?></span><?php endif; ?>
  <h3 class="card__title"><?= e($item['title']) ?></h3>
  <p><?= e($item['summary']) ?></p>
  <p class="card__meta muted"><?= e($item['category_name']) ?> · <?= e(t('common.ages', ['min' => $item['min_age'], 'max' => $item['max_age']])) ?></p>
</a>
