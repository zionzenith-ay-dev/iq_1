<?php
/** IQSkool — broadcasts (/admin/broadcasts): announcements to an audience's notification centre, now or scheduled. Roles: admin · Step L.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/broadcasts', function (array $user): void {
    [$errors, $old] = form_state('broadcast');
    $audiences = (array) trans_raw('admin.audiences');
    $statuses = (array) trans_raw('admin.bc_statuses'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('megaphone') ?> <?= e(t('admin.bc_title')) ?></h2>
    <p class="muted"><?= e(t('admin.bc_lead')) ?></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.bc_new')) ?></h2>
    <form class="form" method="post" action="/handlers/admin-broadcast"><?= csrf_field() ?><input type="hidden" name="action" value="create">
      <?php view('partials/field', ['name' => 'title', 'label' => t('admin.bc_title_label'), 'required' => true, 'errors' => $errors, 'old' => $old]); ?>
      <?php view('partials/field', ['name' => 'body', 'label' => t('admin.bc_body_label'), 'type' => 'textarea', 'errors' => $errors, 'old' => $old]); ?>
      <?php view('partials/field', ['name' => 'link', 'label' => t('admin.bc_link_label'), 'errors' => $errors, 'old' => $old]); ?>
      <?php view('partials/field', ['name' => 'audience', 'label' => t('admin.bc_audience_label'), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'options' => $audiences]); ?>
      <label class="check"><input type="checkbox" name="child_safe" value="1"<?= !empty($old['child_safe']) ? ' checked' : '' ?>> <?= e(t('admin.bc_child_safe')) ?></label>
      <?php view('partials/field', ['name' => 'when', 'label' => t('admin.bc_when_label'), 'type' => 'datetime-local', 'errors' => $errors, 'old' => $old]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('admin.bc_send')) ?></button>
    </form>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.bc_history')) ?></h2>
    <?php $rows = admin_broadcasts(); if ($rows === []): ?><p class="muted"><?= e(t('admin.bc_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $b): ?>
      <li class="row-card"><span><span class="chip"><?= e($statuses[$b['status']]) ?></span> <strong><?= e($b['title']) ?></strong>
        <br><small class="muted"><?= e($audiences[$b['audience']] ?? $b['audience']) ?> · <?= e(format_date($b['scheduled_at'], 'j M Y H:i')) ?> UTC
          <?= $b['status'] === 'sent' ? ' · ' . e(t('admin.bc_sent_n', ['n' => $b['sent_count']])) : '' ?> · <?= e((string) $b['author']) ?></small></span>
        <?php if ($b['status'] === 'scheduled'): ?><form method="post" action="/handlers/admin-broadcast"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($b['id']) ?>">
          <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('admin.bc_cancel')) ?><span class="visually-hidden"> — <?= e($b['title']) ?></span></button></form><?php endif; ?></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
