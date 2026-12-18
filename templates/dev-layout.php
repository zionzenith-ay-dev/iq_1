<?php
/**
 * IQSkool — developer dashboard layout (/dev and its pages): the dashboard sidebar shell with the developer menu —
 * Overview, Demo sign-in, Environment and commands, the user guides from docs/ (grouped), and tools (API reference,
 * component gallery, status). Before the developer key is entered only the unlock form shows, with no menu.
 * Vars: $page (title, current), $body (callable). Uses dashboard.css; works without JavaScript.
 */
declare(strict_types=1);
$current = (string) ($page['current'] ?? '/dev');
$ok = dev_access_ok();
$link = static function (string $href, string $label, string $ico) use ($current): string {
    $on = $current === $href;
    return '<li><a class="sidebar__link' . ($on ? ' is-active' : '') . '" href="' . e($href) . '"' . ($on ? ' aria-current="page"' : '') . '>' . icon($ico) . '<span>' . e($label) . '</span></a></li>';
};
$groups = [];
foreach (dev_guides() as $slug => $g) {
    $groups[$g['group']][$slug] = $g['title'];
}
?><!doctype html>
<html lang="en"<?= theme_attr() ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php $__t = (string) ($page['title'] ?? t('dev.dashboard')); ?><title><?= e(($__t === t('dev.dashboard') ? $__t : $__t . ' · ' . t('dev.dashboard')) . ' | IQSkool') ?></title>
  <meta name="description" content="<?= e(t('dev.lead')) ?>">
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#DB2E9A">
  <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <script src="<?= e(asset('js/dashboard.js')) ?>" defer></script>
  <script src="<?= e(asset('js/theme.js')) ?>" defer></script>
</head>
<body class="dash dash--dev">
<a class="skip-link" href="#main"><?= e(t('common.skip_to_content')) ?></a>
<div class="dash__shell">
  <?php if ($ok): ?>
  <details class="dash__nav-toggle" data-dash-nav>
    <summary class="dash__nav-button"><?= icon('menu') ?><span><?= e(t('dev.menu')) ?></span></summary>
    <aside class="sidebar" aria-label="<?= e(t('dev.sidebar')) ?>">
      <div class="sidebar__brand">
        <a class="brand" href="/dev"><span class="brand__mark" aria-hidden="true">IQ</span><span class="brand__name">IQSkool</span></a>
        <span class="sidebar__role-pill"><?= e(t('dev.link')) ?></span>
      </div>
      <nav class="sidebar__nav" aria-label="<?= e(t('dev.sidebar')) ?>">
        <p class="sidebar__section" id="dev-nav-main"><?= e(t('dev.dashboard')) ?></p>
        <ul aria-labelledby="dev-nav-main">
          <?= $link('/dev', t('dev.nav.overview'), 'grid') ?>
          <?= $link('/dev/login', t('dev.nav.login'), 'users') ?>
          <?= $link('/dev/environment', t('dev.nav.environment'), 'terminal') ?>
        </ul>
        <?php foreach ($groups as $gi => $items): $gid = 'dev-nav-g' . md5($gi); ?>
          <p class="sidebar__section" id="<?= e($gid) ?>"><?= e(t('dev.nav.guides')) ?> · <?= e($gi) ?></p>
          <ul aria-labelledby="<?= e($gid) ?>">
            <?php foreach ($items as $slug => $title): ?><?= $link('/dev/guides?doc=' . $slug, $title, 'book') ?><?php endforeach; ?>
          </ul>
        <?php endforeach; ?>
        <p class="sidebar__section" id="dev-nav-tools"><?= e(t('dev.nav.tools')) ?></p>
        <ul aria-labelledby="dev-nav-tools">
          <?= $link('/developers', t('dev.nav.api'), 'code') ?>
          <?= $link('/admin/ui', t('dev.nav.gallery'), 'palette') ?>
          <?= $link('/status', t('dev.nav.status'), 'activity') ?>
          <?= $link('/changelog', t('dev.nav.whats_new'), 'sparkle') ?>
          <?= $link('/resource-hub', t('dev.nav.resources'), 'book') ?>
          <?= $link('/', t('dev.nav.site'), 'home') ?>
        </ul>
      </nav>
      <?php if (dev_access_required()): ?>
        <form class="sidebar__lock" method="post" action="/dev"><?= csrf_field() ?><input type="hidden" name="action" value="lock"><button class="btn btn--ghost btn--sm btn--block" type="submit"><?= icon('lock') ?> <?= e(t('dev.lock')) ?></button></form>
      <?php endif; ?>
    </aside>
  </details>
  <?php endif; ?>
  <div class="dash__main">
    <main id="main" class="dash__content dev-content" tabindex="-1">
      <?php view('partials/toast', ['messages' => flash_take()]); ?>
      <p class="alert alert--warning" role="status"><?= e(t('dev.warning')) ?></p>
      <?php $body(); ?>
    </main>
  </div>
</div>
</body>
</html>
