<?php
/**
 * IQSkool — Class assignments (/teach/assignments?class=): set a StudyMate topic or TechKids module for a class and see
 * each learner's best score and completion. Roles: teacher (and school admins for their school's classes) · Step 1.7
 * Spec: docs/roles.md · includes/classroom_functions.php class_assignment_create()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/assignments', function (array $user): void {
    $classes = classes_for($user['id']);
    if ($classes === []) {
        echo '<section class="panel"><p>' . e(t('classroom.assign_no_classes')) . '</p><a class="btn btn--primary" href="/teach/classes">' . e(t('classroom.classes_title')) . '</a></section>';
        return;
    }
    $byId = array_column($classes, null, 'id');
    $current = $byId[(string) ($_GET['class'] ?? '')] ?? $classes[0];
    $work = class_assignable();
    [$errors, $old] = form_state('assignment-create'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('classroom.assignments_title')) ?></h2><p class="muted"><?= e(t('classroom.assignments_lead')) ?></p>
    <nav class="tabs-nav" aria-label="<?= e(t('classroom.assign_class')) ?>"><?php foreach ($classes as $c): ?>
      <a href="/teach/assignments?class=<?= e($c['id']) ?>"<?= $c['id'] === $current['id'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a><?php endforeach; ?></nav>
    <form class="form" method="post" action="/handlers/assignment-create"><?= csrf_field() ?>
      <input type="hidden" name="class_id" value="<?= e($current['id']) ?>">
      <div class="field<?= isset($errors['work']) ? ' has-error' : '' ?>"><label class="field__label" for="as-work"><?= e(t('classroom.assign_work')) ?></label>
        <select class="field__input" id="as-work" name="work" required<?= isset($errors['work']) ? ' aria-describedby="as-work-err" aria-invalid="true"' : '' ?>>
          <?php foreach ($work as $module => $items): ?><optgroup label="<?= e(t('classroom.assign_group_' . $module)) ?>">
            <?php foreach ($items as $ref => $label): ?><option value="<?= e("$module:$ref") ?>"<?= ($old['work'] ?? '') === "$module:$ref" ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
        </select><?php if (isset($errors['work'])): ?><p class="field__error" id="as-work-err"><?= e($errors['work']) ?></p><?php endif; ?></div>
      <?php view('partials/field', ['name' => 'due_on', 'label' => t('classroom.assign_due'), 'type' => 'date', 'errors' => $errors, 'old' => $old]); ?>
      <?php view('partials/field', ['name' => 'note', 'label' => t('classroom.assign_note'), 'type' => 'textarea', 'errors' => $errors, 'old' => $old]); ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('classroom.assign_submit')) ?></button></div>
    </form></section>
  <?php $list = class_assignments($current['id']); ?>
  <section class="panel" aria-labelledby="as-list"><h2 class="panel__title" id="as-list"><?= e($current['name']) ?></h2>
    <?php if ($list === []): ?><p class="muted"><?= e(t('classroom.assign_none')) ?></p><?php endif; ?>
    <?php foreach ($list as $a): ?>
      <details class="card"><summary><strong><?= e($a['title']) ?></strong> · <?= e(t('classroom.assign_done', ['done' => $a['done'], 'n' => $a['learners']])) ?> ·
          <?= e($a['due_at'] ? t('classroom.assign_due_on', ['date' => format_date(substr($a['due_at'], 0, 10))]) : t('classroom.assign_no_due')) ?></summary>
        <?php if ($a['note']): ?><p><?= e($a['note']) ?></p><?php endif; ?>
        <table class="table"><caption class="visually-hidden"><?= e(t('classroom.assign_results', ['title' => $a['title']])) ?></caption>
          <thead><tr><th scope="col"><?= e(t('classroom.assign_learner')) ?></th><th scope="col" class="num"><?= e(t('classroom.assign_best')) ?></th><th scope="col"><?= e(t('classroom.assign_status')) ?></th></tr></thead>
          <tbody><?php foreach (class_assignment_results($a['id']) as $r): ?>
            <tr><td><?= e($r['display_name']) ?></td><td class="num"><?= $r['best_pct'] === null ? '—' : e($r['best_pct'] . '%') ?></td>
              <td><span class="chip<?= $r['completed_at'] ? ' chip--win' : '' ?>"><?= e(t($r['completed_at'] ? 'classroom.assign_complete' : ($r['attempts'] ? 'classroom.assign_started' : 'classroom.assign_not_started'))) ?></span></td></tr>
          <?php endforeach; ?></tbody></table></details>
    <?php endforeach; ?></section>
<?php });
