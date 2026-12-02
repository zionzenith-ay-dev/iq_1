<?php
/**
 * IQSkool — national mocks (/exam-manager/mocks, ?id= for results): schedule a mock window for an exam (every learner
 * preparing for it can sit it once in the window), cancel one, and see sittings, average and readiness spread.
 * Roles: exam-manager · Step 2.1 · ep_scheduled_create(), ep_scheduled_results()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/exam-manager/mocks', function (array $user): void {
    if (isset($_GET['id']) && ($r = ep_scheduled_results((string) $_GET['id'])) !== null && $r['mock']['scope'] === 'national') {
        view('partials/mock-results', ['r' => $r, 'back' => '/exam-manager/mocks']);
        return;
    }
    $mocks = ep_scheduled_list('national');
    $exams = [];
    foreach (em_exams() as $e) {
        if ($e['blueprint'] !== null && (int) $e['active'] === 1) {
            $exams[$e['code']] = $e['name'];
        }
    }
    [$errors, $old] = form_state('mock-schedule'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('examprep.em_mocks')) ?></h2><p class="muted"><?= e(t('examprep.sm_national_lead')) ?></p>
    <?php if ($mocks === []): ?><p class="muted"><?= e(t('examprep.sm_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($mocks as $m): ?>
      <li class="row-card"><span><a href="/exam-manager/mocks?id=<?= e($m['id']) ?>"><strong><?= e($m['title']) ?></strong></a> · <?= e($m['exam_name']) ?> <?= $m['status'] === 'cancelled' ? '<span class="chip">' . e(t('examprep.sm_cancelled')) . '</span>' : '' ?><br>
        <small class="muted"><?= e(t('examprep.sm_window', ['from' => format_date($m['opens_at'], 'j M Y, H:i'), 'to' => format_date($m['closes_at'], 'j M Y, H:i')])) ?> · <?= e(t('examprep.sm_sittings', ['n' => $m['sittings']])) ?><?= $m['avg_pct'] !== null ? ' · ' . e(t('examprep.sm_avg', ['pct' => $m['avg_pct']])) : '' ?></small></span>
        <?php if ($m['status'] === 'scheduled' && $m['closes_at'] > gmdate('Y-m-d H:i:s')): ?>
        <form method="post" action="/handlers/mock-schedule"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($m['id']) ?>"><input type="hidden" name="scope" value="national">
          <button class="btn btn--ghost btn--sm" type="submit" data-confirm="<?= e(t('examprep.sm_cancel_confirm')) ?>"><?= e(t('examprep.sm_cancel')) ?><span class="visually-hidden"> — <?= e($m['title']) ?></span></button></form><?php endif; ?></li>
    <?php endforeach; ?></ul></section>
  <section class="panel" aria-labelledby="sm-new"><h2 class="panel__title" id="sm-new"><?= e(t('examprep.sm_new')) ?></h2>
    <?php view('partials/mock-schedule-form', ['exams' => $exams, 'errors' => $errors, 'old' => $old, 'scope' => 'national', 'classes' => []]); ?></section>
<?php });
