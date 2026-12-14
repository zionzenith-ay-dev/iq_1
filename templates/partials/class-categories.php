<?php
/**
 * StudyMate class categories (/studymate#levels): Elementary, Junior High School, Senior High School and A'Level.
 * Names, icons and taglines come from marketing.studymate.categories (keyed by cur_levels code); classes, ages, summary and
 * subjects come from cur_levels when the database is reachable, else from the copy. Each card links to /studymate/<code>.
 * Vars: $levels (curriculum_levels(), may be [])
 */
declare(strict_types=1);
$c = 'marketing.studymate.categories';
$byCode = array_column($levels, null, 'code');
?>
<section class="section class-cats" id="levels" aria-labelledby="h-levels"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-levels"><?= e(t("$c.title")) ?></h2>
    <p class="lead"><?= e(t("$c.lead")) ?></p>
  </div>
  <ul class="class-cats__grid">
    <?php foreach (t_list("$c.items") as $code => $item):
        $level = $byCode[$code] ?? null;
        $subjects = array_column($level['subjects'] ?? [], 'name');
        $shown = array_slice($subjects, 0, 4); ?>
    <li class="class-cat class-cat--<?= e($code) ?>">
      <div class="class-cat__band">
        <span class="class-cat__icon" aria-hidden="true"><?= icon($item['icon']) ?></span>
        <span class="class-cat__step"><?= e($item['step']) ?></span>
      </div>
      <div class="class-cat__body">
        <h3 class="class-cat__name"><?= e($item['name']) ?></h3>
        <p class="class-cat__meta"><?= e($level['classes'] ?? $item['classes']) ?> · <?= e(t('common.ages', ['min' => $level['min_age'] ?? $item['min_age'], 'max' => $level['max_age'] ?? $item['max_age']])) ?></p>
        <p class="class-cat__text"><?= e($item['text']) ?></p>
        <?php if ($shown !== []): ?>
        <ul class="class-cat__subjects" aria-label="<?= e(t("$c.subjects_label", ['name' => $item['name']])) ?>">
          <?php foreach ($shown as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
          <?php if (count($subjects) > count($shown)): ?><li class="class-cat__more"><?= e(t("$c.more", ['n' => count($subjects) - count($shown)])) ?></li><?php endif; ?>
        </ul>
        <?php endif; ?>
        <a class="class-cat__link" href="/studymate/<?= e($code) ?>"><?= e(t("$c.cta", ['name' => $item['name']])) ?> <span aria-hidden="true">→</span></a>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
</div></section>
