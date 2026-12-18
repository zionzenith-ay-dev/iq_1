<?php
/**
 * IQSkool — dashboard sidebar: a classic SaaS menu. Brand and role at the top, a role switcher for people with more
 * than one role, then short labelled sections with one link per area (Home, StudyMate, TechKids, ExamPrep, …). The
 * pages inside an area open underneath it while you are there; PL-084: every area with sub-pages has a chevron button
 * that opens or closes its list on click (dashboard.js), whichever page you are on. Settings, Help, the public site and Sign out sit at the
 * bottom, with who is signed in. Vars: $user, $role, $nav (dashboard_nav()), $current, $home
 */
declare(strict_types=1);
$initials = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string) $user['name'])) ?: ['?'], 0, 2))));
$account = dashboard_account_nav($role);
$inAccount = array_filter($account, fn ($a) => dashboard_is_current($a['path'], $current, $home)) !== [];
?>
<details class="dash__nav-toggle" data-dash-nav>
  <summary class="dash__nav-button"><?= icon('menu') ?><span><?= e(t('dashboard.menu')) ?></span></summary>
  <aside class="sidebar" aria-label="<?= e(t('dashboard.sidebar')) ?>">
    <div class="sidebar__brand">
      <a class="brand" href="<?= e($home) ?>"><span class="brand__mark" aria-hidden="true">IQ</span><span class="brand__name">IQSkool</span></a>
      <span class="sidebar__role-pill"><?= e(dashboard_role_label($role)) ?></span>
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
      <?php
      // The one menu entry for this page: the longest matching path (PL-076 — /play/ninja and its games are not under MindGames)
      $best = '';
      foreach ($nav as $group) {
          foreach ($group['items'] as $it) {
              foreach (array_merge([$it], $it['children']) as $x) {
                  if (strlen($x['path']) > strlen($best) && dashboard_is_current($x['path'], $current, $home)) {
                      $best = $x['path'];
                  }
              }
          }
      } ?>
      <?php foreach ($nav as $i => $group): $gid = 'nav-' . $i; ?>
        <p class="sidebar__section" id="<?= e($gid) ?>"><?= e($group['label']) ?></p>
        <ul aria-labelledby="<?= e($gid) ?>">
          <?php foreach ($group['items'] as $it):
              $childOn = array_values(array_filter($it['children'], fn ($c) => $c['path'] === $best));
              $exact = $it['path'] === $best;
              $open = $it['children'] !== [] && ($exact || $childOn !== []); ?>
            <li class="<?= $it['children'] !== [] ? 'has-sub' : '' ?><?= $open ? ' is-open' : '' ?>">
              <?php if ($it['children'] === []): ?>
              <a class="sidebar__link<?= $exact ? ' is-active' : '' ?>" href="<?= e($it['path']) ?>"<?= $exact ? ' aria-current="page"' : '' ?>><?= icon($it['icon']) ?><span><?= e($it['label']) ?></span></a>
              <?php else: $sid = 'sub-' . trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($it['path'])), '-'); ?>
              <div class="sidebar__row">
                <a class="sidebar__link<?= $exact ? ' is-active' : ($open ? ' is-parent' : '') ?>" href="<?= e($it['path']) ?>"<?= $exact ? ' aria-current="page"' : '' ?>><?= icon($it['icon']) ?><span><?= e($it['label']) ?></span></a>
                <button class="sidebar__toggle" type="button" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="<?= e($sid) ?>" data-sub-toggle><?= icon('chevron', 'sidebar__chevron') ?><span class="visually-hidden"><?= e(t('dashboard.toggle_sub', ['name' => $it['label']])) ?></span></button>
              </div>
              <ul class="sidebar__sub" id="<?= e($sid) ?>"<?= $open ? '' : ' hidden' ?>>
                <?php foreach ($it['children'] as $c): $on = $childOn !== [] && $childOn[count($childOn) - 1]['path'] === $c['path']; ?>
                  <li><a class="sidebar__sublink<?= $on ? ' is-active' : '' ?>" href="<?= e($c['path']) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($c['label']) ?></a></li>
                <?php endforeach; ?>
              </ul>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar__foot">
      <ul>
        <li><a class="sidebar__link<?= $inAccount ? ' is-active' : '' ?>" href="/account/profile"<?= $inAccount ? ' aria-current="page"' : '' ?>><?= icon('settings') ?><span><?= e(t('dashboard.settings')) ?></span></a></li>
        <li><a class="sidebar__link" href="/help"><?= icon('help') ?><span><?= e(t('dashboard.help')) ?></span></a></li>
        <li><a class="sidebar__link" href="/"><?= icon('globe') ?><span><?= e(t('dashboard.public_site')) ?></span></a></li>
      </ul>
      <div class="sidebar__user">
        <span class="avatar avatar--sm" aria-hidden="true"><?= e($initials) ?></span>
        <span class="sidebar__user-text"><strong><?= e($user['name']) ?></strong><small><?= e((string) ($user['email'] ?? '')) ?></small></span>
        <form method="post" action="/handlers/logout">
          <?= csrf_field() ?>
          <button class="sidebar__logout" type="submit" title="<?= e(t('auth.logout')) ?>"><?= icon('logout') ?><span class="visually-hidden"><?= e(t('auth.logout')) ?></span></button>
        </form>
      </div>
    </div>
  </aside>
</details>
