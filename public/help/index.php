<?php /** IQSkool — Help centre (/help): articles by category from lang/en/help.php. Roles: public · Step 0.6 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

public_page(['key' => 'help', 'title' => t('help.meta.title') . ' | IQSkool', 'description' => t('help.meta.description')], function (): void {
    $articles = t_list('help.articles'); ?>
<section class="section"><div class="container">
  <h1><?= e(t('help.title')) ?></h1>
  <p class="lead"><?= e(t('help.intro')) ?></p>
  <form class="filter-bar" method="get" action="/search"><div class="field"><label for="q"><?= e(t('common.actions.search')) ?></label><input id="q" name="q" type="search"></div><button class="btn btn--primary" type="submit"><?= e(t('common.actions.search')) ?></button></form>
  <div class="grid grid--2">
    <?php foreach (t_list('help.categories') as $cat => $label): ?>
      <div class="card"><h2 class="card__title"><?= e($label) ?></h2><ul>
        <?php foreach ($articles as $slug => $a): if ($a['category'] !== $cat) { continue; } ?>
          <li><a href="/help/article?slug=<?= e(rawurlencode($slug)) ?>"><?= e($a['title']) ?></a></li>
        <?php endforeach; ?>
      </ul></div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php });
