<?php
/**
 * IQSkool — exams (/exam-manager/exams, ?code= to edit): every exam with its level, prepared subjects, question pool,
 * blueprint and recent sittings; edit the public format and candidates line, CBT or paper, and whether it is offered.
 * Roles: exam-manager · Step 2.1 · em_exams(), em_exam_save()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/exam-manager/exams', function (array $user): void {
    $exams = em_exams();
    $edit = null;
    foreach ($exams as $e) {
        if ($e['code'] === ($_GET['code'] ?? '')) {
            $edit = $e;
        }
    }
    [$errors, $old] = form_state('exam-manager'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('examprep.em_exams')) ?></h2><p class="muted"><?= e(t('examprep.em_exams_lead')) ?></p>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('examprep.em_exams')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('examprep.em_exam')) ?></th><th scope="col"><?= e(t('examprep.em_level')) ?></th><th scope="col"><?= e(t('examprep.em_subjects')) ?></th>
        <th scope="col"><?= e(t('examprep.em_items')) ?></th><th scope="col"><?= e(t('examprep.em_sittings')) ?></th><th scope="col"><span class="visually-hidden"><?= e(t('examprep.em_edit')) ?></span></th></tr></thead>
      <tbody><?php foreach ($exams as $e): ?><tr>
        <th scope="row"><?= e($e['name']) ?><br><small class="muted"><?= e($e['full_name']) ?></small><?= (int) $e['active'] ? '' : ' <span class="chip">' . e(t('examprep.em_hidden')) . '</span>' ?></th>
        <td><?= e($e['level_name']) ?></td><td><?= e($e['subjects'] === [] ? '—' : implode(', ', array_column($e['subjects'], 'title'))) ?></td>
        <td><?= e((string) $e['pool']) ?></td><td><?= e($e['sittings_30d'] . ($e['avg_pct_30d'] !== null ? ' · ' . $e['avg_pct_30d'] . '%' : '')) ?></td>
        <td><a class="btn btn--ghost btn--sm" href="/exam-manager/exams?code=<?= e(rawurlencode($e['code'])) ?>#em-edit"><?= e(t('examprep.em_edit')) ?><span class="visually-hidden"> — <?= e($e['name']) ?></span></a></td>
      </tr><?php endforeach; ?></tbody></table></div></section>
  <?php if ($edit): $v = $old !== [] ? $old : $edit; ?>
  <section class="panel" id="em-edit" aria-labelledby="em-edit-h"><h2 class="panel__title" id="em-edit-h"><?= e($edit['name']) ?></h2>
    <form class="form" method="post" action="/handlers/exam-manager-save" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="exam"><input type="hidden" name="code" value="<?= e($edit['code']) ?>">
      <?php view('partials/field', ['name' => 'format', 'label' => t('examprep.em_format'), 'errors' => $errors, 'old' => $v]); ?>
      <?php view('partials/field', ['name' => 'candidates', 'label' => t('examprep.em_candidates'), 'errors' => $errors, 'old' => $v]); ?>
      <?php view('partials/form-field', ['name' => 'is_cbt', 'label' => t('examprep.em_is_cbt'), 'type' => 'checkbox', 'errors' => $errors, 'old' => ['is_cbt' => (int) $v['is_cbt'] ? '1' : '']]); ?>
      <?php view('partials/form-field', ['name' => 'active', 'label' => t('examprep.em_active'), 'type' => 'checkbox', 'errors' => $errors, 'old' => ['active' => (int) $v['active'] ? '1' : '']]); ?>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('examprep.em_save')) ?></button><a class="btn btn--ghost" href="/exam-manager/exams"><?= e(t('teach.cancel')) ?></a></p>
    </form></section>
  <?php endif; ?>
<?php });
