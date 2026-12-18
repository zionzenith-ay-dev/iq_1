<?php
/**
 * TechKids header band (PL-085): title, a short lead, the learner's TechKids numbers and the TechKids tabs
 * (Courses · Code lab · Project board · Portfolio · Activity). Used on every learner TechKids page.
 * Vars: $active (courses|lab|project|portfolio|activity), $profile (?array), $title?, $lead?, $compact? (no stats)
 */
declare(strict_types=1);
$tabs = [
    'courses' => ['/learn/techkids', 'code'], 'lab' => ['/learn/techkids/lab', 'terminal'], 'project' => ['/learn/techkids/project', 'kanban'],
    'portfolio' => ['/learn/techkids/portfolio', 'folder'], 'activity' => ['/learn/techkids/activity', 'activity'],
];
$labels = (array) trans_raw('learner.tk_tabs');
$stats = empty($compact) ? tk_stats($profile ?? null) : null;
?>
<section class="tk-head" aria-labelledby="tk-head-title">
  <div class="tk-head__text">
    <p class="tk-head__eyebrow"><?= icon('code') ?> <?= e(t('learner.tk_eyebrow')) ?></p>
    <h2 class="tk-head__title" id="tk-head-title"><?= e($title ?? t('learner.tk_title')) ?></h2>
    <?php if (!empty($lead)): ?><p class="tk-head__lead"><?= e($lead) ?></p><?php endif; ?>
  </div>
  <?php if ($stats !== null): ?>
  <dl class="tk-head__stats">
    <?php foreach (['courses', 'modules', 'projects', 'pages', 'portfolio'] as $k): ?>
      <div class="tk-stat"><dt><?= e(t('learner.tk_stat_' . $k)) ?></dt><dd><?= e($stats[$k] + ($k === 'courses' ? $stats['completed'] : 0)) ?></dd></div>
    <?php endforeach; ?>
  </dl>
  <?php endif; ?>
  <nav class="tk-tabs" aria-label="<?= e(t('learner.tk_tabs_label')) ?>">
    <?php foreach ($tabs as $k => [$href, $ic]): ?>
      <a href="<?= e($href) ?>"<?= ($active ?? '') === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) ?> <?= e($labels[$k] ?? $k) ?></a>
    <?php endforeach; ?>
  </nav>
</section>
