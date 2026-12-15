<?php
/**
 * IQSkool — public page header: <head>, skip link, top navigation (home icon, StudyMate, MindGames, TechKids,
 * Resources, EdNet, Pricing), the light/dark theme switch, the Q-fit Academy belt icon and the floating social bar
 * (social links, then search, then the cart).
 * Variables: $page = ['title', 'description', 'key', 'canonical'?, 'noindex'?]
 */
declare(strict_types=1);

$page ??= [];
$ctaUrl = '/start';                       // "Start free" always opens the free onboarding page
$ctaLabel = t('common.nav.start');
?><!doctype html>
<html lang="en"<?= theme_attr() ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page['title'] ?? t('common.brand')) ?></title>
  <meta name="description" content="<?= e($page['description'] ?? t('common.tagline')) ?>">
  <link rel="canonical" href="<?= e($page['canonical'] ?? url(current_path() . (is_string($_GET['slug'] ?? null) && $_GET['slug'] !== '' ? '?slug=' . rawurlencode($_GET['slug']) : ''))) ?>"><?php /* ?slug= names the course, exam, article or event, so it stays in the canonical URL */ ?>
  <?php if (!empty($page['noindex'])): ?><meta name="robots" content="noindex"><?php endif; ?>
  <meta property="og:title" content="<?= e($page['title'] ?? t('common.brand')) ?>">
  <meta property="og:description" content="<?= e($page['description'] ?? t('common.tagline')) ?>">
  <meta property="og:type" content="website">
  <meta name="theme-color" content="#EE22E7">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/marketing.css')) ?>">
  <?php foreach ((array) ($page['css'] ?? []) as $extraCss): ?><link rel="stylesheet" href="<?= e(asset('css/' . basename((string) $extraCss) . '.css')) ?>">
  <?php endforeach; ?><link rel="stylesheet" href="<?= e(asset('css/print.css')) ?>" media="print">
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
  <script src="<?= e(asset('js/theme.js')) ?>" defer></script>
  <script src="<?= e(asset('js/forms.js')) ?>" defer></script>
  <script src="<?= e(asset('js/currency.js')) ?>" defer></script>
  <?php if (count(announcements_live()) > 1): ?><script src="<?= e(asset('js/announcements.js')) ?>" defer></script><?php endif; ?>
  <?php foreach ((array) ($page['js'] ?? []) as $extraJs): ?><script src="<?= e(asset('js/' . basename((string) $extraJs) . '.js')) ?>" defer></script>
  <?php endforeach; ?>
</head>
<body class="page-<?= e($page['key'] ?? 'default') ?>" data-currency-rates="<?= e(currency_rates_json()) ?>">
<a class="skip-link" href="#main"><?= e(t('common.skip_to_content')) ?></a>
<?php view('partials/announcement-bar', ['items' => announcements_live()]); ?>
<header class="site-header">
  <div class="container site-header__inner">
    <a class="brand" href="/" aria-label="<?= e(t('common.brand')) ?> home">
      <span class="brand__mark" aria-hidden="true"><?= icon('brain') ?></span><span class="brand__name"><?= e(t('common.brand')) ?></span>
    </a>
    <nav class="site-nav site-nav--desktop" aria-label="<?= e(t('common.nav.label')) ?>">
      <?php view('partials/nav-links', ['ctaUrl' => $ctaUrl, 'ctaLabel' => $ctaLabel]); ?>
    </nav>
    <?php view('partials/theme-toggle', ['class' => 'site-header__theme']); ?>
    <a class="qfit-link" href="/q-fit-academy" title="<?= e(t('common.nav.qfit')) ?>" aria-label="<?= e(t('common.nav.qfit')) ?>"<?= current_path() === '/q-fit-academy' ? ' aria-current="page"' : '' ?>><?= icon('belt') ?><span class="qfit-link__dot" aria-hidden="true"></span></a>
    <details class="nav-toggle">
      <summary class="btn btn--ghost nav-toggle__button"><?= e(t('common.nav.menu')) ?></summary>
      <nav class="site-nav site-nav--mobile" aria-label="<?= e(t('common.nav.label')) ?> (<?= e(t('common.nav.menu')) ?>)">
        <?php view('partials/nav-links', ['ctaUrl' => $ctaUrl, 'ctaLabel' => $ctaLabel]); ?>
      </nav>
    </details>
  </div>
</header>
<?php view('partials/social-bar'); ?>
<main id="main" tabindex="-1">
<?php if (($__flash = flash_take()) !== []): ?><div class="container"><?php view('partials/toast', ['messages' => $__flash]); ?></div><?php endif; ?>
