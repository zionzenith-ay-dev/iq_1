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
<?php
  // PL-086: a few sample questions per subject (IQSkool practice items, not past papers) and the last real result with its source.
  $subs = site_safe(fn () => ep_mock_subjects($exam), []);
  $core = ['mathematics', 'english-language', 'english', 'basic-science', 'physics', 'biology'];
  usort($subs, fn ($a, $b) => (array_search($a['subject'], $core, true) === false ? 99 : array_search($a['subject'], $core, true)) <=> (array_search($b['subject'], $core, true) === false ? 99 : array_search($b['subject'], $core, true)));
  $subs = array_slice($subs, 0, 3);
  $real = site_safe(fn () => ep_real_results($exam['code']), []);
  if ($subs !== [] || $real !== []): ?>
<section class="section ep-pub"><div class="container">
  <?php view('partials/section-head', ['title' => t('examprep.samples_title'), 'intro' => t('examprep.samples_lead')]); ?>
  <?php if ($real !== []): $r = $real[0]; ?>
    <div class="ep-perf ep-pub__real"><div class="ep-perf__card ep-perf__card--real"><p class="ep-perf__label"><?= icon('award') ?> <?= e(t('examprep.perf_real')) ?></p>
      <dl class="ep-perf__nums"><div><dt><?= e($r['year']) ?></dt><dd><?= e(rtrim(rtrim(number_format((float) $r['pct'], 2), '0'), '.')) ?>%</dd></div></dl>
      <p class="ep-perf__note"><?= e($r['metric']) ?><?= isset($r['candidates']) ? ' · ' . e(t('examprep.perf_candidates', ['n' => number_format((int) $r['candidates'])])) : '' ?></p>
      <p class="ep-perf__src"><?= e(t('examprep.perf_source')) ?>: <a href="<?= e($r['url']) ?>" rel="noopener noreferrer" target="_blank"><?= e($r['source']) ?></a></p></div></div>
  <?php endif; ?>
  <?php foreach ($subs as $sb): $qs = site_safe(fn () => ep_samples($sb['level'], $sb['subject'], 2), []); if ($qs === []) { continue; } ?>
    <h3 class="ep-pub__subject"><?= e($sb['title']) ?></h3>
    <?php view('partials/ep-samples', ['samples' => $qs]); ?>
  <?php endforeach; ?>
  <p><a class="btn btn--primary" href="/learn/examprep/overview?exam=<?= e(rawurlencode($exam['code'])) ?>"><?= e(t('examprep.pub_more')) ?></a></p>
</div></section>
<?php endif; ?>
<section class="section"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.module.features_title')]); view('partials/feature-grid', ['items' => t_list('marketing.examprep.features')]); ?>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
