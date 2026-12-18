<?php
/**
 * IQSkool — one class (/teach/class?id=): join code and how learners sign in, roster, add a learner with a picture
 * password (school-as-agent consent), make a new code. Roles: teacher · Steps 0.7 / 1.7
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/class', function (array $user): void {
    $class = class_for_user($user['id'], (string) ($_GET['id'] ?? ''));
    if ($class === null) {
        http_response_code(404);
        echo '<section class="panel"><p>' . e(t('classroom.err_class')) . '</p><a class="btn btn--secondary" href="/teach/classes">' . e(t('classroom.classes_title')) . '</a></section>';
        return;
    }
    $learners = class_learners($class['id']);
    [$errors, $old] = form_state('class-learner'); ?>
  <section class="panel panel--hero"><div><p class="eyebrow"><a href="/teach/classes"><?= e(t('classroom.classes_title')) ?></a> · <?= e($class['org_name']) ?></p>
      <h2 class="panel__title"><?= e($class['name']) ?></h2><p class="muted"><?= e(t('classroom.learners_n', ['n' => count($learners)])) ?></p></div>
    <div class="hero-stats"><p class="stat__label"><?= e(t('classroom.code')) ?></p><p class="code-box"><?= e($class['code'] ?? t('classroom.code_none')) ?></p>
      <form method="post" action="/handlers/join-code-create"><?= csrf_field() ?><input type="hidden" name="class_id" value="<?= e($class['id']) ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= e(t('classroom.new_code')) ?></button></form></div></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('classroom.sign_in_card')) ?></h2>
    <p><?= e(t('classroom.sign_in_steps', ['url' => rtrim((string) config('app.url'), '/') . '/class-login', 'code' => $class['code'] ?? '—'])) ?></p></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('classroom.roster')) ?></h2>
    <?php if ($learners === []): ?><p class="muted"><?= e(t('classroom.roster_none')) ?></p><?php else: ?><ul class="list-plain">
    <?php foreach ($learners as $l): ?><li class="row-card"><span><strong><?= e($l['display_name']) ?></strong> · <?= e((string) config("bands.{$l['band']}.name")) ?></span>
      <span class="chips"><span class="chip"><?= e(t($l['guardian_approved'] ? 'classroom.guardian_linked' : 'classroom.school_provisioned')) ?></span>
        <?php if ($l['locked_until'] !== null && strtotime($l['locked_until'] . ' UTC') > time()): ?><span class="chip chip--loss"><?= e(t('classroom.locked')) ?></span><?php endif; ?></span></li><?php endforeach; ?></ul><?php endif; ?></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('classroom.add_learner')) ?></h2><p class="muted"><?= e(t('classroom.add_lead')) ?></p>
    <form class="form" method="post" action="/handlers/class-learner-add" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="class_id" value="<?= e($class['id']) ?>">
      <?php view('partials/field', ['name' => 'name', 'label' => t('child.name'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <div class="field-row">
        <?php view('partials/field', ['name' => 'birth_month', 'label' => t('child.birth_month'), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'required' => true,
            'options' => array_combine(range(1, 12), array_map(fn ($m) => date('F', mktime(0, 0, 0, $m, 1)), range(1, 12)))]); ?>
        <?php view('partials/field', ['name' => 'birth_year', 'label' => t('child.birth_year'), 'type' => 'number', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      </div>
      <?php view('partials/child-secret', ['show' => 'picture', 'errors' => $errors, 'big' => false]); ?>
      <p class="field__hint"><?= e(t('classroom.consent_note')) ?></p>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('classroom.add')) ?></button></div>
    </form></section>
<?php });
