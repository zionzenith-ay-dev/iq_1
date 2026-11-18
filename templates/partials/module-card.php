<?php /** Module card. Vars: $code */ declare(strict_types=1); $m = site_modules()[$code]; ?>
<a class="card card--module card--<?= e($m['color']) ?>" href="<?= e($m['url']) ?>">
  <span class="module-dot module-dot--<?= e($m['color']) ?>" aria-hidden="true"><?= e($m['icon']) ?></span>
  <h3 class="card__title"><?= e(t("common.modules.$code.name")) ?></h3>
  <p class="card__eyebrow"><?= e(t("common.modules.$code.tagline")) ?></p>
  <p><?= e(t("common.modules.$code.description")) ?></p>
  <span class="card__link"><?= e(t('common.actions.learn_more')) ?> →</span>
</a>
