<?php
/**
 * IQSkool — shared body for the four StudyMate level pages (included, not a URL; Nginx denies _*.php).
 * Expects $code (level code).
 */
declare(strict_types=1);

$level = site_safe(fn () => curriculum_level($code), null);
$exams = site_safe(fn () => array_values(array_filter(examprep_exams(), fn ($x) => $x['level_code'] === $code)), []);
if ($level === null && db_available()) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    return;
}
$title = $level ? $level['name'] . ' — StudyMate' : 'StudyMate';
public_page(['key' => 'studymate-level', 'title' => $title . ' | IQSkool', 'description' => $level['summary'] ?? t('marketing.studymate.meta.description')],
    function () use ($level, $exams): void { ?>
<section class="hero hero--module hero--studymate"><div class="container">
  <p class="eyebrow"><a href="/studymate">StudyMate</a></p>
  <?php if ($level === null): view('partials/empty-state', ['text' => t('common.db_down')]); else: ?>
  <h1><?= e($level['name']) ?></h1>
  <p class="lead"><?= e($level['summary']) ?></p>
  <p><strong><?= e(t('marketing.level.classes')) ?>:</strong> <?= e($level['classes']) ?> · <strong><?= e(t('marketing.level.ages')) ?>:</strong> <?= e($level['ages']) ?></p>
  <?php endif; ?>
</div></section>
<?php if ($level !== null): ?>
<section class="section"><div class="container grid grid--2">
  <div>
    <?php view('partials/section-head', ['title' => t('marketing.level.subjects')]); ?>
    <?php view('partials/checklist', ['items' => array_column($level['subjects'], 'name')]); ?>
  </div>
  <div>
    <?php view('partials/section-head', ['title' => t('marketing.level.exams')]); ?>
    <?php if ($exams === []): ?><p class="muted">—</p><?php else: ?>
      <ul class="checklist"><?php foreach ($exams as $x): ?><li><a href="/examprep/exam?slug=<?= e(rawurlencode($x['code'])) ?>"><?= e($x['name']) ?></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <?php view('partials/section-head', ['title' => t('marketing.module.how_title')]); view('partials/steps', ['items' => t_list('marketing.studymate.how')]); ?>
  </div>
</div></section>
<section class="section"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.level.subject_details')]); ?>
  <div class="grid grid--3"><?php foreach ($level['subjects'] as $sub): $c = sm_subject($level['code'], $sub['code']); if ($c === null) { continue; } ?>
    <details class="card"><summary><strong><?= e($c['title']) ?></strong> <span class="badge badge--<?= $c['status'] === 'full' ? 'own' : 'muted' ?>"><?= e(t('learner.status_' . $c['status'])) ?></span>
      <br><span class="muted"><?= e($c['summary']) ?></span></summary>
      <ol><?php foreach ($c['topics'] as $tp): ?><li><strong><?= e($tp['title']) ?></strong><?= !empty($tp['summary']) ? ' — ' . e($tp['summary']) : '' ?></li><?php endforeach; ?></ol>
    </details>
  <?php endforeach; ?></div>
  <p class="muted"><?= e(t('learner.price_free') . ' ' . t('learner.price_free_subject')) ?> <?= money_text(t('learner.price_family')) ?> <a href="/pricing-v2"><?= e(t('marketing.level.see_prices')) ?></a></p>
</div></section>
<?php endif;
    view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
