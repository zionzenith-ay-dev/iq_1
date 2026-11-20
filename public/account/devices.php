<?php
/**
 * IQSkool — Sign-ins and devices (/account/devices): recent sign-ins from the audit log and "sign out of all other devices".
 * Children's trusted devices are managed on /parent/devices. Roles: every signed-in adult · Step 0.8 · Spec: docs/auth-guide.md §3
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/account/devices', function (array $user): void {
    if (!empty($user['is_child'])) {
        echo '<section class="panel"><p>' . e(t('account.child_note')) . '</p></section>';
        return;
    }
    $rows = account_signins($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('account.devices_title')) ?></h2><p class="muted"><?= e(t('account.devices_lead')) ?></p>
    <?php if ($rows === []): ?><p class="muted"><?= e(t('account.devices_none')) ?></p><?php else: ?>
    <table class="table"><caption class="visually-hidden"><?= e(t('account.devices_title')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('account.col_when')) ?></th><th scope="col"><?= e(t('account.col_what')) ?></th><th scope="col"><?= e(t('account.col_where')) ?></th></tr></thead>
      <tbody><?php foreach ($rows as $r): ?><tr><td><?= e(substr((string) $r['at'], 0, 16)) ?> UTC</td><td><?= e(t('account.act_' . substr($r['action'], 5))) ?></td><td><code><?= e(substr((string) $r['ip_hash'], 0, 8) ?: '—') ?></code></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
    <form method="post" action="/handlers/session-revoke" class="form-actions"><?= csrf_field() ?><button class="btn btn--secondary" type="submit"><?= e(t('account.sign_out_others')) ?></button></form>
    <?php if (in_array('parent', $user['roles'], true)): ?><p class="muted"><?= e(t('account.child_devices')) ?> <a href="/parent/devices"><?= e(t('account.child_devices_link')) ?></a></p><?php endif; ?></section>
<?php });
