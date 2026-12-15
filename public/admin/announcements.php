<?php
/**
 * IQSkool — announcement bar (/admin/announcements): add, schedule, edit, end and archive the announcements shown at
 * the top of public pages (ntf_announcements). Several can run at once and rotate; expired ones stay listed.
 * Roles: admin · Step 0.6 · PL-066
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/announcements', function (array $user): void {
    [$errors, $old] = form_state('announcement');
    $rows = announcements_all();
    $editing = null;
    $editId = (string) ($_GET['edit'] ?? '');
    foreach ($rows as $r) {
        if ($r['id'] === $editId) {
            $editing = $r;
        }
    }
    $local = fn (?string $dt) => $dt ? substr(str_replace(' ', 'T', $dt), 0, 16) : '';
    if ($old === [] && $editing !== null) {
        $old = ['id' => $editing['id'], 'message' => $editing['message'], 'link_url' => $editing['link_url'], 'link_text' => $editing['link_text'],
                'tone' => $editing['tone'], 'priority' => (string) $editing['priority'], 'starts_at' => $local($editing['starts_at']), 'ends_at' => $local($editing['ends_at'])];
    }
    $old += ['tone' => 'info', 'priority' => '0'];
    $states = (array) trans_raw('admin.an_states');
    $live = count(array_filter($rows, fn ($r) => $r['state'] === 'live')); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('megaphone') ?> <?= e(t('admin.an_title')) ?></h2>
    <p class="muted"><?= e(t('admin.an_lead')) ?></p>
    <p><span class="chip"><?= e(t('admin.an_live_now', ['n' => $live])) ?></span></p>
  </section>
  <section class="panel" id="announcement-form">
    <h2 class="panel__title"><?= e(t(($old['id'] ?? '') !== '' ? 'admin.an_edit' : 'admin.an_new')) ?></h2>
    <form class="form" method="post" action="/handlers/admin-announcement"><?= csrf_field() ?><input type="hidden" name="action" value="save">
      <?php if (($old['id'] ?? '') !== ''): ?><input type="hidden" name="id" value="<?= e($old['id']) ?>"><?php endif; ?>
      <?php view('partials/field', ['name' => 'message', 'label' => t('admin.an_message'), 'type' => 'textarea', 'required' => true, 'errors' => $errors, 'old' => $old]); ?>
      <div class="form-grid">
        <?php view('partials/field', ['name' => 'link_url', 'label' => t('admin.an_link_url'), 'hint' => t('admin.an_link_url_hint'), 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'link_text', 'label' => t('admin.an_link_text'), 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'tone', 'label' => t('admin.an_tone'), 'type' => 'select', 'options' => (array) trans_raw('admin.an_tones'), 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'priority', 'label' => t('admin.an_priority'), 'type' => 'number', 'hint' => t('admin.an_priority_hint'), 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'starts_at', 'label' => t('admin.an_starts'), 'type' => 'datetime-local', 'hint' => t('admin.an_starts_hint'), 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'ends_at', 'label' => t('admin.an_ends'), 'type' => 'datetime-local', 'hint' => t('admin.an_ends_hint'), 'errors' => $errors, 'old' => $old]); ?>
      </div>
      <button class="btn btn--primary" type="submit"><?= e(t('admin.an_save')) ?></button>
    </form>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.an_list')) ?></h2>
    <?php if ($rows === []): ?><p class="muted"><?= e(t('admin.an_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $a): ?>
      <li class="row-card"><span><span class="chip chip--<?= e($a['state']) ?>"><?= e($states[$a['state']]) ?></span> <strong><?= e($a['message']) ?></strong>
        <br><small class="muted"><?= e(t('admin.an_runs', ['start' => format_date($a['starts_at'], 'j M Y H:i'), 'end' => $a['ends_at'] ? format_date($a['ends_at'], 'j M Y H:i') : t('admin.an_no_end')])) ?> UTC
          · <?= e(t('admin.an_priority')) ?> <?= (int) $a['priority'] ?><?= $a['author'] ? ' · ' . e(t('admin.an_by', ['name' => $a['author']])) : '' ?></small></span>
        <span class="row-card__actions">
          <a class="btn btn--secondary btn--sm" href="/admin/announcements?edit=<?= e($a['id']) ?>#announcement-form"><?= e(t('admin.an_edit_btn')) ?><span class="visually-hidden"> — <?= e($a['message']) ?></span></a>
          <?php foreach (array_filter(['end' => $a['state'] === 'live', 'archive' => $a['state'] !== 'archived', 'restore' => $a['state'] === 'archived']) as $act => $_): ?>
          <form method="post" action="/handlers/admin-announcement"><?= csrf_field() ?><input type="hidden" name="action" value="<?= e($act) ?>"><input type="hidden" name="id" value="<?= e($a['id']) ?>">
            <button class="btn btn--secondary btn--sm" type="submit"><?= e(t($act === 'end' ? 'admin.an_end_now' : "admin.an_$act")) ?><span class="visually-hidden"> — <?= e($a['message']) ?></span></button></form>
          <?php endforeach; ?>
        </span></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
