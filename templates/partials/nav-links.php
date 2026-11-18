<?php /** Navigation links (rendered in the desktop bar and in the phone menu). Vars: $ctaUrl, $ctaLabel, $suffix */ declare(strict_types=1); ?>
<details class="site-nav__products">
  <summary><?= e(t('common.nav.products')) ?></summary>
  <ul class="products-menu">
    <?php foreach (site_modules() as $code => $m): ?>
      <li><a href="<?= e($m['url']) ?>" class="products-menu__item">
        <span class="module-dot module-dot--<?= e($m['color']) ?>" aria-hidden="true"><?= e($m['icon']) ?></span>
        <span><strong><?= e(t("common.modules.$code.name")) ?></strong><small><?= e(t("common.modules.$code.tagline")) ?></small></span>
      </a></li>
    <?php endforeach; ?>
  </ul>
</details>
<?php foreach (['/pricing' => 'pricing', '/parents' => 'parents', '/schools' => 'schools', '/teachers' => 'teachers', '/search' => 'search'] as $href => $key): ?>
  <a href="<?= e($href) ?>"<?= current_path() === $href ? ' aria-current="page"' : '' ?>><?= e(t("common.nav.$key")) ?></a>
<?php endforeach; ?>
<a class="btn btn--primary site-nav__cta" href="<?= e($ctaUrl) ?>"><?= e($ctaLabel) ?></a>
