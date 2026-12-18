<?php
/**
 * IQSkool — school reports (/school/reports?org=): by class (learners, active this week, assignments, completion,
 * average best score) and by StudyMate subject (learners practising, average best score, topics mastered); download
 * the class report as CSV (&export=csv). Roles: school (admins) · Step 2.5 · school_reports()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (($_GET['export'] ?? '') === 'csv') {
    $user = require_role('school');
    $org = school_for_admin($user, (string) ($_GET['org'] ?? ''));
    if ($org === null) {
        http_response_code(404);
        require IQS_ROOT . '/public/errors/404.php';
        exit;
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="class-report-' . gmdate('Y-m-d') . '.csv"');
    echo school_reports_csv(school_reports($org['id']));
    exit;
}

dashboard_page('/school/reports', function (array $user): void {
    $org = school_for_admin($user, (string) ($_GET['org'] ?? ''));
    if ($org === null) {
        echo '<section class="panel panel--empty"><p>' . e(t('school.no_org')) . '</p></section>';
        return;
    }
    $r = school_reports($org['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('school.rp_title')) ?> — <?= e($org['name']) ?></h2><p class="muted"><?= e(t('school.rp_lead')) ?></p>
    <p class="chips no-print"><a class="btn btn--secondary btn--sm" href="/school/reports?org=<?= e($org['id']) ?>&amp;export=csv"><?= e(t('teach.gb_csv')) ?></a>
      <button class="btn btn--ghost btn--sm" type="button" data-print><?= e(t('teach.lp_print')) ?></button></p></section>
  <section class="panel" aria-labelledby="rp-classes"><h2 class="panel__title" id="rp-classes"><?= e(t('school.rp_classes')) ?></h2>
    <?php if ($r['classes'] === []): ?><p class="muted"><?= e(t('school.rp_no_classes')) ?></p><?php else: ?>
    <div class="table-wrap"><table class="table" data-chart data-chart-col="4" data-chart-max="100"><caption class="visually-hidden"><?= e(t('school.rp_classes')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('school.rp_class')) ?></th><th scope="col"><?= e(t('school.rp_learners')) ?></th><th scope="col"><?= e(t('school.rp_active')) ?></th>
        <th scope="col"><?= e(t('school.rp_assignments')) ?></th><th scope="col"><?= e(t('school.rp_completion')) ?></th><th scope="col"><?= e(t('school.rp_avg')) ?></th></tr></thead>
      <tbody><?php foreach ($r['classes'] as $c): ?><tr><th scope="row"><?= e($c['name']) ?></th><td><?= e((string) $c['learners']) ?></td><td><?= e((string) $c['active_7d']) ?></td>
        <td><?= e((string) $c['assignments']) ?></td><td><?= $c['completion'] === null ? '—' : e($c['completion'] . '%') ?></td><td><?= $c['avg_pct'] === null ? '—' : e($c['avg_pct'] . '%') ?></td></tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?></section>
  <section class="panel" aria-labelledby="rp-subjects"><h2 class="panel__title" id="rp-subjects"><?= e(t('school.rp_subjects')) ?></h2>
    <?php if ($r['subjects'] === []): ?><p class="muted"><?= e(t('school.rp_no_subjects')) ?></p><?php else: ?>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('school.rp_subjects')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('school.rp_subject')) ?></th><th scope="col"><?= e(t('school.rp_learners')) ?></th><th scope="col"><?= e(t('school.rp_avg')) ?></th><th scope="col"><?= e(t('school.rp_mastered')) ?></th></tr></thead>
      <tbody><?php foreach ($r['subjects'] as $s): ?><tr><th scope="row"><?= e((string) $s['title']) ?></th><td><?= e((string) $s['learners']) ?></td><td><?= $s['avg_pct'] === null ? '—' : e($s['avg_pct'] . '%') ?></td><td><?= e((string) $s['mastered']) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?></section>
<?php });
