<?php /** IQSkool — Search (/search?q=): courses, subjects, exams, Resource Hub items. Roles: public · Step 0.6 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
$results = $q === '' ? [] : site_safe(fn () => site_search($q), []);
public_page(['key' => 'search', 'title' => t('marketing.search.meta.title'), 'description' => t('marketing.search.meta.description'), 'noindex' => $q !== ''], function () use ($q, $results): void { ?>
<section class="section"><div class="container prose">
  <h1><?= e(t('marketing.search.title')) ?></h1>
  <form class="filter-bar" method="get" action="/search" role="search">
    <div class="field"><label class="visually-hidden" for="q"><?= e(t('common.actions.search')) ?></label>
      <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="<?= e(t('marketing.search.placeholder')) ?>"></div>
    <button class="btn btn--primary" type="submit"><?= e(t('common.actions.search')) ?></button>
  </form>
  <?php if ($q !== ''): ?>
    <p role="status"><?= e($results === [] ? t('marketing.search.none', ['q' => $q]) : t('marketing.search.results', ['n' => count($results), 'q' => $q])) ?></p>
    <ul class="grid">
      <?php foreach ($results as $r): ?>
        <li><a class="card" href="<?= e($r['url']) ?>"><span class="badge"><?= e(t('marketing.search.types.' . $r['type'])) ?></span>
          <h2 class="card__title"><?= e($r['title']) ?></h2><?php if ($r['summary'] !== ''): ?><p><?= e($r['summary']) ?></p><?php endif; ?></a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div></section>
<?php });
