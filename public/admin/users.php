<?php
/** IQSkool — users and staff roles (/admin/users, ?id=… for one account): search, lock/unlock, grant or remove staff roles. Roles: admin · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/users', function (array $user): void {
    $one = isset($_GET['id']) ? admin_user((string) $_GET['id']) : null;
    if ($one !== null): ?>
  <section class="panel">
    <p><a href="/admin/users">← <?= e(t('admin.back_users')) ?></a></p>
    <h2 class="panel__title"><?= e($one['display_name']) ?></h2>
    <p class="muted"><?= e((string) $one['email']) ?> · <?= e($one['role_primary']) ?> · <span class="chip"><?= e(t('admin.statuses.' . $one['status'])) ?></span>
      · <?= e(t('admin.joined')) ?> <?= e(format_date($one['created_at'])) ?></p>
    <?php if ($one['memberships'] !== []): ?><h3><?= e(t('admin.memberships')) ?></h3>
      <ul><?php foreach ($one['memberships'] as $m): ?><li><?= e($m['name']) ?> — <?= e(t('admin.types.' . $m['type'])) ?> · <?= e($m['role']) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form class="form-actions" method="post" action="/handlers/admin-user-update"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($one['id']) ?>">
      <?php if ($one['status'] === 'locked'): ?><button class="btn btn--primary" type="submit" name="action" value="unlock"><?= e(t('admin.unlock')) ?></button>
      <?php elseif ($one['id'] !== $user['id']): ?><button class="btn btn--secondary" type="submit" name="action" value="lock"><?= e(t('admin.lock')) ?></button><?php endif; ?>
    </form>
    <p class="field__hint"><?= e(t('admin.lock_note')) ?></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= icon('shield') ?> <?= e(t('admin.staff_roles')) ?></h2>
    <ul class="list-plain"><?php foreach ($one['staff_roles'] as $r): ?>
      <li class="row-card"><span><?= e(t('admin.staff_role_names.' . $r)) ?></span>
        <form method="post" action="/handlers/admin-user-update"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($one['id']) ?>"><input type="hidden" name="role" value="<?= e($r) ?>">
          <button class="btn btn--secondary btn--sm" type="submit" name="action" value="revoke"><?= e(t('admin.revoke')) ?></button></form></li>
    <?php endforeach; ?></ul>
    <?php if ($one['staff_roles'] === []): ?><p class="muted"><?= e(t('admin.none')) ?></p><?php endif; ?>
    <form class="inline-form" method="post" action="/handlers/admin-user-update"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($one['id']) ?>">
      <?php view('partials/field', ['name' => 'role', 'label' => t('admin.role'), 'type' => 'select', 'errors' => [], 'old' => [],
          'options' => array_combine(ADMIN_STAFF_ROLES, array_map(fn ($r) => t('admin.staff_role_names.' . $r), ADMIN_STAFF_ROLES))]); ?>
      <button class="btn btn--primary" type="submit" name="action" value="grant"><?= e(t('admin.grant')) ?></button>
    </form>
    <p class="field__hint"><?= e(t('admin.grant_note')) ?></p>
  </section>
    <?php return; endif;
    $filters = ['q' => (string) ($_GET['q'] ?? ''), 'status' => (string) ($_GET['status'] ?? ''), 'staff' => !empty($_GET['staff'])];
    $rows = admin_users($filters); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('users') ?> <?= e(t('admin.users_title')) ?></h2>
    <p class="muted"><?= e(t('admin.users_lead')) ?></p>
    <form class="inline-form" method="get" action="/admin/users">
      <?php view('partials/field', ['name' => 'q', 'label' => t('admin.search_users'), 'errors' => [], 'old' => $filters]); ?>
      <?php view('partials/field', ['name' => 'status', 'label' => t('admin.status'), 'type' => 'select', 'errors' => [], 'old' => $filters,
          'options' => ['' => t('admin.any')] + (array) trans_raw('admin.statuses')]); ?>
      <label class="check"><input type="checkbox" name="staff" value="1"<?= $filters['staff'] ? ' checked' : '' ?>> <?= e(t('admin.staff_only')) ?></label>
      <button class="btn btn--secondary" type="submit"><?= e(t('admin.filter')) ?></button>
    </form>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('admin.no_users')) ?></p><?php else: ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.users_title')) ?>"><table class="table">
      <thead><tr><th><?= e(t('admin.name')) ?></th><th><?= e(t('admin.email')) ?></th><th><?= e(t('admin.status')) ?></th><th><?= e(t('admin.staff_roles')) ?></th><th><?= e(t('admin.joined')) ?></th><th></th></tr></thead>
      <tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['display_name']) ?></td><td><?= e((string) $r['email']) ?></td><td><?= e(t('admin.statuses.' . $r['status'])) ?></td>
        <td><?= e((string) $r['staff_roles']) ?></td><td><?= e(format_date($r['created_at'])) ?></td><td><a href="/admin/users?id=<?= e($r['id']) ?>"><?= e(t('admin.manage')) ?><span class="visually-hidden"> <?= e($r['display_name']) ?></span></a></td></tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
  </section>
<?php });
