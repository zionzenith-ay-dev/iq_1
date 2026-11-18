<?php /** Audience page body. Vars: $key (parents|schools|teachers) */ declare(strict_types=1); $c = 'marketing.' . $key; ?>
<section class="section"><div class="container">
  <h1><?= e(t("$c.title")) ?></h1>
  <div class="grid grid--2 audience">
    <div class="card"><h2><?= e(t('marketing.audience.problems_title')) ?></h2><?php view('partials/checklist', ['items' => t_list("$c.problems"), 'variant' => 'problem']); ?></div>
    <div class="card card--accent"><h2><?= e(t('marketing.audience.solutions_title')) ?></h2><?php view('partials/checklist', ['items' => t_list("$c.solutions")]); ?></div>
  </div>
  <h2><?= e(t('marketing.audience.steps_title')) ?></h2>
  <?php view('partials/steps', ['items' => t_list("$c.steps")]); ?>
</div></section>
