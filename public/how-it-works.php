<?php
/**
 * IQSkool — How it works (/how-it-works): the journey for learners, parents, teachers and schools.
 * Roles: public · Step 0.6
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'how', 'title' => t('marketing.how.meta.title'), 'description' => t('marketing.how.meta.description')], function (): void { ?>
<section class="section"><div class="container">
  <h1><?= e(t('marketing.how.title')) ?></h1>
  <div class="grid grid--2">
    <?php foreach (t_list('marketing.how.groups') as $g): ?>
      <div class="card"><h2 class="card__title"><?= e($g['title']) ?></h2><?php view('partials/steps', ['items' => $g['steps']]); ?></div>
    <?php endforeach; ?>
  </div>
  <p class="lead"><?= e(t('marketing.how.free')) ?></p>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
