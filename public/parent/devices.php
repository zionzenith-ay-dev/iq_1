<?php
/**
 * IQSkool — parent: trusted devices for child sign-in (/parent/devices). Trust this browser, see and remove devices.
 * Roles: parent · Step 0.7b · docs/auth-guide.md §4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/devices', function (array $user): void {
    $current = device_current();
    $devices = device_list_for_guardian($user['id']); ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('child.devices_title')) ?></h2>
    <p class="muted"><?= e(t('child.devices_lead')) ?></p>
    <?php if ($current === null): ?>
      <form class="form" method="post" action="/handlers/trust-device">
        <?= csrf_field() ?>
        <?php view('partials/field', ['name' => 'label', 'label' => t('child.trust_label'), 'errors' => [], 'old' => ['label' => ''], 'autocomplete' => 'off']); ?>
        <button class="btn btn--primary" type="submit"><?= icon('device') ?> <?= e(t('child.trust_submit')) ?></button>
      </form>
    <?php else: ?>
      <p><a class="btn btn--primary" href="/child-login"><?= icon('play') ?> <?= e(t('child.child_login_link')) ?></a></p>
    <?php endif; ?>
  </section>
  <section>
    <?php if ($devices === []): ?><p class="muted"><?= e(t('child.no_devices')) ?></p><?php endif; ?>
    <ul class="list-plain">
      <?php foreach ($devices as $d): ?>
        <li class="row-card">
          <span><strong><?= e($d['label']) ?></strong>
            <?php if ($current !== null && $current['id'] === $d['id']): ?><span class="chip"><?= e(t('child.this_device')) ?></span><?php endif; ?><br>
            <small class="muted"><?= e(t('child.device_added', ['date' => format_date($d['created_at'])])) ?> ·
              <?= e(t('child.device_seen', ['date' => $d['last_seen_at'] ? format_date($d['last_seen_at']) : t('child.never')])) ?></small></span>
          <form method="post" action="/handlers/device-revoke"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($d['id']) ?>">
            <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('child.revoke')) ?></button></form>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php });
