<?php
/**
 * IQSkool — approvals (/parent/approvals): classes that added the parent's child and wait for the parent. Approving
 * lets the teacher see the child's progress (and records a class_link consent); declining removes the child from the
 * class. Posts to /handlers/parent-approval. Roles: parent · Step 1.5 · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/approvals', function (array $user): void {
    $items = parent_approvals($user); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('parent.ap_title')) ?></h2><p class="muted"><?= e(t('parent.ap_lead')) ?></p></section>
  <?php if ($items === []): ?>
    <section class="panel panel--empty"><?= icon('check', 'panel__empty-icon') ?><p><?= e(t('parent.ap_none')) ?></p></section>
  <?php endif; ?>
  <ul class="list-plain">
  <?php foreach ($items as $a): ?>
    <li class="row-card">
      <span><strong><?= e(t('parent.ap_row', ['child' => $a['child_name'], 'class' => $a['class_name'], 'school' => $a['school_name']])) ?></strong>
        <?php if ($a['teacher_name']): ?><br><small class="muted"><?= e(t('parent.ap_teacher', ['name' => $a['teacher_name']])) ?> · <?= e(format_date((string) $a['created_at'])) ?></small><?php endif; ?></span>
      <form class="form-actions" method="post" action="/handlers/parent-approval"><?= csrf_field() ?>
        <input type="hidden" name="class" value="<?= e($a['class_id']) ?>"><input type="hidden" name="child" value="<?= e($a['learner_id']) ?>">
        <button class="btn btn--primary btn--sm" type="submit" name="decision" value="approve"><?= e(t('parent.ap_approve')) ?><span class="visually-hidden"> — <?= e($a['child_name'] . ', ' . $a['class_name']) ?></span></button>
        <button class="btn btn--secondary btn--sm" type="submit" name="decision" value="decline"><?= e(t('parent.ap_decline')) ?><span class="visually-hidden"> — <?= e($a['child_name'] . ', ' . $a['class_name']) ?></span></button>
      </form>
    </li>
  <?php endforeach; ?>
  </ul>
<?php });
