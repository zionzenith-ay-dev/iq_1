<?php
/**
 * IQSkool — Teacher home (/teach): classes with learner counts and join codes, open assignments with completion, recent
 * lesson plans, CPD hours and appraisal. Roles: teacher · Step 0.8 · Spec: docs/roles.md §5
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach', function (array $user): void {
    $classes = classes_for($user['id']);
    $open = [];
    foreach ($classes as $c) {
        foreach (class_assignments($c['id']) as $a) {
            if ($a['status'] === 'open') {
                $open[] = $a + ['class_name' => $c['name']];
            }
        }
    }
    $plans = array_slice(en_lesson_plans_for($user['id']), 0, 3);
    $appraisals = appraisal_list_for_educator($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.home_title')) ?></h2><p class="muted"><?= e(t('teach.home_lead')) ?></p></section>
  <?php view('partials/school-invitations', ['user' => $user]); ?>
  <div class="grid grid--2">
    <section class="panel" aria-labelledby="th-classes"><h2 class="panel__title" id="th-classes"><?= e(t('teach.home_classes')) ?></h2>
      <?php if ($classes === []): ?><p class="muted"><?= e(t('teach.home_no_classes')) ?></p><?php else: ?>
      <ul class="list-plain"><?php foreach ($classes as $c): ?><li class="row-card"><span><strong><?= e($c['name']) ?></strong><br><small class="muted"><?= e(t('teach.home_learners', ['n' => $c['learners']])) ?><?= $c['code'] ? ' · ' . e(t('teach.home_code', ['code' => $c['code']])) : '' ?></small></span>
        <a class="btn btn--secondary btn--sm" href="/teach/class?id=<?= e($c['id']) ?>"><?= e(t('classroom.open')) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
      <p class="form-actions"><a class="btn btn--primary btn--sm" href="/teach/classes"><?= e(t('teach.home_new_class')) ?></a></p></section>
    <section class="panel" aria-labelledby="th-work"><h2 class="panel__title" id="th-work"><?= e(t('teach.home_assignments')) ?></h2>
      <?php if ($open === []): ?><p class="muted"><?= e(t('teach.home_no_assignments')) ?></p><?php else: ?>
      <ul class="list-plain"><?php foreach (array_slice($open, 0, 6) as $a): ?><li class="row-card"><span><strong><?= e($a['title']) ?></strong><br><small class="muted"><?= e($a['class_name']) ?> · <?= e(t('teach.home_done', ['done' => $a['done'], 'n' => $a['learners']])) ?></small></span>
        <a class="btn btn--secondary btn--sm" href="/teach/assignments?class=<?= e($a['class_id']) ?>"><?= e(t('teach.res_open')) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
      <p class="form-actions"><a class="btn btn--primary btn--sm" href="/teach/assignments"><?= e(t('teach.home_set_work')) ?></a></p></section>
    <section class="panel" aria-labelledby="th-plans"><h2 class="panel__title" id="th-plans"><?= e(t('teach.home_plans')) ?></h2>
      <?php if ($plans === []): ?><p class="muted"><?= e(t('teach.home_no_plans')) ?></p><?php else: ?>
      <ul class="list-plain"><?php foreach ($plans as $p): ?><li class="row-card"><span><strong><?= e($p['topic']) ?></strong></span><a class="btn btn--secondary btn--sm" href="/teach/lesson-plans?id=<?= e($p['id']) ?>"><?= e(t('teach.lp_edit')) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
      <p class="form-actions"><a class="btn btn--primary btn--sm" href="/teach/lesson-plans"><?= e(t('teach.home_new_plan')) ?></a> <a class="btn btn--ghost btn--sm" href="/teach/resources"><?= e(t('teach.res_title')) ?></a></p></section>
    <section class="panel" aria-labelledby="th-growth"><h2 class="panel__title" id="th-growth"><?= e(t('teach.home_growth')) ?></h2>
      <p><?= e(t('teach.home_cpd', ['h' => rtrim(rtrim(number_format(cpd_hours($user['id']), 1), '0'), '.')])) ?></p>
      <?php if ($appraisals !== []): $a = $appraisals[0]; ?><p><strong><?= e(t('teach.home_appraisal')) ?>:</strong> <?= e($a['cycle_name']) ?> · <?= e($a['org_name']) ?></p><?php endif; ?>
      <p class="form-actions"><a class="btn btn--secondary btn--sm" href="/courses"><?= e(t('parent.q_courses')) ?></a> <a class="btn btn--ghost btn--sm" href="/teach/appraisal"><?= e(t('teach.home_appraisal')) ?></a></p></section>
  </div>
<?php });
