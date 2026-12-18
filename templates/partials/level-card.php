<?php
/**
 * StudyMate level card (public /studymate and anywhere a level is offered). Vars: $level (row from curriculum_levels():
 * code, name, classes, min_age, max_age, summary, subjects), $href? (default /studymate/<code>), $current? (marks the
 * learner's own level). The whole card is one link. Step 0.5
 */
declare(strict_types=1);
$href ??= '/studymate/' . $level['code'];
?>
<a class="card level-card<?= !empty($current) ? ' level-card--current' : '' ?>" href="<?= e($href) ?>"<?= !empty($current) ? ' aria-current="true"' : '' ?>>
  <h3 class="card__title"><?= e($level['name']) ?></h3>
  <p class="card__eyebrow"><?= e($level['classes']) ?> · <?= e(t('common.ages', ['min' => $level['min_age'], 'max' => $level['max_age']])) ?></p>
  <?php if (!empty($level['summary'])): ?><p><?= e($level['summary']) ?></p><?php endif; ?>
  <p class="card__meta muted"><?= e(count($level['subjects'] ?? [])) ?> <?= e(mb_strtolower(t('marketing.level.subjects'))) ?><?= !empty($current) ? ' · ' . e(t('learner.your_level')) : '' ?></p>
</a>
