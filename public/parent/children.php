<?php
/**
 * IQSkool — parent: children list (/parent/children). Add a child, change PIN/pictures (also unlocks), open reports.
 * Roles: parent · Step 0.7b (list) / 1.5 (progress) · docs/auth-guide.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/children', function (array $user): void {
    $children = child_list_for_guardian($user['id']); ?>
  <section class="panel panel--hero">
    <div><h2 class="panel__title"><?= e(t('child.children_title')) ?></h2><p class="muted"><?= e(t('child.children_lead')) ?></p></div>
    <a class="btn btn--primary" href="/children/add"><?= icon('user') ?> <?= e(t('child.add_cta')) ?></a>
  </section>
  <?php if ($children === []): ?>
    <section class="panel panel--empty"><?= icon('users', 'panel__empty-icon') ?><p><?= e(t('child.none')) ?></p></section>
  <?php endif; ?>
  <?php foreach ($children as $c):
      $age = auth_age((int) $c['birth_year'], (int) $c['birth_month']);
      $locked = $c['locked_until'] !== null && strtotime($c['locked_until'] . ' UTC') > time(); ?>
    <article class="child-card">
      <span class="child-card__avatar" aria-hidden="true"><?= child_avatar($c) ?></span>
      <div class="child-card__body">
        <h3><?= e($c['display_name']) ?></h3>
        <p class="muted"><?= e(t('child.age', ['n' => $age])) ?> · <?= e(config("bands.{$c['band']}.name")) ?> ·
          <?= e(t('child.login')) ?>: <?= e($c['user_id'] ? t('child.own_account') : t('child.login_' . ($c['login_method'] ?? 'pin'))) ?></p>
        <?php if ($locked): ?><span class="chip"><?= icon('lock') ?> <?= e(t('child.locked_badge')) ?></span><?php endif; ?>
      </div>
      <div class="child-card__actions">
        <a class="btn btn--secondary btn--sm" href="/parent/reports?child=<?= e($c['id']) ?>"><?= icon('chart') ?> <?= e(t('child.reports')) ?></a>
        <?php if (!$c['user_id']): ?><a class="btn btn--secondary btn--sm" href="/children/add?id=<?= e($c['id']) ?>"><?= icon('key') ?> <?= e(t('child.change_login')) ?></a><?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
<?php });
