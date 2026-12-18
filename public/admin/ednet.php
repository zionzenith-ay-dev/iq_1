<?php
/** IQSkool — EdNet administration (/admin/ednet): CPD course status, issued credentials (revoke), educator resources (publish or remove). Roles: admin · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/ednet', function (array $user): void {
    $st = (array) trans_raw('admin.en_statuses');
    $rst = (array) trans_raw('admin.en_res_statuses'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('award') ?> <?= e(t('admin.en_title')) ?></h2>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.en_courses')) ?></h2>
    <ul class="list-plain"><?php foreach (admin_ednet_courses() as $c): $title = json_decode((string) $c['title'], true)['en'] ?? (string) $c['title']; ?>
      <li class="row-card"><span><span class="chip"><?= e($st[$c['status']] ?? $c['status']) ?></span> <strong><?= e($title) ?></strong>
        <br><small class="muted"><?= e(t('admin.en_hours')) ?>: <?= e((float) $c['cpd_hours']) ?> · <?= e(t('admin.en_enrolled')) ?>: <?= e($c['enrolled']) ?> · <?= e(t('admin.en_completed')) ?>: <?= e($c['completed']) ?></small></span>
        <form class="row-card__actions" method="post" action="/handlers/admin-ednet-action"><?= csrf_field() ?><input type="hidden" name="action" value="course_status"><input type="hidden" name="slug" value="<?= e($c['slug']) ?>">
          <label class="visually-hidden" for="cs-<?= e($c['slug']) ?>"><?= e(t('admin.en_set_status')) ?> — <?= e($title) ?></label>
          <select class="input-sm" id="cs-<?= e($c['slug']) ?>" name="status"><?php foreach ($st as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $c['status'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
          <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('admin.save')) ?></button></form></li>
    <?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.en_credentials')) ?></h2>
    <?php $creds = admin_ednet_credentials(); if ($creds === []): ?><p class="muted"><?= e(t('admin.en_no_credentials')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($creds as $c): ?>
      <li class="row-card"><span><strong><?= e((string) $c['display_name']) ?></strong> · <?= e($c['definition']) ?>
        <br><small class="muted"><?= e(t('admin.en_code')) ?> <code><?= e($c['verification_code']) ?></code> · <?= e(format_date($c['issued_at'])) ?><?= $c['revoked_at'] ? ' · ' . e(t('admin.en_revoked')) . ': ' . e((string) $c['revocation_reason']) : '' ?></small></span>
        <?php if (!$c['revoked_at']): ?><details class="row-card__more"><summary><?= e(t('admin.en_revoke')) ?></summary>
          <form class="form" method="post" action="/handlers/admin-ednet-action"><?= csrf_field() ?><input type="hidden" name="action" value="credential_revoke"><input type="hidden" name="id" value="<?= e($c['id']) ?>">
            <div class="field"><label for="rr-<?= e($c['id']) ?>"><?= e(t('admin.en_reason')) ?></label><input id="rr-<?= e($c['id']) ?>" name="reason" required minlength="5"></div>
            <button class="btn btn--primary btn--sm" type="submit"><?= e(t('admin.en_revoke')) ?></button></form></details><?php endif; ?></li>
    <?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.en_resources')) ?></h2>
    <?php $res = admin_ednet_resources(); if ($res === []): ?><p class="muted"><?= e(t('admin.en_no_resources')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($res as $r): ?>
      <li class="row-card"><span><span class="chip"><?= e($rst[$r['status']] ?? $r['status']) ?></span> <strong><?= e($r['title']) ?></strong>
        <br><small class="muted"><?= e($r['kind']) ?> · <?= e((string) $r['owner_name']) ?> · <?= e(format_date($r['created_at'])) ?></small></span>
        <form class="row-card__actions" method="post" action="/handlers/admin-ednet-action"><?= csrf_field() ?><input type="hidden" name="action" value="resource_status"><input type="hidden" name="id" value="<?= e($r['id']) ?>">
          <?php if ($r['status'] !== 'published'): ?><button class="btn btn--primary btn--sm" type="submit" name="status" value="published"><?= e(t('admin.en_publish')) ?><span class="visually-hidden"> — <?= e($r['title']) ?></span></button><?php endif; ?>
          <?php if ($r['status'] !== 'removed'): ?><button class="btn btn--secondary btn--sm" type="submit" name="status" value="removed"><?= e(t('admin.en_remove')) ?><span class="visually-hidden"> — <?= e($r['title']) ?></span></button><?php endif; ?></form></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
