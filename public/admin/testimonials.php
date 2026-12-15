<?php
/**
 * IQSkool — testimonials (/admin/testimonials): add, edit, order, archive and restore the parent and student
 * testimonials on public pages (mkt_testimonials, first on /ednet). Samples are labelled on the page; a real one needs
 * the person's written consent. Roles: admin · Step 0.6 · PL-070
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/testimonials', function (array $user): void {
    [$errors, $old] = form_state('testimonial');
    $rows = testimonials_all();
    $editing = null;
    foreach ($rows as $r) {
        if ($r['id'] === (string) ($_GET['edit'] ?? '')) {
            $editing = $r;
        }
    }
    if ($old === [] && $editing !== null) {
        $old = ['id' => $editing['id'], 'quote' => $editing['quote'], 'who' => $editing['who'], 'place' => $editing['place'], 'audience' => $editing['audience'],
                'page' => $editing['page'], 'sort_order' => (string) $editing['sort_order'], 'is_sample' => (int) $editing['is_sample'] === 1 ? '1' : '', 'consent' => $editing['consent_at'] ? '1' : ''];
    }
    if (!isset($old['quote'])) {
        $old += ['is_sample' => '1', 'audience' => 'parents', 'page' => 'ednet', 'sort_order' => '0'];
    }
    $states = (array) trans_raw('admin.ts_states');
    $audiences = (array) trans_raw('admin.ts_audiences');
    $onPage = count(array_filter($rows, fn ($r) => $r['status'] === 'active')); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('message') ?> <?= e(t('admin.ts_title')) ?></h2>
    <p class="muted"><?= e(t('admin.ts_lead')) ?></p>
    <p><span class="chip"><?= e(t('admin.ts_live_now', ['n' => $onPage])) ?></span> <a href="/ednet#h-testimonials"><?= e(t('admin.ts_pages.ednet')) ?></a></p>
  </section>
  <section class="panel" id="testimonial-form">
    <h2 class="panel__title"><?= e(t(($old['id'] ?? '') !== '' ? 'admin.ts_edit' : 'admin.ts_new')) ?></h2>
    <form class="form" method="post" action="/handlers/admin-testimonial"><?= csrf_field() ?><input type="hidden" name="action" value="save">
      <?php if (($old['id'] ?? '') !== ''): ?><input type="hidden" name="id" value="<?= e($old['id']) ?>"><?php endif; ?>
      <?php view('partials/field', ['name' => 'quote', 'label' => t('admin.ts_quote'), 'type' => 'textarea', 'required' => true, 'errors' => $errors, 'old' => $old]); ?>
      <div class="form-grid">
        <?php view('partials/field', ['name' => 'who', 'label' => t('admin.ts_who'), 'hint' => t('admin.ts_who_hint'), 'required' => true, 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'place', 'label' => t('admin.ts_place'), 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'audience', 'label' => t('admin.ts_audience'), 'type' => 'select', 'options' => $audiences, 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'page', 'label' => t('admin.ts_page'), 'type' => 'select', 'options' => (array) trans_raw('admin.ts_pages'), 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'sort_order', 'label' => t('admin.ts_order'), 'type' => 'number', 'hint' => t('admin.ts_order_hint'), 'errors' => $errors, 'old' => $old]); ?>
      </div>
      <label class="check"><input type="checkbox" name="is_sample" value="1"<?= !empty($old['is_sample']) ? ' checked' : '' ?>> <?= e(t('admin.ts_sample')) ?></label>
      <label class="check"><input type="checkbox" name="consent" value="1"<?= !empty($old['consent']) ? ' checked' : '' ?>> <?= e(t('admin.ts_consent')) ?></label>
      <?php if (isset($errors['consent'])): ?><p class="field__error" role="alert"><?= e($errors['consent']) ?></p><?php endif; ?>
      <button class="btn btn--primary" type="submit"><?= e(t('admin.ts_save')) ?></button>
    </form>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.ts_list')) ?></h2>
    <?php if ($rows === []): ?><p class="muted"><?= e(t('admin.ts_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $r): $state = $r['status'] === 'archived' ? 'archived' : ((int) $r['is_sample'] === 1 ? 'sample' : 'real'); ?>
      <li class="row-card"><span><span class="chip chip--<?= e($state) ?>"><?= e($states[$state]) ?></span> <span class="chip"><?= e($audiences[$r['audience']] ?? $r['audience']) ?></span>
        <strong>“<?= e($r['quote']) ?>”</strong>
        <br><small class="muted"><?= e($r['who']) ?><?= $r['place'] !== '' ? ', ' . e($r['place']) : '' ?> · <?= e(t('admin.ts_order')) ?> <?= (int) $r['sort_order'] ?><?= $r['consent_at'] ? ' · ' . e(t('admin.ts_consent_on', ['date' => format_date($r['consent_at'])])) : '' ?></small></span>
        <span class="row-card__actions">
          <a class="btn btn--secondary btn--sm" href="/admin/testimonials?edit=<?= e($r['id']) ?>#testimonial-form"><?= e(t('admin.ts_edit_btn')) ?><span class="visually-hidden"> — <?= e($r['who']) ?></span></a>
          <?php $act = $r['status'] === 'archived' ? 'restore' : 'archive'; ?>
          <form method="post" action="/handlers/admin-testimonial"><?= csrf_field() ?><input type="hidden" name="action" value="<?= e($act) ?>"><input type="hidden" name="id" value="<?= e($r['id']) ?>">
            <button class="btn btn--secondary btn--sm" type="submit"><?= e(t("admin.ts_$act")) ?><span class="visually-hidden"> — <?= e($r['who']) ?></span></button></form>
        </span></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
