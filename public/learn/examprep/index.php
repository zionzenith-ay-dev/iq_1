<?php
/**
 * IQSkool — ExamPrep hub (/learn/examprep): exams for the learner's level first, whether a mock is ready for each, and the
 * last score. Roles: learner · Step 2.1 · Spec: docs/ARCHITECTURE.md §8.3 · includes/examprep_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/examprep', function (array $user): void {
    $profile = current_learner_profile();
    $mine = sm_level_for_band($profile['band'] ?? null);
    $exams = examprep_exams();
    usort($exams, fn ($a, $b) => (int) ($b['level_code'] === $mine) <=> (int) ($a['level_code'] === $mine));
    $last = [];
    foreach ($profile ? ep_history($profile) : [] as $h) {
        if ($h['pct'] !== null && !isset($last[$h['exam_code']])) {
            $last[$h['exam_code']] = (int) $h['pct'];
        }
    } ?>
  <?php $open = $profile ? ep_scheduled_open_for($profile) : []; if ($open !== []): ?>
  <section class="panel" aria-labelledby="ep-sched"><h2 class="panel__title" id="ep-sched"><?= e(t('examprep.sm_open_title')) ?></h2>
    <ul class="list-plain"><?php foreach ($open as $m): ?>
      <li class="row-card"><span><strong><?= e($m['title']) ?></strong> · <?= e($m['exam_name']) ?><br><small class="muted"><?= e(t('examprep.sm_closes_at', ['date' => format_date($m['closes_at'], 'j M, H:i')])) ?></small></span>
        <?php if ($m['my_session']): ?><a class="btn btn--secondary btn--sm" href="/learn/examprep/report?session=<?= e($m['my_session']) ?>"><?= e(t('examprep.sm_your_result')) ?></a>
        <?php else: ?><form method="post" action="/handlers/examprep-cbt-start"><?= csrf_field() ?><input type="hidden" name="exam" value="<?= e($m['exam_code']) ?>"><input type="hidden" name="scheduled" value="<?= e($m['id']) ?>">
          <button class="btn btn--primary btn--sm" type="submit"><?= e(t('examprep.sm_start')) ?><span class="visually-hidden"> — <?= e($m['title']) ?></span></button></form><?php endif; ?></li>
    <?php endforeach; ?></ul></section>
  <?php endif; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('examprep.hub_title')) ?></h2><p class="muted"><?= e(t('examprep.hub_lead')) ?></p>
    <div class="grid grid--3">
      <?php foreach ($exams as $ex): $bp = ep_blueprint($ex); ?>
        <div class="card"><p class="eyebrow"><?= e($ex['level_name']) ?><?= $ex['level_code'] === $mine ? ' · ' . e(t('examprep.your_level')) : '' ?></p>
          <h3 class="card__title"><?= e($ex['name']) ?></h3>
          <p class="muted"><small><?= e($bp ? t('examprep.mock_ready', ['n' => $bp['items'], 'minutes' => $bp['minutes']]) : t('examprep.mock_soon')) ?></small></p>
          <?php if (isset($last[$ex['code']])): ?><p><span class="chip"><?= e(t('examprep.last_score', ['pct' => $last[$ex['code']]])) ?></span></p><?php endif; ?>
          <p class="form-actions"><?php if ($bp): ?><a class="btn btn--primary btn--sm" href="/learn/examprep/mocks?exam=<?= e(rawurlencode($ex['code'])) ?>"><?= e(t('examprep.open_mocks')) ?></a><?php endif; ?>
            <a class="btn btn--ghost btn--sm" href="/examprep/exam?code=<?= e(rawurlencode($ex['code'])) ?>"><?= e(t('examprep.exam_page')) ?></a></p></div>
      <?php endforeach; ?></div></section>
<?php });
