<?php
/**
 * Navigation links (rendered in the desktop bar and in the phone menu). Vars: $ctaUrl, $ctaLabel
 * Classic layout: home icon · StudyMate · MindGames · TechKids · Resources · EdNet · Pricing | Log in · Start Free.
 * EdNet is one page whose tabs switch Main EdTech, Parents, Schools and Teachers. Search lives at the end of the floating
 * social bar (partials/social-bar); the phone menu, where that bar is hidden, keeps a Search link. The product overview (/products) lives in the footer.
 */
declare(strict_types=1);
$here = current_path();
$isHere = fn (string $href): bool => $here === $href || ($href !== '/' && str_starts_with($here, $href . '/'));
$cur = fn (string $href): string => $isHere($href) ? ' aria-current="page"' : '';
?>
<a class="site-nav__icon site-nav__icon--home" href="/"<?= $cur('/') ?> title="<?= e(t('common.nav.home')) ?>"><?= icon('home') ?><span class="visually-hidden"><?= e(t('common.nav.home')) ?></span></a>
<?php foreach (['/studymate' => 'studymate', '/mindgames' => 'mindgames', '/techkids' => 'techkids', '/resource-hub' => 'resources'] as $href => $key): ?>
  <a class="site-nav__link" href="<?= e($href) ?>"<?= $cur($href) ?>><?= e(t("common.nav.$key")) ?></a>
<?php endforeach; ?>
<a class="site-nav__link" href="/ednet"<?= $cur('/ednet') ?>><?= e(t('common.nav.ednet_lab')) ?></a>
<a class="site-nav__link" href="/pricing"<?= $cur('/pricing') ?>><?= e(t('common.nav.pricing')) ?></a>
<a class="site-nav__link site-nav__link--search" href="/search"<?= $cur('/search') ?>><?= icon('search') ?> <?= e(t('common.nav.search')) ?></a>
<span class="site-nav__sep" aria-hidden="true"></span>
<?php if (current_user() !== null): ?>
  <a class="btn btn--primary site-nav__cta" href="<?= e(auth_home_path()) ?>"><?= e(t('common.nav.dashboard')) ?></a>
<?php else: ?>
  <a class="site-nav__login" href="/login"<?= $cur('/login') ?>><?= e(t('common.nav.login')) ?></a>
  <a class="btn btn--primary site-nav__cta" href="<?= e($ctaUrl) ?>"><?= e($ctaLabel) ?></a>
<?php endif; ?>
