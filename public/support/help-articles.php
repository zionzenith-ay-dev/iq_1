<?php
/** IQSkool — help articles (/support/help-articles): what the public help centre says, by category, with links. Roles: support · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/support/help-articles', function (array $user): void {
    $cats = (array) trans_raw('help.categories');
    $articles = sup_help_articles(); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('help') ?> <?= e(t('support.help_title')) ?></h2>
    <p class="muted"><?= e(t('support.help_lead')) ?></p>
    <p class="field__hint"><?= e(t('support.how_to_edit')) ?></p>
  </section>
  <?php foreach ($cats as $code => $label): ?>
  <section class="panel">
    <h3 class="panel__title"><?= e($label) ?></h3>
    <ul class="list-plain"><?php foreach ($articles as $a): if ($a['category'] !== $code) { continue; } ?>
      <li class="row-card"><span><strong><?= e($a['title']) ?></strong><br><small class="muted"><code><?= e($a['slug']) ?></code> · <?= e(t('support.paragraphs', ['n' => $a['paragraphs']])) ?></small></span>
        <a href="/help/article?slug=<?= e(rawurlencode($a['slug'])) ?>"><?= e(t('support.view')) ?><span class="visually-hidden"> — <?= e($a['title']) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
  <?php endforeach; ?>
<?php });
