<?php
/**
 * Navigation links (rendered in the desktop bar and in the phone menu). Vars: $ctaUrl, $ctaLabel
 * Classic layout: home icon · StudyMate · MindGames · TechKids · Resources · Pricing | EdNet · search icon · Log in ·
 * Start Free. EdNet is a plain link: its pages (Main EdTech, Parents, Schools, Teachers) switch with partials/ednet-tabs.
 * The product overview (/products) lives in the footer.
 */
declare(strict_types=1);
$here = current_path();
$isHere = fn (string $href): bool => $here === $href || ($href !== '/' && str_starts_with($here, $href . '/'));
$cur = fn (string $href): string => $isHere($href) ? ' aria-current="page"' : '';
$inLab = in_array($here, ['/ednet', '/parents', '/schools', '/teachers'], true);   // EdNet's own tabs switch between these
?>
<a class="site-nav__icon site-nav__icon--home" href="/"<?= $cur('/') ?> title="<?= e(t('common.nav.home')) ?>"><?= icon('home') ?><span class="visually-hidden"><?= e(t('common.nav.home')) ?></span></a>
<?php foreach (['/studymate' => 'studymate', '/mindgames' => 'mindgames', '/techkids' => 'techkids', '/resource-hub' => 'resources', '/pricing' => 'pricing'] as $href => $key): ?>
  <a class="site-nav__link" href="<?= e($href) ?>"<?= $cur($href) ?>><?= e(t("common.nav.$key")) ?></a>
<?php endforeach; ?>
<span class="site-nav__sep" aria-hidden="true"></span>
<a class="site-nav__link<?= $inLab ? ' is-current' : '' ?>" href="/ednet"<?= $inLab ? ' aria-current="' . ($here === '/ednet' ? 'page' : 'true') . '"' : '' ?>><?= e(t('common.nav.ednet_lab')) ?></a>
<a class="site-nav__icon" href="/search"<?= $cur('/search') ?> title="<?= e(t('common.nav.search')) ?>"><?= icon('search') ?><span class="visually-hidden"><?= e(t('common.nav.search')) ?></span></a>
<?php if (current_user() !== null): ?>
  <a class="btn btn--primary site-nav__cta" href="<?= e(auth_home_path()) ?>"><?= e(t('common.nav.dashboard')) ?></a>
<?php else: ?>
  <a class="site-nav__login" href="/login"<?= $cur('/login') ?>><?= e(t('common.nav.login')) ?></a>
  <a class="btn btn--primary site-nav__cta" href="<?= e($ctaUrl) ?>"><?= e($ctaLabel) ?></a>
<?php endif; ?>
