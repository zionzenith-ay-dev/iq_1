<?php
/** IQSkool — notification centre (/notifications, ?filter=unread): in-app messages for adults and children, mark as read. Roles: all signed-in · Step 1.4 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

dashboard_page('/notifications', function (array $user): void {
    $unreadOnly = ($_GET['filter'] ?? '') === 'unread';
    $rows = notify_list($user, $unreadOnly);
    $unread = notify_unread_count($user);
    $child = !empty($user['is_child']); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('bell') ?> <?= e(t('account.nc_title')) ?> <?php if ($unread > 0): ?><span class="chip"><?= e(t('account.nc_unread', ['n' => $unread])) ?></span><?php endif; ?></h2>
    <p class="muted"><?= e(t($child ? 'account.nc_child_lead' : 'account.nc_lead')) ?></p>
    <nav class="tabs-nav" aria-label="<?= e(t('account.nc_title')) ?>">
      <a href="/notifications"<?= $unreadOnly ? '' : ' aria-current="page"' ?>><?= e(t('account.nc_all')) ?></a>
      <a href="/notifications?filter=unread"<?= $unreadOnly ? ' aria-current="page"' : '' ?>><?= e(t('account.nc_unread_only')) ?></a>
    </nav>
    <div class="form-actions">
      <?php if ($unread > 0): ?><form method="post" action="/handlers/notification-read"><?= csrf_field() ?><input type="hidden" name="all" value="1">
        <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('account.nc_mark_all')) ?></button></form><?php endif; ?>
      <?php if (!$child): ?><a class="btn btn--secondary btn--sm" href="/account/notifications"><?= e(t('account.nc_settings')) ?></a><?php endif; ?>
    </div>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('account.nc_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($rows as $n): $new = $n['read_at'] === null; ?>
      <li class="row-card<?= $new ? ' row-card--new' : '' ?>"><span><?php if ($new): ?><span class="chip"><?= e(t('account.nc_new')) ?></span> <?php endif; ?><strong><?= e($n['title']) ?></strong>
        <?php if ($n['body'] !== ''): ?><br><?= e($n['body']) ?><?php endif; ?><br><small class="muted"><?= e(format_date($n['created_at'], 'j M Y H:i')) ?></small></span>
        <span class="row-card__actions">
          <?php if ($n['link']): ?><a class="btn btn--primary btn--sm" href="<?= e($n['link']) ?>"><?= e(t('account.nc_open')) ?><span class="visually-hidden"> — <?= e($n['title']) ?></span></a><?php endif; ?>
          <?php if ($new): ?><form method="post" action="/handlers/notification-read"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($n['id']) ?>">
            <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('account.nc_mark')) ?><span class="visually-hidden"> — <?= e($n['title']) ?></span></button></form><?php endif; ?>
        </span></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
<?php });
