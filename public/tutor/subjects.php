<?php
/** IQSkool — tutor StudyMate subjects (/tutor/subjects, ?id= to edit): drafts, review status, published subjects. Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/subjects', function (array $user): void {
    $e = market_eligibility($user['id']);
    [$errors, $old] = form_state('subject');
    $editing = isset($_GET['id']) ? db_one("SELECT * FROM en_tutor_subjects WHERE id = ? AND tutor_user_id = ? AND status IN ('draft','rejected')", [(string) $_GET['id'], $user['id']]) : null;
    if ($editing) {
        $old += ['id' => $editing['id'], 'title' => $editing['title'], 'level_code' => $editing['level_code'], 'exam_code' => $editing['exam_code'], 'summary' => $editing['summary'],
                 'units' => implode("\n", array_column(json_decode((string) $editing['units'], true) ?: [], 'title'))];
    }
    $levels = array_column(curriculum_levels(), 'name', 'code');
    $exams = ['' => '—'] + array_column(examprep_exams(), 'name', 'code'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.subjects_title')) ?></h2><p class="muted"><?= e(t('market.subjects_lead')) ?></p>
    <?php if (!$e['eligible']): ?><p class="alert alert--warning"><?= e(t('market.not_eligible_yet')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach (market_subjects_for_tutor($user['id']) as $s): ?>
      <li class="row-card"><span><strong><?= e($s['title']) ?></strong> <span class="chip"><?= e(t('market.subject_statuses.' . $s['status'])) ?></span><br>
        <small class="muted"><?= e($levels[$s['level_code']] ?? $s['level_code']) ?><?= $s['exam_code'] ? ' · ' . e(strtoupper($s['exam_code'])) : '' ?> · <?= e(t('market.units_n', ['n' => count(json_decode((string) $s['units'], true) ?: [])])) ?></small>
        <?php if ($s['review_note']): ?><br><small><?= e(t('market.review_note')) ?>: <?= e($s['review_note']) ?></small><?php endif; ?></span>
        <?php if (in_array($s['status'], ['draft', 'rejected'], true)): ?><a class="btn btn--secondary btn--sm" href="/tutor/subjects?id=<?= e($s['id']) ?>"><?= e(t('market.edit')) ?></a><?php endif; ?></li>
    <?php endforeach; ?></ul></section>
  <section class="panel"><h2 class="panel__title"><?= e($editing ? t('market.edit') : t('market.new_subject')) ?></h2>
    <form class="form" method="post" action="/handlers/tutor-subject-save"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($old['id'] ?? '') ?>">
      <?php view('partials/field', ['name' => 'title', 'label' => t('market.title'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <div class="field-row">
        <?php view('partials/field', ['name' => 'level_code', 'label' => t('market.level'), 'type' => 'select', 'options' => $levels, 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'exam_code', 'label' => t('market.exam'), 'type' => 'select', 'options' => $exams, 'errors' => $errors, 'old' => $old]); ?>
      </div>
      <?php view('partials/field', ['name' => 'summary', 'label' => t('market.summary'), 'type' => 'textarea', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'units', 'label' => t('market.units'), 'type' => 'textarea', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <div class="form-actions"><button class="btn btn--secondary" type="submit" name="action" value="save"><?= e(t('market.save_draft')) ?></button>
        <button class="btn btn--primary" type="submit" name="action" value="submit"><?= e(t('market.submit_review')) ?></button></div>
    </form></section>
<?php });
