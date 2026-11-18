<?php
/** IQSkool — About (/about): mission, values, story. Roles: public · Step 0.6 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'about', 'title' => t('marketing.about.meta.title'), 'description' => t('marketing.about.meta.description')], function (): void { ?>
<section class="section"><div class="container prose">
  <h1><?= e(t('marketing.about.title')) ?></h1>
  <p class="lead"><?= e(t('marketing.about.mission')) ?></p>
  <p><?= e(t('marketing.about.story')) ?></p>
</div></section>
<section class="section section--alt"><div class="container"><?php view('partials/feature-grid', ['items' => t_list('marketing.about.values')]); ?></div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
