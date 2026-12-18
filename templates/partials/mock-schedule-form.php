<?php
/** Schedule-a-mock form (national for exam managers, class for teachers). Vars: $exams [code=>name], $classes [id=>name], $scope, $errors, $old. Step 2.1 */
declare(strict_types=1);
if ($exams === []): ?><p class="muted"><?= e(t('examprep.sm_no_exams')) ?></p><?php return; endif; ?>
<form class="form" method="post" action="/handlers/mock-schedule" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="create"><input type="hidden" name="scope" value="<?= e($scope) ?>">
  <div class="grid grid--2">
    <?php view('partials/field', ['name' => 'exam_code', 'label' => t('examprep.em_exam'), 'type' => 'select', 'options' => $exams, 'errors' => $errors, 'old' => $old]); ?>
    <?php if ($scope === 'class'): ?><?php view('partials/field', ['name' => 'class_id', 'label' => t('teach.res_assign_class'), 'type' => 'select', 'options' => $classes, 'errors' => $errors, 'old' => $old]); ?><?php endif; ?>
    <?php view('partials/field', ['name' => 'title', 'label' => t('examprep.sm_title'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
    <?php view('partials/field', ['name' => 'opens_at', 'label' => t('examprep.sm_opens'), 'type' => 'datetime-local', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
    <?php view('partials/field', ['name' => 'closes_at', 'label' => t('examprep.sm_closes'), 'type' => 'datetime-local', 'errors' => $errors, 'old' => $old, 'required' => true, 'hint' => t('examprep.sm_time_hint')]); ?>
  </div>
  <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('examprep.sm_schedule')) ?></button></p>
</form>
