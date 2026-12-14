<?php
/**
 * Navigation links (rendered in the desktop bar and in the phone menu). Vars: $ctaUrl, $ctaLabel
 * Classic layout: home icon · StudyMate · TechKids · MindGames · Resources · Pricing | EdNet Lab ▾ (Parents, Schools,
 * Teachers) · search icon · Log in · Start free. The product overview (/products) lives in the footer.
 * The EdNet Lab menu is a <details> (works without JavaScript); app.js closes it on Escape or an outside click.
 */
declare(strict_types=1);
$here = current_path();
$isHere = fn (string $href): bool => $here === $href || ($href !== '/' && str_starts_with($here, $href . '/'));
$cur = fn (string $href): string => $isHere($href) ? ' aria-current="page"' : '';
$lab = ['/parents' => ['parents', 'heart'], '/schools' => ['schools', 'building'], '/teachers' => ['teachers', 'briefcase']];
$inLab = array_filter(array_keys($lab), $isHere) !== [];
?>
<a class="site-nav__icon" href="/"<?= $cur('/') ?> title="<?= e(t('common.nav.home')) ?>"><?= icon('home') ?><span class="visually-hidden"><?= e(t('common.nav.home')) ?></span></a>
<?php foreach (['/studymate' => 'studymate', '/techkids' => 'techkids', '/mindgames' => 'mindgames', '/resource-hub' => 'resources', '/pricing' => 'pricing'] as $href => $key): ?>
  <a class="site-nav__link" href="<?= e($href) ?>"<?= $cur($href) ?>><?= e(t("common.nav.$key")) ?></a>
<?php endforeach; ?>
<span class="site-nav__sep" aria-hidden="true"></span>
<details class="nav-menu" data-nav-menu>
  <summary class="site-nav__link nav-menu__toggle<?= $inLab ? ' is-current' : '' ?>"><?= e(t('common.nav.ednet_lab')) ?><?= icon('chevron') ?></summary>
  <div class="nav-menu__panel">
    <p class="nav-menu__intro"><?= e(t('common.nav.ednet_lab_intro')) ?></p>
    <?php foreach ($lab as $href => [$key, $ico]): ?>
      <a class="nav-menu__item" href="<?= e($href) ?>"<?= $cur($href) ?>>
        <span class="nav-menu__icon nav-menu__icon--<?= e($key) ?>" aria-hidden="true"><?= icon($ico) ?></span>
        <span class="nav-menu__text"><strong><?= e(t("common.nav.$key")) ?></strong><small><?= e(t("common.nav.{$key}_text")) ?></small></span>
      </a>
    <?php endforeach; ?>
    <a class="nav-menu__more" href="/ednet"<?= $cur('/ednet') ?>><?= e(t('common.nav.ednet_more')) ?> <span aria-hidden="true">→</span></a>
  </div>
</details>
<a class="site-nav__icon" href="/search"<?= $cur('/search') ?> title="<?= e(t('common.nav.search')) ?>"><?= icon('search') ?><span class="visually-hidden"><?= e(t('common.nav.search')) ?></span></a>
<?php if (current_user() !== null): ?>
  <a class="btn btn--primary site-nav__cta" href="<?= e(auth_home_path()) ?>"><?= e(t('common.nav.dashboard')) ?></a>
<?php else: ?>
  <a class="site-nav__login" href="/login"<?= $cur('/login') ?>><?= e(t('common.nav.login')) ?></a>
  <a class="btn btn--primary site-nav__cta" href="<?= e($ctaUrl) ?>"><?= e($ctaLabel) ?></a>
<?php endif; ?>
