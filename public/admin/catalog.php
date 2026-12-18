<?php
/** IQSkool — price book (/admin/catalog): current price of every product and term; changes start now and keep price history. Roles: admin · Step 0.10 · docs/billing.md §1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/catalog', function (array $user): void {
    $kinds = (array) trans_raw('admin.kinds'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('tag') ?> <?= e(t('admin.catalog_title')) ?></h2>
    <p class="muted"><?= e(t('admin.catalog_lead')) ?></p>
  </section>
  <?php foreach (admin_price_book() as $p): if ($p['prices'] === []) { continue; } ?>
  <section class="panel">
    <h3 class="panel__title"><?= e($p['name']) ?> <small class="muted">· <?= e($kinds[$p['kind']] ?? $p['kind']) ?> · <code><?= e($p['code']) ?></code><?= $p['active'] ? '' : ' · ' . e(t('admin.inactive')) ?></small></h3>
    <ul class="list-plain"><?php foreach ($p['prices'] as $pr): $id = 'price-' . $pr['price_id']; $n = (int) $pr['interval_count']; ?>
      <li class="row-card">
        <span><strong><?= e($n === 1 ? t('admin.month') : t('admin.months', ['n' => $n])) ?></strong> · <?= e($pr['region_code']) ?>
          <br><small class="muted"><?= e(format_money((int) $pr['amount_minor'])) ?> · <?= e(t('admin.from')) ?> <?= e(format_date($pr['active_from'])) ?></small></span>
        <form class="row-card__actions" method="post" action="/handlers/admin-price-save"><?= csrf_field() ?><input type="hidden" name="price" value="<?= e($pr['price_id']) ?>">
          <label class="visually-hidden" for="<?= e($id) ?>"><?= e(t('admin.price')) ?> — <?= e($p['name']) ?>, <?= e(t('admin.months', ['n' => $n])) ?></label>
          <input class="input-sm" id="<?= e($id) ?>" name="naira" type="number" min="1" max="5000000" step="1" inputmode="numeric" value="<?= e(intdiv((int) $pr['amount_minor'], 100)) ?>">
          <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('admin.save')) ?></button></form>
      </li>
    <?php endforeach; ?></ul>
  </section>
  <?php endforeach; ?>
<?php });
