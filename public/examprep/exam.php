<?php
/**
 * IQSkool — public exam page (/examprep/exam?slug=): format, candidates, level, how ExamPrep helps.
 * Roles: public · Step 0.6 · Data: ep_exams
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$code = (string) ($_GET['slug'] ?? '');
$exam = preg_match('/^[a-z0-9-]{2,30}$/', $code) ? site_safe(fn () => examprep_exam($code), null) : null;
if ($exam === null) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
public_page(['key' => 'exam', 'title' => $exam['name'] . ' practice — ExamPrep | IQSkool', 'description' => $exam['full_name'] . ': ' . t('marketing.examprep.hero.subtitle')], function () use ($exam): void { ?>
<section class="hero hero--module hero--examprep"><div class="container">
  <?php view('partials/breadcrumbs', ['items' => [['ExamPrep', '/examprep'], [$exam['name']]]]); ?>
  <h1><?= e($exam['name']) ?></h1>
  <p class="lead"><?= e($exam['full_name']) ?></p>
  <table class="table"><tbody>
    <tr><th scope="row"><?= e(t('marketing.exam.candidates')) ?></th><td><?= e($exam['candidates']) ?></td></tr>
    <tr><th scope="row"><?= e(t('marketing.exam.format')) ?></th><td><?= e($exam['format']) ?><?= $exam['is_cbt'] ? ' — ' . e(t('marketing.exam.cbt')) : '' ?></td></tr>
    <tr><th scope="row"><?= e(t('marketing.exam.level')) ?></th><td><a href="/studymate/<?= e($exam['level_code']) ?>"><?= e($exam['level_name']) ?></a></td></tr>
  </tbody></table>
  <p class="muted"><?= e(t('marketing.examprep.verify')) ?></p>
</div></section>
<section class="section"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.module.features_title')]); view('partials/feature-grid', ['items' => t_list('marketing.examprep.features')]); ?>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
