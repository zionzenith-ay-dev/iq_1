<?php
/** IQSkool — school onboarding (/support/schools): demo requests and schools waiting for verification. Roles: support · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/support/schools', function (array $user): void {
    $s = sup_schools();
    $types = (array) trans_raw('admin.types'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('building') ?> <?= e(t('support.schools_title')) ?></h2>
    <p class="muted"><?= e(t('support.schools_lead')) ?></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('support.requests')) ?></h2>
    <?php if ($s['requests'] === []): ?><p class="muted"><?= e(t('support.no_requests')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($s['requests'] as $r): ?>
      <li class="row-card"><span><strong><?= e((string) ($r['organisation'] ?? $r['name'])) ?></strong><br><small class="muted"><?= e($r['name']) ?> · <?= e(format_date($r['created_at'])) ?> · <?= e(t('support.statuses.' . $r['status'])) ?></small></span>
        <a href="/support?id=<?= e($r['id']) ?>"><?= e(t('support.open')) ?><span class="visually-hidden"> — <?= e((string) ($r['organisation'] ?? $r['name'])) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('support.unverified')) ?></h2>
    <p class="field__hint"><?= e(t('support.verify_note')) ?></p>
    <?php if ($s['unverified'] === []): ?><p class="muted"><?= e(t('support.no_unverified')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($s['unverified'] as $o): ?>
      <li class="row-card"><span><strong><?= e($o['name']) ?></strong><br><small class="muted"><?= e($types[$o['type']] ?? $o['type']) ?> · <?= e(format_date($o['created_at'])) ?></small></span></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
