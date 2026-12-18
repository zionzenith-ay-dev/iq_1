<?php
/** IQSkool — eBooks and workbooks (/author/ebooks, ?new=1, ?edit=…): draft IQSkool Resource Hub items; admins review and publish. Roles: author · Step 2.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author/ebooks', function (array $user): void {
    $mine = author_ebooks($user);
    $edit = (string) ($_GET['edit'] ?? '');
    $item = $edit !== '' ? (array_values(array_filter($mine, fn ($x) => $x['id'] === $edit))[0] ?? null) : null;
    $statuses = (array) trans_raw('admin.rs_statuses');
    if ($item !== null || isset($_GET['new'])):
        [$errors, $old] = form_state('author-ebook');
        $f = (array) trans_raw('admin.rs_fields');
        $val = $old + ($item ? $item + ['price' => $item['price_minor'] !== null ? intdiv((int) $item['price_minor'], 100) : ''] : ['min_age' => 5, 'max_age' => 18, 'format' => 'epub', 'licence' => 'iqskool']); ?>
  <section class="panel">
    <p><a href="/author/ebooks">← <?= e(t('author.back')) ?></a></p>
    <h2 class="panel__title"><?= e($item ? $item['title'] : t('author.new_ebook')) ?></h2>
    <form class="form" method="post" action="/handlers/author-catalog-save"><?= csrf_field() ?><input type="hidden" name="kind" value="ebook"><input type="hidden" name="action" value="save">
      <?php if ($item): ?><input type="hidden" name="id" value="<?= e($item['id']) ?>"><?php endif; ?>
      <?php foreach (['title', 'slug'] as $k) { view('partials/field', ['name' => $k, 'label' => $f[$k], 'errors' => $errors, 'old' => $val]); } ?>
      <?php view('partials/field', ['name' => 'summary', 'label' => $f['summary'], 'type' => 'textarea', 'errors' => $errors, 'old' => $val]); ?>
      <div class="field-row">
        <?php view('partials/field', ['name' => 'category_code', 'label' => $f['category_code'], 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => array_column(rh_categories(), 'name', 'code')]); ?>
        <?php view('partials/field', ['name' => 'format', 'label' => $f['format'], 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => ['epub' => 'EPUB', 'pdf' => 'PDF']]); ?>
        <?php view('partials/field', ['name' => 'audience', 'label' => $f['audience'], 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => (array) trans_raw('admin.rs_audiences')]); ?>
        <?php view('partials/field', ['name' => 'included_in_tier', 'label' => $f['included_in_tier'], 'type' => 'select', 'errors' => $errors, 'old' => $val,
            'options' => ['' => t('admin.rs_none_tier'), 'free' => 'Free', 'pro' => 'Pro', 'elite' => 'Elite', 'genius' => 'Genius']]); ?>
        <?php view('partials/field', ['name' => 'min_age', 'label' => $f['min_age'], 'type' => 'number', 'errors' => $errors, 'old' => $val]); ?>
        <?php view('partials/field', ['name' => 'max_age', 'label' => $f['max_age'], 'type' => 'number', 'errors' => $errors, 'old' => $val]); ?>
        <?php view('partials/field', ['name' => 'price', 'label' => $f['price'], 'type' => 'number', 'errors' => $errors, 'old' => $val]); ?>
      </div>
      <input type="hidden" name="licence" value="iqskool">
      <button class="btn btn--primary" type="submit"><?= e(t('author.save')) ?></button>
    </form>
  </section>
    <?php return; endif; ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('book') ?> <?= e(t('author.ebooks_title')) ?></h2>
    <p class="muted"><?= e(t('author.ebooks_lead')) ?></p>
    <p class="form-actions"><a class="btn btn--primary btn--sm" href="/author/ebooks?new=1"><?= e(t('author.new_ebook')) ?></a></p>
  </section>
  <section class="panel">
    <?php if ($mine === []): ?><p class="muted"><?= e(t('author.no_ebooks')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($mine as $r): ?>
      <li class="row-card"><span><span class="chip"><?= e($statuses[$r['status']]) ?></span> <strong><?= e($r['title']) ?></strong>
        <br><small class="muted"><?= e(strtoupper($r['format'])) ?> · <?= e($r['min_age']) ?>–<?= e($r['max_age']) ?><?= $r['price_minor'] ? ' · ' . e(format_money((int) $r['price_minor'])) : '' ?></small></span>
        <span class="row-card__actions"><a class="btn btn--secondary btn--sm" href="/author/ebooks?edit=<?= e($r['id']) ?>"><?= e(t('author.edit')) ?><span class="visually-hidden"> — <?= e($r['title']) ?></span></a>
          <?php if ($r['status'] === 'draft'): ?><form method="post" action="/handlers/author-catalog-save"><?= csrf_field() ?><input type="hidden" name="kind" value="ebook"><input type="hidden" name="action" value="submit"><input type="hidden" name="id" value="<?= e($r['id']) ?>">
            <button class="btn btn--primary btn--sm" type="submit"><?= e(t('author.submit')) ?><span class="visually-hidden"> — <?= e($r['title']) ?></span></button></form><?php endif; ?></span></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
