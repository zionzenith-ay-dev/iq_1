<?php
/**
 * IQSkool — StudyMate landing page (/studymate): the class categories (#levels, in place of "What you get") — Elementary,
 * Junior High School, Senior High School and A'Level, each with its classes, ages and subjects from cur_levels — then
 * inside every topic (photo beside the four steps: learn, practise, quiz, review), the curricula topics map to (cur_frameworks), how it works and questions.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (studymate)
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$levels = site_safe(fn () => curriculum_levels(), []);
$frameworks = site_safe(fn () => curriculum_frameworks(), []);
public_page(['key' => 'studymate', 'title' => t('marketing.studymate.meta.title'), 'description' => t('marketing.studymate.meta.description')], function () use ($levels, $frameworks): void {
    $categories = function () use ($levels): void { view('partials/class-categories', ['levels' => $levels]); };
    view('sections/module-landing', ['code' => 'studymate', 'copyKey' => 'studymate', 'replaceFeatures' => $categories, 'extra' => function () use ($frameworks): void { ?>
<section class="section" id="inside" aria-labelledby="h-inside"><div class="container">
  <div class="section-head section-head--center"><h2 id="h-inside"><?= e(t('marketing.studymate.inside_title')) ?></h2></div>
  <div class="inside-split">
    <figure class="inside-split__media"><?php view('partials/photo', page_photo('studymate-inside', t('marketing.studymate.inside_image_alt'))); ?></figure>
    <ol class="inside-steps inside-steps--two">
      <?php foreach (t_list('marketing.studymate.inside') as $i => $step): ?>
        <li class="inside-steps__item"><span class="inside-steps__n" aria-hidden="true"><?= $i + 1 ?></span><h3><?= e($step['title']) ?></h3><p><?= e($step['text']) ?></p></li>
      <?php endforeach; ?>
    </ol>
  </div>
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
