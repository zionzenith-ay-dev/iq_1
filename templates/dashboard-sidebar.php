<?php
/**
 * IQSkool — dashboard sidebar: brand, role switcher, grouped navigation with icons, sign out.
 * Vars: $user, $role, $nav, $current, $home
 */
declare(strict_types=1);
$initials = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string) $user['name'])) ?: ['?'], 0, 2))));
?>
<details class="dash__nav-toggle" data-dash-nav>
  <summary class="dash__nav-button"><?= icon('menu') ?><span><?= e(t('dashboard.menu')) ?></span></summary>
  <aside class="sidebar" aria-label="<?= e(t('dashboard.sidebar')) ?>">
    <div class="sidebar__brand">
      <a class="brand" href="<?= e($home) ?>"><span class="brand__mark" aria-hidden="true">IQ</span><span class="brand__name">IQSkool</span></a>
      <span class="sidebar__role-pill"><?= e(dashboard_role_label($role)) ?></span>
    </div>

    <div class="sidebar__user">
      <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
      <span class="sidebar__user-text"><strong><?= e($user['name']) ?></strong><small class="muted"><?= e($user['email']) ?></small></span>
    </div>

    <?php if (count($user['roles']) > 1): ?>
      <form class="sidebar__switch" method="post" action="/handlers/switch-role" data-autosubmit>
        <?= csrf_field() ?>
        <label for="switch-role" class="sidebar__label"><?= e(t('dashboard.switch_role')) ?></label>
        <div class="sidebar__switch-row">
          <select id="switch-role" name="role">
            <?php foreach ($user['roles'] as $r): ?>
              <option value="<?= e($r) ?>"<?= $r === $role ? ' selected' : '' ?>><?= e(dashboard_role_label($r)) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('dashboard.switch')) ?></button>
        </div>
      </form>
    <?php endif; ?>

    <nav class="sidebar__nav" aria-label="<?= e(dashboard_role_label($role)) ?>">
      <?php foreach ($nav as $i => $group): ?>
        <details class="sidebar__group" data-group="<?= e($role . ':' . $group['label']) ?>" open>
          <summary class="sidebar__group-title"><?= e($group['label']) ?><?= icon('chevron', 'sidebar__chevron') ?></summary>
          <ul>
            <?php foreach ($group['items'] as $it): $active = dashboard_is_current($it['path'], $current, $home); ?>
              <li><a class="sidebar__link<?= $active ? ' is-active' : '' ?>" href="<?= e($it['path']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                <?= icon($it['icon']) ?><span><?= e($it['label']) ?></span>
              </a></li>
            <?php endforeach; ?>
          </ul>
        </details>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar__foot">
      <a class="sidebar__link" href="/"><?= icon('globe') ?><span><?= e(t('dashboard.public_site')) ?></span></a>
      <form method="post" action="/handlers/logout">
        <?= csrf_field() ?>
        <button class="sidebar__link sidebar__logout" type="submit"><?= icon('logout') ?><span><?= e(t('auth.logout')) ?></span></button>
      </form>
    </div>
  </aside>
</details>
