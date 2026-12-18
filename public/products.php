<?php
/**
 * IQSkool — Products (/products): every product on one page (replaces the Products drop-down menu).
 * Roles: public · Copy: lang/en/marketing.php (products, and each module's features/plans)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$codes = ['studymate', 'techkids', 'examprep', 'mindgames', 'olympiad', 'ednet', 'resources'];

public_page(['key' => 'products', 'title' => t('marketing.products.meta.title'), 'description' => t('marketing.products.meta.description'), 'css' => ['home']], function () use ($codes): void { ?>
<section class="hero hero--products">
  <div class="container">
    <p class="eyebrow"><?= e(t('marketing.products.hero.eyebrow')) ?></p>
    <h1><?= e(t('marketing.products.hero.title')) ?></h1>
    <p class="lead"><?= e(t('marketing.products.hero.subtitle')) ?></p>
    <nav class="product-jump" aria-label="<?= e(t('marketing.products.jump')) ?>">
      <?php foreach ($codes as $code): $m = site_module($code); ?>
        <a class="product-jump__link" href="#<?= e($code) ?>"><span aria-hidden="true"><?= e($m['icon']) ?></span> <?= e(t("common.modules.$code.name")) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</section>
<?php foreach ($codes as $i => $code): $m = site_module($code); $name = t("common.modules.$code.name"); ?>
<section class="section product-block product-block--<?= e($m['color']) ?><?= $i % 2 ? ' section--alt' : '' ?>" id="<?= e($code) ?>" aria-labelledby="h-<?= e($code) ?>">
  <div class="container product-block__grid">
    <div class="product-block__intro">
      <span class="module-dot module-dot--<?= e($m['color']) ?>" aria-hidden="true"><?= e($m['icon']) ?></span>
      <p class="eyebrow"><?php if (!empty($m['parent'])): ?><?= e(t('marketing.products.part_of', ['name' => t('common.modules.' . $m['parent'] . '.name')])) ?> · <?php endif; ?><?= e(t('marketing.products.launch', ['when' => t("marketing.$code.when")])) ?></p>
      <h2 id="h-<?= e($code) ?>"><?= e($name) ?> <span class="product-block__tagline">— <?= e(t("common.modules.$code.tagline")) ?></span></h2>
      <p class="lead"><?= e(t("common.modules.$code.description")) ?></p>
      <?php if (is_string(trans_raw("marketing.$code.plans"))): ?><p><strong><?= e(t('marketing.products.included')) ?>:</strong> <?= e(t("marketing.$code.plans")) ?></p>
      <?php elseif (is_array(trans_raw("marketing.$code.fees"))): ?><p><strong><?= e(t("marketing.$code.fees.title")) ?>:</strong> <?= e(t("marketing.$code.fees.text")) ?> <a href="<?= e(t("marketing.$code.fees.href")) ?>"><?= e(t("marketing.$code.fees.link")) ?></a></p><?php endif; ?>
      <div class="hero__actions">
        <a class="btn btn--primary" href="<?= e($m['url']) ?>"><?= e(t('marketing.products.explore', ['name' => $name])) ?></a>
        <a class="btn btn--secondary" href="/pricing-v2"><?= e(t('common.actions.see_pricing')) ?></a>
      </div>
    </div>
    <ul class="product-block__features">
      <?php foreach (array_slice(t_list("marketing.$code.features"), 0, 6) as $f): ?>
        <li><?= icon('check') ?><span><strong><?= e($f['title']) ?></strong> <?= e($f['text']) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endforeach; ?>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
