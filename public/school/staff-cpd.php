<?php
/** IQSkool — staff courses (/school/staff-cpd): each teacher's course progress, completions and CPD hours. Roles: school or club admin · Step 3.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/school/staff-cpd', function (array $user): void {
    $staff = cpd_staff_progress($user['id']);
    $catalog = cpd_catalog(); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('cpd.staff_title')) ?></h2><p class="muted"><?= e(t('cpd.staff_lead')) ?></p>
    <?php if ($staff === []): ?><p class="muted"><?= e(t('cpd.no_staff')) ?></p><?php else: ?>
    <table class="table"><thead><tr><th><?= e(t('cpd.staff_member')) ?></th><th><?= e(t('cpd.in_progress')) ?></th><th><?= e(t('cpd.completed')) ?></th><th><?= e(t('cpd.my_hours')) ?></th></tr></thead><tbody>
    <?php foreach ($staff as $s):
        $inProgress = array_filter($s['enrolments'], fn ($e) => $e['status'] !== 'completed');
        $done = array_filter($s['enrolments'], fn ($e) => $e['status'] === 'completed'); ?>
      <tr><td><?= e($s['display_name']) ?></td>
        <td><?= $inProgress ? implode('<br>', array_map(fn ($slug, $e) => e(($catalog[$slug]['title'] ?? $slug) . ' (' . (int) $e['progress_pct'] . '%)'), array_keys($inProgress), $inProgress)) : '<span class="muted">' . e(t('cpd.none_enrolled')) . '</span>' ?></td>
        <td><?= $done ? implode('<br>', array_map(fn ($slug) => e($catalog[$slug]['title'] ?? $slug), array_keys($done))) : '—' ?></td>
        <td><?= e(rtrim(rtrim(number_format($s['hours'], 1), '0'), '.')) ?></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?>
    <p><a class="btn btn--secondary" href="/courses?audience=educators"><?= e(t('cpd.browse')) ?></a></p></section>
<?php });
