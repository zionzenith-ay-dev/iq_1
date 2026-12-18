<?php
/**
 * Module header band (PL-086), the same layout as the TechKids header: eyebrow, title, lead, the learner's numbers and
 * the module's tabs, in the module's own colours. Used on ExamPrep, eTutoring and MindGames learner pages.
 * Vars: $theme (examprep|etutor|mindgames), $icon, $eyebrow, $title, $lead?, $stats? (list of [label, value]),
 *       $tabs (list of [key, href, icon, label]), $active?, $tabsLabel
 */
declare(strict_types=1);
$hid = 'mod-head-' . preg_replace('/[^a-z]/', '', (string) $theme);
?>
<section class="tk-head mod-head mod-head--<?= e($theme) ?>" aria-labelledby="<?= e($hid) ?>">
  <div class="tk-head__text">
    <p class="tk-head__eyebrow"><?= icon($icon) ?> <?= e($eyebrow) ?></p>
    <h2 class="tk-head__title" id="<?= e($hid) ?>"><?= e($title) ?></h2>
    <?php if (!empty($lead)): ?><p class="tk-head__lead"><?= e($lead) ?></p><?php endif; ?>
  </div>
  <?php if (!empty($stats)): ?>
  <dl class="tk-head__stats">
    <?php foreach ($stats as [$label, $value]): ?><div class="tk-stat"><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?>
  </dl>
  <?php endif; ?>
  <?php if (!empty($tabs)): ?>
  <nav class="tk-tabs" aria-label="<?= e($tabsLabel) ?>">
    <?php foreach ($tabs as [$key, $href, $ic, $label]): ?>
      <a href="<?= e($href) ?>"<?= ($active ?? '') === $key ? ' aria-current="page"' : '' ?>><?= icon($ic) ?> <?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>
</section>
