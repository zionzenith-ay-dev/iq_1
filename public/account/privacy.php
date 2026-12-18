<?php
/**
 * IQSkool — Your data (/account/privacy): download everything held about you and the children you look after (JSON), or ask
 * to delete the account (14-day grace, can be cancelled). Roles: every signed-in adult · Step 0.8 · Spec: docs/privacy-engineering.md §3
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/account/privacy', function (array $user): void {
    if (!empty($user['is_child'])) {
        echo '<section class="panel"><p>' . e(t('account.child_note')) . '</p></section>';
        return;
    }
    $a = account_get($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('account.privacy_title')) ?></h2><p class="muted"><?= e(t('account.privacy_lead')) ?></p></section>
  <section class="panel" aria-labelledby="ac-export"><h2 class="panel__title" id="ac-export"><?= e(t('account.export_title')) ?></h2><p><?= e(t('account.export_lead')) ?></p>
    <form method="post" action="/handlers/account-export-request" class="form-actions"><?= csrf_field() ?><button class="btn btn--primary" type="submit"><?= e(t('account.export')) ?></button></form></section>
  <section class="panel" aria-labelledby="ac-delete"><h2 class="panel__title" id="ac-delete"><?= e(t('account.delete_title')) ?></h2>
    <?php if ($a['deletion_due_at']): ?>
      <p class="alert alert--warning" role="status"><?= e(t('account.delete_requested', ['date' => format_date(substr((string) $a['deletion_due_at'], 0, 10))])) ?></p>
      <form method="post" action="/handlers/account-delete-request" class="form-actions"><?= csrf_field() ?><button class="btn btn--primary" type="submit" name="action" value="cancel"><?= e(t('account.delete_cancel')) ?></button></form>
    <?php else: ?>
      <p><?= e(t('account.delete_lead')) ?></p>
      <form class="form" method="post" action="/handlers/account-delete-request"><?= csrf_field() ?>
        <?php if ((int) $a['has_password'] === 1): ?><div class="field"><label class="field__label" for="del-pw"><?= e(t('account.delete_password')) ?></label><input class="field__input" id="del-pw" type="password" name="password" autocomplete="current-password" required></div>
        <?php else: ?><div class="field"><label class="field__label" for="del-email"><?= e(t('account.delete_email')) ?></label><input class="field__input" id="del-email" type="email" name="email" required></div><?php endif; ?>
        <div class="form-actions"><button class="btn btn--secondary" type="submit" name="action" value="request"><?= e(t('account.delete')) ?></button></div>
      </form>
    <?php endif; ?></section>
<?php });
