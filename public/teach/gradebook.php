<?php
/**
 * IQSkool — gradebook (/teach/gradebook?class=): learners × assignments with each best score and an average; download
 * as CSV (?class=&export=csv). Roles: teacher · Step 2.4 · ws_gradebook()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (($_GET['export'] ?? '') === 'csv') {
    $user = require_role('teacher');
    $book = ws_gradebook($user, (string) ($_GET['class'] ?? ''));
    if ($book === null) {
        http_response_code(404);
        require IQS_ROOT . '/public/errors/404.php';
        exit;
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="gradebook-' . preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $book['class']['name'])) . '.csv"');
    echo ws_gradebook_csv($book);
    exit;
}

dashboard_page('/teach/gradebook', function (array $user): void {
    $classes = classes_for($user['id']);
    if ($classes === []) {
        echo '<section class="panel panel--empty"><p>' . e(t('teach.home_no_classes')) . '</p><a class="btn btn--primary" href="/teach/classes">' . e(t('teach.home_new_class')) . '</a></section>';
        return;
    }
    $classId = (string) ($_GET['class'] ?? $classes[0]['id']);
    $book = ws_gradebook($user, $classId);
    if ($book === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('classroom.err_class')) . '</p></section>';
        return;
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.gb_title')) ?></h2><p class="muted"><?= e(t('teach.gb_lead')) ?></p>
    <form class="form form--inline no-print" method="get" action="/teach/gradebook">
      <div class="field"><label for="gb-class"><?= e(t('teach.res_assign_class')) ?></label>
        <select id="gb-class" name="class"><?php foreach ($classes as $c): ?><option value="<?= e($c['id']) ?>"<?= $c['id'] === $classId ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('teach.gb_show')) ?></button>
        <a class="btn btn--ghost" href="/teach/gradebook?class=<?= e($classId) ?>&amp;export=csv"><?= e(t('teach.gb_csv')) ?></a></div></form>
    <?php if ($book['rows'] === [] || $book['assignments'] === []): ?><p class="muted"><?= e(t($book['rows'] === [] ? 'teach.gb_no_learners' : 'teach.gb_no_work')) ?></p><?php else: ?>
    <div class="table-wrap"><table class="table"><caption><?= e($book['class']['name']) ?></caption>
      <thead><tr><th scope="col"><?= e(t('teach.gb_learner')) ?></th><?php foreach ($book['assignments'] as $a): ?><th scope="col"><?= e($a['title']) ?></th><?php endforeach; ?><th scope="col"><?= e(t('teach.gb_average')) ?></th></tr></thead>
      <tbody><?php foreach ($book['rows'] as $r): ?><tr><th scope="row"><?= e($r['learner']['display_name']) ?></th>
        <?php foreach ($book['assignments'] as $a): $cell = $r['cells'][$a['id']]; ?>
          <td><?= $cell === null ? '<span class="muted">' . e(t('teach.gb_not_started')) . '</span>' : ($cell['best_pct'] === null ? e(t('teach.gb_started')) : e($cell['best_pct'] . '%')) ?></td>
        <?php endforeach; ?><td><strong><?= $r['average'] === null ? '—' : e($r['average'] . '%') ?></strong></td></tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>
<?php });
