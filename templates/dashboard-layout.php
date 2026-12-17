<?php
/**
 * IQSkool — signed-in dashboard layout: premium sidebar (role nav), top bar, page body.
 * Vars: $user, $role, $item (current page from config/dashboards.json), $nav, $current, $home, $body (callable|null)
 * PL-080: a collapsible right sidebar (templates/dashboard-rail.php) beside the page, unless /admin/layout switched it off.
 * Works without JavaScript: on phones the sidebar opens from the Menu button (a <details>), dashboard.js adds polish.
 */
declare(strict_types=1);
$title = $item['label'] . ' · ' . dashboard_role_label($role) . ' | IQSkool';
?><!doctype html>
<html lang="en"<?= theme_attr() ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#DB2E9A">
  <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/bands.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/print.css')) ?>" media="print">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <script src="<?= e(asset('js/dashboard.js')) ?>" defer></script>
  <script src="<?= e(asset('js/theme.js')) ?>" defer></script>
  <script src="<?= e(asset('js/forms.js')) ?>" defer></script>
  <script src="<?= e(asset('js/currency.js')) ?>" defer></script>
  <script src="<?= e(asset('js/api.js')) ?>" defer></script>
  <meta name="iqs-i18n" content="<?= e((string) json_encode(t_list('common.js'), JSON_UNESCAPED_UNICODE)) ?>">
  <?php foreach (dashboard_page_scripts((string) ($current ?? '')) as $__js): ?><script src="<?= e(asset('js/' . $__js)) ?>" defer></script>
  <?php endforeach; ?>
  <?php if ($role === 'learner' && ($__lp = current_learner_profile()) !== null): ?>
  <meta name="iqs-learner" content="<?= e($__lp['pseudo_id']) ?>">
  <script src="<?= e(asset('js/offline-sync.js')) ?>" defer></script>
  <?php endif; ?>
</head>
<body class="dash dash--<?= e($role) ?> <?= e(band_class($role)) ?>" data-currency-rates="<?= e(currency_rates_json()) ?>">
<a class="skip-link" href="#main"><?= e(t('common.skip_to_content')) ?></a>
<div class="dash__shell">
  <?php view('dashboard-sidebar', ['user' => $user, 'role' => $role, 'nav' => $nav, 'current' => $current, 'home' => $home]); ?>
  <div class="dash__main">
    <?php view('dashboard-topbar', ['user' => $user, 'role' => $role, 'item' => $item]); ?>
    <?php $__rail = layout_rail_enabled(layout_dashboard_for($role, $item)); ?>
    <div class="dash__body<?= $__rail ? ' dash__body--rail' : '' ?>">
    <main id="main" class="dash__content" tabindex="-1">
      <?php view('partials/demo-bar', ['variant' => 'bar', 'current' => (string) ($user['email'] ?? '')]); ?>
      <?php view('partials/toast', ['messages' => flash_take()]); ?>
      <?php if (!auth_email_confirmed($user)): ?>
        <div class="alert alert--info verify-banner" role="status"><span><?= icon('inbox') ?> <?= e(t('auth.verify.banner', ['email' => $user['email']])) ?></span>
          <form method="post" action="/handlers/verify-email"><?= csrf_field() ?><input type="hidden" name="email" value="<?= e((string) $user['email']) ?>"><input type="hidden" name="back" value="<?= e((string) $current) ?>">
            <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('auth.verify.banner_resend')) ?></button></form></div>
      <?php endif; ?>
      <?php if ($body !== null): $body($user); else: view('partials/dashboard-placeholder', ['item' => $item, 'role' => $role, 'user' => $user, 'nav' => $nav, 'home' => $home]); endif; ?>
    </main>
    <?php if ($__rail) { view('dashboard-rail', ['user' => $user, 'role' => $role, 'nav' => $nav, 'current' => $current]); } ?>
    </div>
    <footer class="dash__footer muted">
      <span>© <?= e(gmdate('Y')) ?> IQSkool</span>
      <a href="/help"><?= e(t('dashboard.help')) ?></a>
      <a href="/legal/privacy"><?= e(t('common.footer.privacy')) ?></a>
      <a href="/status"><?= e(t('common.footer.status')) ?></a>
    </footer>
  </div>
</div>
</body>
</html>
