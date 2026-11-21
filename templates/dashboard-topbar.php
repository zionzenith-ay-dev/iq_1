<?php
/**
 * IQSkool — dashboard top bar: page title, search, notifications, user menu.
 * Vars: $user, $role, $item
 */
declare(strict_types=1);
?>
<header class="topbar">
  <div class="topbar__title">
    <p class="topbar__crumb muted"><?= e(dashboard_role_label($role)) ?></p>
    <h1 class="topbar__h1"><?= e($item['label']) ?></h1>
  </div>
  <form class="topbar__search" role="search" method="get" action="/search">
    <label class="visually-hidden" for="dash-q"><?= e(t('common.actions.search')) ?></label>
    <?= icon('search') ?>
    <input id="dash-q" type="search" name="q" placeholder="<?= e(t('dashboard.search_placeholder')) ?>">
  </form>
  <?php if ($role === 'learner' && ($lp = current_learner_profile()) !== null): $plan = learner_plan($lp['id']); ?>
    <span class="chip chip--plan chip--<?= e($plan['tier']) ?>"><?= icon('star') ?> <?= e($plan['expires_at'] ? t('billing.plan_chip_until', ['plan' => $plan['name'], 'date' => format_date($plan['expires_at'])]) : t('billing.plan_chip', ['plan' => $plan['name']])) ?></span>
  <?php endif; ?>
  <div class="topbar__actions">
    <?php $unread = (function () use ($user): int { try { return notify_unread_count($user); } catch (Throwable $e) { return 0; } })(); ?>
    <a class="topbar__icon topbar__icon--badge" href="/notifications" aria-label="<?= e($unread > 0 ? t('dashboard.notifications_unread', ['n' => $unread]) : t('dashboard.notifications')) ?>"><?= icon('bell') ?><?php if ($unread > 0): ?><span class="topbar__count" aria-hidden="true"><?= e($unread > 9 ? '9+' : (string) $unread) ?></span><?php endif; ?></a>
    <a class="topbar__icon" href="/help" aria-label="<?= e(t('dashboard.help')) ?>"><?= icon('help') ?></a>
    <details class="topbar__menu">
      <summary class="topbar__user" aria-label="<?= e(t('dashboard.account_menu')) ?>">
        <span class="avatar avatar--sm" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $user['name'], 0, 1))) ?></span>
        <?= icon('chevron') ?>
      </summary>
      <div class="topbar__dropdown">
        <p class="topbar__who"><strong><?= e($user['name']) ?></strong><br><small class="muted"><?= e($user['email']) ?></small></p>
        <a href="/account/profile"><?= icon('user') ?> <?= e(t('dashboard.profile')) ?></a>
        <a href="/account/security"><?= icon('lock') ?> <?= e(t('dashboard.security')) ?></a>
        <form method="post" action="/handlers/logout"><?= csrf_field() ?><button type="submit"><?= icon('logout') ?> <?= e(t('auth.logout')) ?></button></form>
      </div>
    </details>
  </div>
</header>
