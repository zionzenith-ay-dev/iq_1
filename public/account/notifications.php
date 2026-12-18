<?php
/**
 * IQSkool — Notification choices (/account/notifications): each topic by email, SMS or WhatsApp; security messages and
 * receipts always go. Senders check account_wants(). Roles: every signed-in adult · Step 0.8 · Spec: includes/account_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/account/notifications', function (array $user): void {
    if (!empty($user['is_child'])) {
        echo '<section class="panel"><p>' . e(t('account.child_note')) . '</p></section>';
        return;
    }
    $prefs = account_notify_prefs($user['id']);
    $channels = ['email', 'sms', 'whatsapp']; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('account.notify_title')) ?></h2><p class="muted"><?= e(t('account.notify_lead')) ?></p>
    <form class="form" method="post" action="/handlers/account-notifications-save"><?= csrf_field() ?>
      <table class="table"><caption class="visually-hidden"><?= e(t('account.notify_title')) ?></caption>
        <thead><tr><th scope="col"><?= e(t('account.notify_topic')) ?></th><?php foreach ($channels as $ch): ?><th scope="col"><?= e(t('account.ch_' . $ch)) ?></th><?php endforeach; ?></tr></thead>
        <tbody><?php foreach (ACCOUNT_NOTIFY_TOPICS as $topic => [$offered, , $optional]): ?>
          <tr><th scope="row"><?= e(t('account.topic_' . $topic)) ?></th>
            <?php foreach ($channels as $ch): ?><td><?php if (!in_array($ch, $offered, true)): ?>—<?php elseif (!$optional): ?><small class="muted"><?= e(t('account.notify_always')) ?></small>
              <?php else: ?><label class="check"><input type="checkbox" name="n[<?= e($topic) ?>][<?= e($ch) ?>]" value="1"<?= !empty($prefs[$topic][$ch]) ? ' checked' : '' ?>><span class="visually-hidden"><?= e(t('account.topic_' . $topic) . ' — ' . t('account.ch_' . $ch)) ?></span></label><?php endif; ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?></tbody></table>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('account.notify_save')) ?></button></div>
    </form></section>
<?php });
