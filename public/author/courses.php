<?php
/** IQSkool — TechKids courses (/author/courses, ?edit=slug): catalogue details per course (summary, ages, status) with module counts. Roles: author · Step 1.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author/courses', function (array $user): void {
    $courses = author_tk_courses();
    $st = (array) trans_raw('author.course_statuses');
    $edit = (string) ($_GET['edit'] ?? '');
    $c = $edit !== '' ? (array_values(array_filter($courses, fn ($x) => $x['slug'] === $edit))[0] ?? null) : null;
    if ($c !== null):
        [$errors, $old] = form_state('author-course');
        $val = $old + $c; ?>
  <section class="panel">
    <p><a href="/author/courses">← <?= e(t('author.back')) ?></a></p>
    <h2 class="panel__title"><?= e($c['title']) ?></h2>
    <form class="form" method="post" action="/handlers/author-catalog-save"><?= csrf_field() ?><input type="hidden" name="kind" value="course"><input type="hidden" name="slug" value="<?= e($c['slug']) ?>">
      <?php view('partials/field', ['name' => 'summary', 'label' => t('author.summary'), 'type' => 'textarea', 'errors' => $errors, 'old' => $val]); ?>
      <div class="field-row"><?php view('partials/field', ['name' => 'min_age', 'label' => t('author.min_age'), 'type' => 'number', 'errors' => $errors, 'old' => $val]); ?>
        <?php view('partials/field', ['name' => 'max_age', 'label' => t('author.max_age'), 'type' => 'number', 'errors' => $errors, 'old' => $val]); ?></div>
      <?php view('partials/field', ['name' => 'status', 'label' => t('author.status'), 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => $st]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('admin.save')) ?></button>
    </form>
  </section>
    <?php return; endif; ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('code') ?> <?= e(t('author.courses_title')) ?></h2>
    <p class="muted"><?= e(t('author.courses_lead')) ?></p>
  </section>
  <section class="panel">
    <ul class="list-plain"><?php foreach ($courses as $r): ?>
      <li class="row-card"><span><span class="chip"><?= e($st[$r['status']] ?? $r['status']) ?></span> <strong><?= e($r['title']) ?></strong>
        <br><small class="muted"><?= e(t('author.tier')) ?>: <?= e(ucfirst((string) $r['tier'])) ?> · <?= e($r['min_age']) ?>–<?= e($r['max_age']) ?> · <?= e(t('author.modules')) ?>: <?= e($r['modules']) ?></small></span>
        <a href="/author/courses?edit=<?= e($r['slug']) ?>"><?= e(t('author.edit')) ?><span class="visually-hidden"> — <?= e($r['title']) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
