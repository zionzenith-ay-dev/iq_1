<?php
/** IQSkool — teacher classes (/teach/classes): classes with learner counts and join codes; create a class. Roles: teacher · Steps 0.7 / 1.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/classes', function (array $user): void {
    $orgs = class_orgs_for($user['id']);
    $classes = classes_for($user['id']);
    [$errors, $old] = form_state('class-create'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('classroom.classes_title')) ?></h2><p class="muted"><?= e(t('classroom.classes_lead')) ?></p>
    <?php if ($classes === []): ?><p class="muted"><?= e(t('classroom.none')) ?></p><?php else: ?><ul class="list-plain">
    <?php foreach ($classes as $c): ?><li class="row-card"><span><strong><?= e($c['name']) ?></strong> · <?= e($c['org_name']) ?><br><small class="muted"><?= e(t('classroom.learners_n', ['n' => $c['learners']])) ?> · <?= e(t('classroom.code')) ?>: <code><?= e($c['code'] ?? t('classroom.code_none')) ?></code></small></span>
      <a class="btn btn--secondary btn--sm" href="/teach/class?id=<?= e($c['id']) ?>"><?= e(t('classroom.open')) ?></a></li><?php endforeach; ?></ul><?php endif; ?></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('classroom.new_class')) ?></h2>
    <?php if ($orgs === []): ?><p class="muted"><?= e(t('classroom.no_school')) ?></p><?php else: ?>
    <form class="form" method="post" action="/handlers/class-create"><?= csrf_field() ?>
      <?php view('partials/field', ['name' => 'org_id', 'label' => t('classroom.school'), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'options' => $orgs, 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'name', 'label' => t('classroom.name'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?><p class="field__hint"><?= e(t('classroom.name_hint')) ?></p>
      <?php view('partials/field', ['name' => 'class_level', 'label' => t('classroom.level'), 'type' => 'select', 'errors' => $errors, 'old' => $old,
          'options' => ['' => t('classroom.level_any')] + array_column(curriculum_levels(), 'name', 'code')]); ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('classroom.create')) ?></button></div>
    </form><?php endif; ?></section>
<?php });
