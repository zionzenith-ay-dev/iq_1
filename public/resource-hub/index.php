<?php
/**
 * IQSkool — Resource Hub catalogue (/resource-hub): eBooks, eWorkbooks, software, ed-tools and kits —
 * IQSkool's own items and partner picks. Filters by category and ownership (GET, no JS).
 * Rules: partner (affiliate) links are never shown here; detail pages show them to signed-in adults only.
 * Roles: public · Step 0.6 (library and purchases in 2.7) · Spec: docs/resource-hub.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$categories = site_safe(fn () => rh_categories(), []);
$category = in_array($_GET['category'] ?? '', array_column($categories, 'code'), true) ? $_GET['category'] : null;
$ownership = in_array($_GET['source'] ?? '', ['own', 'affiliate'], true) ? $_GET['source'] : null;
$items = site_safe(fn () => rh_items($category, $ownership), []);

public_page(['key' => 'resources', 'title' => t('marketing.resources.meta.title'), 'description' => t('marketing.resources.meta.description')],
    function () use ($categories, $items, $category, $ownership): void {
        view('sections/module-landing', ['code' => 'resources', 'copyKey' => 'resources', 'extra' => function () use ($categories, $items, $category, $ownership): void { ?>
<section class="section section--alt" id="catalogue"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.resources.categories_title')]); ?>
  <div class="grid grid--3">
    <?php foreach ($categories as $c): ?>
      <a class="card" href="/resource-hub?category=<?= e(rawurlencode($c['code'])) ?>#catalogue"<?= $category === $c['code'] ? ' aria-current="true"' : '' ?>>
        <h3 class="card__title"><?= e($c['name']) ?></h3><p><?= e($c['summary']) ?></p><p class="card__meta muted"><?= e((int) $c['items']) ?></p></a>
    <?php endforeach; ?>
  </div>
  <?php view('partials/section-head', ['title' => t('marketing.resources.items_title')]); ?>
  <form class="filter-bar" method="get" action="/resource-hub#catalogue">
    <?php if ($category !== null): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
    <div class="field"><label for="source"><?= e(t('marketing.resources.own')) ?> / <?= e(t('marketing.resources.affiliate')) ?></label>
      <select id="source" name="source"><option value="">—</option>
        <option value="own"<?= $ownership === 'own' ? ' selected' : '' ?>><?= e(t('marketing.resources.own')) ?></option>
        <option value="affiliate"<?= $ownership === 'affiliate' ? ' selected' : '' ?>><?= e(t('marketing.resources.affiliate')) ?></option>
      </select></div>
    <button class="btn btn--primary" type="submit"><?= e(t('marketing.course.filter')) ?></button>
  </form>
  <?php if ($items === []): view('partials/empty-state', ['text' => t('marketing.resources.empty'), 'url' => '/contact?topic=waitlist', 'label' => t('common.nav.waitlist')]); else: ?>
    <div class="grid grid--3"><?php foreach ($items as $item) { view('partials/resource-card', ['item' => $item]); } ?></div>
  <?php endif; ?>
  <p class="disclosure"><?= e(t('marketing.resources.disclosure')) ?></p>
</div></section>
<?php }]);
    });
