<?php
/**
 * IQSkool — TechKids projects (/learn/techkids/project?id=): start a project (optionally from a course) and plan it on a
 * board — To do, Doing, Done. Cards move with arrow buttons, so it works by keyboard and screen reader (AX-11).
 * Roles: learner (Pro) · Step 1.3 · Spec: includes/techkids_functions.php tk_project_update()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/techkids/project', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $p = tk_project($profile, (string) ($_GET['id'] ?? ''));
    view('partials/tk-head', ['active' => 'project', 'profile' => $profile, 'title' => t('learner.tk_tabs.project'), 'compact' => true]);
    if ($p === null) {
        [$errors, $old] = form_state('tk-project');
        $projects = tk_projects_for($profile);
        $courses = array_column(techkids_courses(), 'title', 'slug'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.projects_title')) ?></h2><p class="muted"><?= e(t('learner.projects_lead')) ?></p>
    <?php if ($projects === []): ?><p><?= e(t('learner.project_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($projects as $pr): ?>
      <li class="row-card"><span><strong><?= e($pr['title']) ?></strong><br><small class="muted"><?= e(t('learner.project_tasks', ['done' => $pr['done_tasks'], 'n' => $pr['tasks']])) ?><?= $pr['course_slug'] ? ' · ' . e($courses[$pr['course_slug']] ?? '') : '' ?></small></span>
        <span class="chips"><?php if ($pr['status'] === 'done'): ?><span class="chip chip--win"><?= e(t('learner.project_finished')) ?></span><?php endif; ?>
          <a class="btn btn--secondary btn--sm" href="/learn/techkids/project?id=<?= e($pr['id']) ?>"><?= e(t('learner.project_open_board')) ?></a></span></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
  <section class="panel" aria-labelledby="tk-new"><h2 class="panel__title" id="tk-new"><?= e(t('learner.project_new')) ?></h2>
    <form class="form" method="post" action="/handlers/techkids-project-create"><?= csrf_field() ?>
      <?php view('partials/field', ['name' => 'title', 'label' => t('learner.project_name'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'goal', 'label' => t('learner.project_goal'), 'type' => 'textarea', 'errors' => $errors, 'old' => $old]); ?>
      <?php view('partials/field', ['name' => 'course', 'label' => t('learner.project_course'), 'type' => 'select', 'errors' => $errors, 'old' => $old,
          'options' => ['' => t('learner.project_course_none')] + $courses]); ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('learner.project_create')) ?></button></div>
    </form></section>
<?php
        return;
    }
    $btn = function (string $action, array $task, string $label, string $icon) use ($p): string {
        return '<form method="post" action="/handlers/techkids-project-update" class="kanban__act">' . csrf_field()
            . '<input type="hidden" name="project" value="' . e($p['id']) . '"><input type="hidden" name="task" value="' . e($task['id']) . '">'
            . '<button class="btn btn--ghost btn--sm" type="submit" name="action" value="' . e($action) . '" aria-label="' . e(t($label, ['task' => $task['title']])) . '">' . e($icon) . '</button></form>';
    }; ?>
  <section class="panel" id="board"><p class="eyebrow"><a href="/learn/techkids/project"><?= e(t('learner.projects_title')) ?></a><?= $p['status'] === 'done' ? ' · ' . e(t('learner.project_finished')) : '' ?></p>
    <h2 class="panel__title"><?= e($p['title']) ?></h2><?php if ($p['goal']): ?><p><?= e($p['goal']) ?></p><?php endif; ?>
    <div class="kanban">
      <?php foreach (TK_COLUMNS as $ci => $col): ?>
        <section class="kanban__col" aria-labelledby="col-<?= e($col) ?>"><h3 id="col-<?= e($col) ?>"><?= e(t('learner.col_' . $col)) ?> <small class="muted">(<?= e(count($p['columns'][$col])) ?>)</small></h3>
          <?php if ($p['columns'][$col] === []): ?><p class="muted"><small><?= e(t('learner.col_empty')) ?></small></p><?php endif; ?>
          <ul class="list-plain"><?php foreach ($p['columns'][$col] as $k => $task): ?>
            <li class="kanban__card"><span><?= e($task['title']) ?></span>
              <span class="kanban__acts"><?= $ci > 0 ? $btn('left', $task, 'learner.task_left', '←') : '' ?><?= $k > 0 ? $btn('up', $task, 'learner.task_up', '↑') : '' ?>
                <?= $k < count($p['columns'][$col]) - 1 ? $btn('down', $task, 'learner.task_down', '↓') : '' ?><?= $ci < 2 ? $btn('right', $task, 'learner.task_right', '→') : '' ?>
                <?= $btn('delete', $task, 'learner.task_delete', '✕') ?></span></li>
          <?php endforeach; ?></ul></section>
      <?php endforeach; ?>
    </div>
    <form class="form form--inline" method="post" action="/handlers/techkids-project-update"><?= csrf_field() ?><input type="hidden" name="project" value="<?= e($p['id']) ?>">
      <div class="field"><label class="field__label" for="tk-task"><?= e(t('learner.task_title')) ?></label><input class="field__input" id="tk-task" name="title" maxlength="140" required></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit" name="action" value="add"><?= e(t('learner.task_add')) ?></button></div></form>
    <form class="form form--inline" method="post" action="/handlers/portfolio-visibility"><?= csrf_field() ?><input type="hidden" name="project" value="<?= e($p['id']) ?>">
      <div class="field"><label class="field__label" for="tk-vis"><?= e(t('learner.project_visibility')) ?></label>
        <select class="field__input" id="tk-vis" name="visibility"><option value="private"<?= $p['visibility'] === 'private' ? ' selected' : '' ?>><?= e(t('learner.vis_private')) ?></option>
          <option value="class"<?= $p['visibility'] === 'class' ? ' selected' : '' ?>><?= e(t('learner.vis_class')) ?></option></select></div>
      <div class="form-actions"><button class="btn btn--ghost btn--sm" type="submit"><?= e(t('learner.vis_save')) ?></button></div></form>
    <form method="post" action="/handlers/techkids-project-update" class="form-actions"><?= csrf_field() ?><input type="hidden" name="project" value="<?= e($p['id']) ?>">
      <button class="btn btn--primary" type="submit" name="action" value="<?= $p['status'] === 'done' ? 'reopen' : 'done' ?>"><?= e(t($p['status'] === 'done' ? 'learner.project_reopen' : 'learner.project_done')) ?></button>
      <?php if ($p['status'] === 'done'): ?><a class="btn btn--secondary" href="/learn/techkids/portfolio"><?= e(t('learner.portfolio_title')) ?></a><?php endif; ?></form>
  </section>
<?php });
