<?php
/**
 * IQSkool — StudyMate landing page (/studymate) with the four levels from cur_levels.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (studymate)
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$levels = site_safe(fn () => curriculum_levels(), []);
public_page(['key' => 'studymate', 'title' => t('marketing.studymate.meta.title'), 'description' => t('marketing.studymate.meta.description')], function () use ($levels): void {
    view('sections/module-landing', ['code' => 'studymate', 'copyKey' => 'studymate', 'extra' => function () use ($levels): void { ?>
<section class="section section--alt"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.studymate.levels_title')]); ?>
  <?php if ($levels === []): view('partials/empty-state', ['text' => t('common.db_down')]); else: ?>
  <div class="grid grid--4">
    <?php foreach ($levels as $level): ?>
      <a class="card" href="/studymate/<?= e($level['code']) ?>">
        <h3 class="card__title"><?= e($level['name']) ?></h3>
        <p class="card__eyebrow"><?= e($level['classes']) ?> · <?= e(t('common.ages', ['min' => $level['min_age'], 'max' => $level['max_age']])) ?></p>
        <p><?= e($level['summary']) ?></p>
        <p class="card__meta muted"><?= e(count($level['subjects'])) ?> <?= e(strtolower(t('marketing.level.subjects'))) ?></p>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php }]);
});
