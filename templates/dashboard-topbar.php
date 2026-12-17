<?php
/**
 * IQSkool — dashboard top bar: page title, search, notifications, help and the account menu (every account page:
 * profile, security, devices, notification settings, billing, privacy, achievements, app tokens).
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
    <?php if ($role === 'learner' && ($lp ?? null) !== null): $box = sb_topbar($lp['id']); ?>
    <details class="topbar__menu topbar__box">
      <summary class="topbar__icon topbar__icon--badge" aria-label="<?= e($box['total'] > 0 ? t('studybox.box_label_n', ['n' => $box['total']]) : t('studybox.box_label')) ?>"><?= icon('box') ?><?php if ($box['total'] > 0): ?><span class="topbar__count topbar__count--box" aria-hidden="true"><?= e($box['total'] > 9 ? '9+' : (string) $box['total']) ?></span><?php endif; ?></summary>
      <div class="topbar__dropdown topbar__dropdown--box">
        <p class="topbar__who"><strong><?= e(t('studybox.title')) ?></strong><br><small class="muted"><?= e(t('studybox.box_lead')) ?></small></p>
        <?php $icons = t_list('studybox.tab_icons'); foreach (t_list('studybox.tabs') as $k => $label): $n = $box['by'][$k] ?? 0; ?>
          <a href="/learn/studybox?tab=<?= e($k) ?>"><?= icon($icons[$k] ?? 'box') ?> <span class="topbar__box-label"><?= e($label) ?></span><?php if ($n > 0): ?><span class="topbar__box-n" aria-label="<?= e(t('studybox.box_item_n', ['n' => $n])) ?>"><?= (int) $n ?></span><?php endif; ?></a>
        <?php endforeach; ?>
      </div>
    </details>
    <?php endif; ?>
    <?php view('partials/theme-toggle', ['class' => 'topbar__theme']); ?>
    <a class="topbar__icon" href="/help" aria-label="<?= e(t('dashboard.help')) ?>"><?= icon('help') ?></a>
    <details class="topbar__menu">
      <summary class="topbar__user" aria-label="<?= e(t('dashboard.account_menu')) ?>">
        <span class="avatar avatar--sm" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $user['name'], 0, 1))) ?></span>
        <?= icon('chevron') ?>
      </summary>
      <div class="topbar__dropdown">
        <p class="topbar__who"><strong><?= e($user['name']) ?></strong><br><small class="muted"><?= e($user['email']) ?></small></p>
        <?php foreach (dashboard_account_nav($role) as $a): ?><a href="<?= e($a['path']) ?>"><?= icon($a['icon']) ?> <?= e($a['label']) ?></a>
        <?php endforeach; ?>
        <form method="post" action="/handlers/logout"><?= csrf_field() ?><button type="submit"><?= icon('logout') ?> <?= e(t('auth.logout')) ?></button></form>
      </div>
    </details>
  </div>
</header>
