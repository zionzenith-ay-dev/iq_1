<?php
/**
 * IQSkool — school classes (/school/classes?org=): every active class with its teachers, learners and join code; create
 * a class; archive one. Posts to /handlers/class-create and /handlers/school-staff (archive). Roles: school (admins) ·
 * Step 1.7 · includes/school_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/school/classes', function (array $user): void {
    $org = school_for_admin($user, (string) ($_GET['org'] ?? ''));
    if ($org === null) {
        echo '<section class="panel panel--empty"><p>' . e(t('school.no_org')) . '</p></section>';
        return;
    }
    $orgs = school_orgs($user);
    $classes = school_classes($org['id']);
    [$errors, $old] = form_state('class-create');
    $levels = ['' => t('school.cl_level_none')] + site_safe(fn () => array_column(curriculum_levels(), 'name', 'code'), []); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('school.cl_title')) ?> — <?= e($org['name']) ?></h2><p class="muted"><?= e(t('school.cl_lead')) ?></p>
    <?php if (count($orgs) > 1): view('partials/tabs', ['items' => array_map(fn ($o) => [$o['name'], '/school/classes?org=' . $o['id']], $orgs), 'current' => '/school/classes?org=' . $org['id'], 'label' => t('school.choose_school')]); endif; ?>
  </section>
  <section class="panel">
    <?php if ($classes === []): ?><p class="muted"><?= e(t('school.cl_none')) ?></p><?php endif; ?>
    <ul class="list-plain">
    <?php foreach ($classes as $c): ?>
      <li class="row-card">
        <span><strong><?= e($c['name']) ?></strong><?= $c['class_level'] ? ' · ' . e($levels[$c['class_level']] ?? $c['class_level']) : '' ?><br>
          <small class="muted"><?= e($c['teachers'] ? t('school.cl_teachers', ['names' => $c['teachers']]) : t('school.cl_no_teacher')) ?> · <?= e(t('school.cl_learners', ['n' => $c['learners']])) ?><?= $c['code'] ? ' · ' . e(t('school.cl_code', ['code' => $c['code']])) : '' ?></small></span>
        <span class="form-actions">
          <a class="btn btn--secondary btn--sm" href="/teach/class?id=<?= e($c['id']) ?>"><?= e(t('school.cl_open')) ?><span class="visually-hidden"> — <?= e($c['name']) ?></span></a>
          <form method="post" action="/handlers/school-staff"><?= csrf_field() ?><input type="hidden" name="action" value="archive_class"><input type="hidden" name="org" value="<?= e($org['id']) ?>"><input type="hidden" name="class" value="<?= e($c['id']) ?>">
            <button class="btn btn--ghost btn--sm" type="submit" data-confirm="<?= e(t('school.cl_archive_confirm')) ?>"><?= e(t('school.cl_archive')) ?><span class="visually-hidden"> — <?= e($c['name']) ?></span></button></form>
        </span>
      </li>
    <?php endforeach; ?>
    </ul>
  </section>
  <section class="panel" aria-labelledby="cl-new"><h2 class="panel__title" id="cl-new"><?= e(t('school.cl_new')) ?></h2>
    <form class="form" method="post" action="/handlers/class-create" novalidate><?= csrf_field() ?><input type="hidden" name="org_id" value="<?= e($org['id']) ?>"><input type="hidden" name="return" value="/school/classes?org=<?= e($org['id']) ?>">
      <?php view('partials/field', ['name' => 'name', 'label' => t('school.cl_name'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'class_level', 'label' => t('school.cl_level'), 'type' => 'select', 'options' => $levels, 'errors' => $errors, 'old' => $old]); ?>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('school.cl_create')) ?></button></p>
    </form></section>
<?php });
