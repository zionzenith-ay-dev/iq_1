<?php
/**
 * Navigation links (rendered in the desktop bar and in the phone menu). Vars: $ctaUrl, $ctaLabel
 * Home icon · Products (one page: /products) · TechKids · Resource Hub · Pricing · audiences · search icon · sign-in.
 */
declare(strict_types=1);
$here = current_path();
$cur = fn (string $href): string => ($here === $href || ($href !== '/' && str_starts_with($here, $href . '/'))) ? ' aria-current="page"' : '';
?>
<a class="site-nav__icon" href="/"<?= $cur('/') ?> title="<?= e(t('common.nav.home')) ?>"><?= icon('home') ?><span class="visually-hidden"><?= e(t('common.nav.home')) ?></span></a>
<?php foreach (['/products' => 'products', '/techkids' => 'techkids', '/resource-hub' => 'resources', '/pricing' => 'pricing', '/parents' => 'parents', '/schools' => 'schools', '/teachers' => 'teachers'] as $href => $key): ?>
  <a<?= $key === 'techkids' ? ' class="site-nav__pill"' : '' ?> href="<?= e($href) ?>"<?= $cur($href) ?>><?= e(t("common.nav.$key")) ?></a>
<?php endforeach; ?>
<a class="site-nav__icon" href="/search"<?= $cur('/search') ?> title="<?= e(t('common.nav.search')) ?>"><?= icon('search') ?><span class="visually-hidden"><?= e(t('common.nav.search')) ?></span></a>
<?php if (current_user() !== null): ?>
  <a class="btn btn--primary site-nav__cta" href="<?= e(auth_home_path()) ?>"><?= e(t('common.nav.dashboard')) ?></a>
<?php else: ?>
  <a href="/login"<?= $cur('/login') ?>><?= e(t('common.nav.login')) ?></a>
  <a class="btn btn--primary site-nav__cta" href="<?= e($ctaUrl) ?>"><?= e($ctaLabel) ?></a>
<?php endif; ?>
