<?php
/** IQSkool — account look-up (/support/users?q=…): read-only and audited; resend verification. Roles: support · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/support/users', function (array $user): void {
    $q = trim((string) ($_GET['q'] ?? ''));
    $rows = $q !== '' ? sup_user_lookup($user, $q) : [];
    $yes = fn ($v): string => t($v ? 'support.yes' : 'support.no'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('search') ?> <?= e(t('support.users_title')) ?></h2>
    <p class="muted"><?= e(t('support.users_lead')) ?></p>
    <form class="inline-form" method="get" action="/support/users">
      <?php view('partials/field', ['name' => 'q', 'label' => t('support.lookup'), 'errors' => [], 'old' => ['q' => $q]]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('support.search')) ?></button>
    </form>
  </section>
  <?php if ($q !== ''): ?>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('support.no_users')) ?></p><?php endif; ?>
    <?php foreach ($rows as $u): ?>
      <article class="row-card row-card--block">
        <h3><?= e($u['display_name']) ?> <small class="muted"><?= e((string) $u['email']) ?></small></h3>
        <dl class="facts">
          <div><dt><?= e(t('support.role')) ?></dt><dd><?= e($u['role_primary']) ?></dd></div>
          <div><dt><?= e(t('support.status')) ?></dt><dd><?= e(t('admin.statuses.' . $u['status'])) ?></dd></div>
          <div><dt><?= e(t('support.verified')) ?></dt><dd><?= e($yes($u['email_verified_at'])) ?></dd></div>
          <div><dt><?= e(t('support.two_step')) ?></dt><dd><?= e($yes($u['has_2fa'])) ?></dd></div>
          <div><dt><?= e(t('support.children')) ?></dt><dd><?= e($u['children']) ?></dd></div>
          <div><dt><?= e(t('support.joined')) ?></dt><dd><?= e(format_date($u['created_at'])) ?></dd></div>
          <div><dt><?= e(t('support.last_seen')) ?></dt><dd><?= e($u['last_login_at'] ? format_date($u['last_login_at']) : t('support.never')) ?></dd></div>
          <div><dt><?= e(t('support.open_tickets')) ?></dt><dd><?= e($u['open_tickets']) ?></dd></div>
          <?php if ($u['deletion_due_at']): ?><div><dt><?= e(t('support.deletion')) ?></dt><dd><?= e(format_date($u['deletion_due_at'])) ?></dd></div><?php endif; ?>
        </dl>
        <?php if ($u['email_verified_at'] === null && !empty($u['email'])): ?>
          <form method="post" action="/handlers/support-reply"><?= csrf_field() ?><input type="hidden" name="action" value="resend_verification">
            <input type="hidden" name="user" value="<?= e($u['id']) ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
            <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('support.resend')) ?></button></form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>
<?php });
