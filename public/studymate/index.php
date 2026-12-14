<?php
/**
 * IQSkool — StudyMate landing page (/studymate): what you get, inside every topic (learn, practise, quiz, review), the
 * four levels from cur_levels, the curricula topics map to (cur_frameworks), how it works and questions.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (studymate)
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$levels = site_safe(fn () => curriculum_levels(), []);
$frameworks = site_safe(fn () => curriculum_frameworks(), []);
public_page(['key' => 'studymate', 'title' => t('marketing.studymate.meta.title'), 'description' => t('marketing.studymate.meta.description')], function () use ($levels, $frameworks): void {
    view('sections/module-landing', ['code' => 'studymate', 'copyKey' => 'studymate', 'extra' => function () use ($levels, $frameworks): void { ?>
<section class="section" id="inside" aria-labelledby="h-inside"><div class="container">
  <div class="section-head section-head--center"><h2 id="h-inside"><?= e(t('marketing.studymate.inside_title')) ?></h2></div>
  <ol class="inside-steps">
    <?php foreach (t_list('marketing.studymate.inside') as $i => $step): ?>
      <li class="inside-steps__item"><span class="inside-steps__n" aria-hidden="true"><?= $i + 1 ?></span><h3><?= e($step['title']) ?></h3><p><?= e($step['text']) ?></p></li>
    <?php endforeach; ?>
  </ol>
</div></section>
<section class="section section--alt" id="levels"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.studymate.levels_title')]); ?>
  <?php if ($levels === []): view('partials/empty-state', ['text' => t('common.db_down')]); else: ?>
  <div class="grid grid--4">
    <?php foreach ($levels as $level): ?>
      <?php view('partials/level-card', ['level' => $level]); ?>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php if ($frameworks !== []): ?>
<section class="section" id="curricula" aria-labelledby="h-curricula"><div class="container">
  <div class="section-head section-head--center"><h2 id="h-curricula"><?= e(t('marketing.studymate.curricula_title')) ?></h2><p class="lead"><?= e(t('marketing.studymate.curricula_text')) ?></p></div>
  <ul class="chip-list">
    <?php foreach ($frameworks as $f): ?><li class="chip-list__item"><?= e($f['name']) ?></li><?php endforeach; ?>
  </ul>
</div></section>
<?php endif; ?>
<?php }]);
});
