<?php
/**
 * IQSkool — Assignments (/learn/assignments): work teachers have set for the learner's classes, with due dates, best
 * score and completion. Roles: learner · Step 1.4 / 1.7 · Spec: includes/classroom_functions.php learner_assignments()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/learn/assignments', function (array $user): void {
    $profile = current_learner_profile();
    $rows = $profile ? learner_assignments($profile) : []; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.assignments_title')) ?></h2><p class="muted"><?= e(t('learner.assignments_lead')) ?></p>
    <?php if ($rows === []): ?><p><?= e(t('learner.assignments_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($rows as $a): ?>
      <li class="row-card"><span><strong><?= e($a['title']) ?></strong><br>
        <small class="muted"><?= e(t('learner.assignment_from', ['class' => $a['class_name']])) ?><?= $a['due_at'] ? ' · ' . e(t('learner.assignment_due', ['date' => format_date(substr($a['due_at'], 0, 10))])) : '' ?><?= $a['best_pct'] !== null ? ' · ' . e(t('learner.assignment_best', ['pct' => $a['best_pct']])) : '' ?></small>
        <?php if ($a['note']): ?><br><small><?= e($a['note']) ?></small><?php endif; ?></span>
        <span class="chips"><?php if ($a['completed_at']): ?><span class="chip chip--win"><?= e(t('learner.assignment_done')) ?></span>
          <?php elseif ($a['overdue']): ?><span class="chip chip--loss"><?= e(t('learner.assignment_overdue')) ?></span><?php endif; ?>
          <a class="btn btn--<?= $a['completed_at'] ? 'secondary' : 'primary' ?> btn--sm" href="<?= e($a['url']) ?>"><?= e(t($a['completed_at'] ? 'learner.assignment_again' : 'learner.assignment_open')) ?></a></span></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
<?php });
