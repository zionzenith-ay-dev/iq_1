<?php
/** IQSkool — read-only, printable lesson plan. Variables: $plan (with decoded body), $author (string|null). */
$levels = array_column(curriculum_levels(), 'name', 'code');
?>
<article class="lesson-plan">
  <p class="eyebrow"><?= e(implode(' · ', array_filter([$levels[$plan['class_level'] ?? ''] ?? null, $plan['subject'] ? ucwords(str_replace('-', ' ', $plan['subject'])) : null, t('examprep.minutes', ['n' => $plan['minutes']])]))) ?><?= $author ? ' · ' . e(t('teach.lp_by', ['name' => $author])) : '' ?></p>
  <h2 class="panel__title"><?= e($plan['topic']) ?></h2>
  <?php foreach (EN_LP_SECTIONS as $sec): if (trim((string) ($plan['body'][$sec] ?? '')) === '') { continue; } ?>
    <section><h3><?= e(t('teach.lp_' . $sec)) ?></h3><?php foreach (preg_split('/\n{2,}/', (string) $plan['body'][$sec]) ?: [] as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?></section>
  <?php endforeach; ?>
  <p class="form-actions no-print"><button class="btn btn--secondary btn--sm" type="button" data-print><?= e(t('teach.lp_print')) ?></button></p>
</article>
