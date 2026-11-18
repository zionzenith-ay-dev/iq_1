<?php
/**
 * IQSkool — ExamPrep landing page (/examprep) with the exams covered.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (examprep) · Data: ep_exams
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$exams = site_safe(fn () => examprep_exams(), []);
public_page(['key' => 'examprep', 'title' => t('marketing.examprep.meta.title'), 'description' => t('marketing.examprep.meta.description')], function () use ($exams): void {
    view('sections/module-landing', ['code' => 'examprep', 'copyKey' => 'examprep', 'extra' => function () use ($exams): void { ?>
<section class="section section--alt"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.examprep.exams_title'), 'intro' => t('marketing.examprep.verify')]); ?>
  <?php if ($exams === []): view('partials/empty-state', ['text' => t('common.db_down')]); else: ?>
  <div class="grid grid--3">
    <?php foreach ($exams as $x): ?>
      <a class="card" href="/examprep/exam?slug=<?= e(rawurlencode($x['code'])) ?>">
        <?php if ($x['is_cbt']): ?><span class="badge badge--pro">CBT</span><?php endif; ?>
        <h3 class="card__title"><?= e($x['name']) ?></h3><p><?= e($x['full_name']) ?></p>
        <p class="card__meta muted"><?= e($x['level_name']) ?> · <?= e($x['candidates']) ?></p>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php }]);
});
