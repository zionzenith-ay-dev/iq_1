<?php
/** IQSkool — shared body for legal pages (included, not a URL). Expects $doc. */
declare(strict_types=1);

$content = t_list('legal.pages')[$doc];
public_page(['key' => 'legal', 'title' => $content['title'] . ' | IQSkool', 'description' => $content['summary'][0]], function () use ($content): void { ?>
<section class="section"><div class="container prose">
  <h1><?= e($content['title']) ?></h1>
  <p class="alert alert--warning"><?= e(t('legal.draft')) ?></p>
  <div class="card card--feature"><h2 class="card__title"><?= e(t('legal.summary_title')) ?></h2><?php view('partials/checklist', ['items' => $content['summary']]); ?></div>
  <?php foreach ($content['sections'] as $s): ?><h2><?= e($s['h']) ?></h2><p><?= e($s['p']) ?></p><?php endforeach; ?>
</div></section>
<?php });
