<?php
/** IQSkool — Resource Hub catalogue (/admin/resource-hub, ?edit=…|?new=1): items, safety and privacy review, licence keys. Roles: admin · Step 2.7 · SG-09 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/resource-hub', function (array $user): void {
    $statuses = (array) trans_raw('admin.rs_statuses');
    $f = (array) trans_raw('admin.rs_fields');
    $editId = (string) ($_GET['edit'] ?? '');
    $item = $editId !== '' ? db_one_item_for_admin($editId) : null;
    if ($item !== null || isset($_GET['new'])):
        [$errors, $old] = form_state('rs-item');
        $val = $old + ($item !== null ? $item + ['price' => $item['price_minor'] !== null ? intdiv((int) $item['price_minor'], 100) : ''] : ['min_age' => 5, 'max_age' => 18, 'licence' => 'iqskool']);
        $cats = array_column(rh_categories(), 'name', 'code'); ?>
  <section class="panel">
    <p><a href="/admin/resource-hub">← <?= e(t('admin.rs_back')) ?></a></p>
    <h2 class="panel__title"><?= e($item ? t('admin.rs_edit') . ': ' . $item['title'] : t('admin.rs_new')) ?></h2>
    <form class="form" method="post" action="/handlers/resource-item-save"><?= csrf_field() ?><?php if ($item): ?><input type="hidden" name="id" value="<?= e($item['id']) ?>"><?php endif; ?>
      <?php foreach (['title', 'slug', 'creator'] as $k) { view('partials/field', ['name' => $k, 'label' => $f[$k], 'errors' => $errors, 'old' => $val]); } ?>
      <?php view('partials/field', ['name' => 'summary', 'label' => $f['summary'], 'type' => 'textarea', 'errors' => $errors, 'old' => $val]); ?>
      <div class="field-row">
        <?php view('partials/field', ['name' => 'category_code', 'label' => $f['category_code'], 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => $cats]); ?>
        <?php view('partials/field', ['name' => 'ownership', 'label' => $f['ownership'], 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => (array) trans_raw('admin.rs_ownerships')]); ?>
        <?php view('partials/field', ['name' => 'format', 'label' => $f['format'], 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => array_combine(ADMIN_RS_FORMATS, ADMIN_RS_FORMATS)]); ?>
        <?php view('partials/field', ['name' => 'audience', 'label' => $f['audience'], 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => (array) trans_raw('admin.rs_audiences')]); ?>
        <?php view('partials/field', ['name' => 'min_age', 'label' => $f['min_age'], 'type' => 'number', 'errors' => $errors, 'old' => $val]); ?>
        <?php view('partials/field', ['name' => 'max_age', 'label' => $f['max_age'], 'type' => 'number', 'errors' => $errors, 'old' => $val]); ?>
        <?php view('partials/field', ['name' => 'included_in_tier', 'label' => $f['included_in_tier'], 'type' => 'select', 'errors' => $errors, 'old' => $val,
            'options' => ['' => t('admin.rs_none_tier'), 'free' => 'Free', 'pro' => 'Pro', 'elite' => 'Elite', 'genius' => 'Genius']]); ?>
        <?php view('partials/field', ['name' => 'price', 'label' => $f['price'], 'type' => 'number', 'errors' => $errors, 'old' => $val]); ?>
      </div>
      <?php view('partials/field', ['name' => 'affiliate_url', 'label' => $f['affiliate_url'], 'type' => 'url', 'errors' => $errors, 'old' => $val]); ?>
      <?php view('partials/field', ['name' => 'licence', 'label' => $f['licence'], 'errors' => $errors, 'old' => $val]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('admin.rs_save')) ?></button>
    </form>
  </section>
    <?php return; endif;
    $filters = ['status' => (string) ($_GET['status'] ?? ''), 'ownership' => (string) ($_GET['ownership'] ?? '')];
    $rows = admin_rs_items($filters); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('library') ?> <?= e(t('admin.rs_title')) ?></h2>
    <p class="muted"><?= e(t('admin.rs_lead')) ?></p>
    <form class="inline-form" method="get" action="/admin/resource-hub">
      <?php view('partials/field', ['name' => 'status', 'label' => t('admin.status'), 'type' => 'select', 'errors' => [], 'old' => $filters, 'options' => ['' => t('admin.any')] + $statuses]); ?>
      <?php view('partials/field', ['name' => 'ownership', 'label' => $f['ownership'], 'type' => 'select', 'errors' => [], 'old' => $filters, 'options' => ['' => t('admin.any')] + (array) trans_raw('admin.rs_ownerships')]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('admin.filter')) ?></button>
    </form>
    <p class="form-actions"><a class="btn btn--primary btn--sm" href="/admin/resource-hub?new=1"><?= e(t('admin.rs_new')) ?></a></p>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('admin.rs_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $r): ?>
      <li class="row-card"><span><span class="chip"><?= e($statuses[$r['status']]) ?></span> <strong><?= e($r['title']) ?></strong>
        <br><small class="muted"><?= e(t('admin.rs_ownerships.' . $r['ownership'])) ?> · <?= e($r['format']) ?> · <?= e($r['min_age']) ?>–<?= e($r['max_age']) ?>
          · <?= e(t('admin.rs_libraries')) ?>: <?= e($r['in_libraries']) ?><?= (int) $r['keys_total'] > 0 ? ' · ' . e(t('admin.rs_keys')) . ': ' . e($r['keys_total']) : '' ?>
          <?= $r['safety_reviewed_at'] ? ' · ' . e(t('admin.rs_reviewed', ['date' => format_date($r['safety_reviewed_at'])])) : '' ?></small></span>
        <span class="row-card__actions"><a class="btn btn--secondary btn--sm" href="/admin/resource-hub?edit=<?= e($r['id']) ?>"><?= e(t('admin.rs_edit')) ?><span class="visually-hidden"> — <?= e($r['title']) ?></span></a>
          <form method="post" action="/handlers/resource-item-review"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($r['id']) ?>">
            <?php foreach (['draft' => ['submit'], 'in_review' => ['approve', 'send_back'], 'coming_soon' => ['approve'], 'published' => ['send_back', 'retire'], 'retired' => []][$r['status']] as $d): ?>
              <button class="btn btn--<?= $d === 'approve' ? 'primary' : 'secondary' ?> btn--sm" type="submit" name="decision" value="<?= e($d) ?>"><?= e(t('admin.rs_' . $d)) ?><span class="visually-hidden"> — <?= e($r['title']) ?></span></button>
            <?php endforeach; ?></form></span></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
