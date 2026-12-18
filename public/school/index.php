<?php
/**
 * IQSkool — School home (/school): for each school or club the user administers — verification, counts (classes, learners,
 * staff, open assignments and appraisal cycles), staff list and the tools used most. Roles: school (admins) · Step 0.8
 * Spec: docs/roles.md §5 · includes/org_functions.php org_summary()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/school', function (array $user): void {
    $orgs = array_values(array_filter(org_for_user($user['id'], ['school_admin']), fn ($o) => in_array($o['type'], ['school', 'club'], true))); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('school.home_title')) ?></h2><p class="muted"><?= e(t('school.home_lead')) ?></p>
    <?php if ($orgs === []): ?><p><?= e(t('school.no_org')) ?></p><?php endif; ?></section>
  <?php foreach ($orgs as $o): $s = org_summary($o['id']); $staff = array_values(array_filter(org_members($o['id']), fn ($m) => $m['role'] !== 'guardian')); ?>
  <section class="panel" aria-labelledby="sh-<?= e($o['id']) ?>"><h2 class="panel__title" id="sh-<?= e($o['id']) ?>"><?= e($o['name']) ?>
      <?php if ($o['verified_at']): ?><span class="chip chip--win"><?= e(t('school.verified')) ?></span><?php endif; ?></h2>
    <?php if (!$o['verified_at']): ?><p class="alert alert--warning"><?= e(t('school.unverified')) ?></p><?php endif; ?>
    <div class="stats stats--small"><?php foreach (['classes', 'learners', 'teachers', 'assignments', 'cycles'] as $k): ?>
      <div class="stat"><p class="stat__label"><?= e(t('school.' . $k)) ?></p><p class="stat__value"><?= e($s[$k]) ?></p></div><?php endforeach; ?></div>
    <h3><?= e(t('school.staff_title')) ?></h3>
    <?php if ($staff === []): ?><p class="muted"><?= e(t('school.staff_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach (array_slice($staff, 0, 12) as $m): ?><li class="row-card"><span><strong><?= e($m['display_name']) ?></strong></span><span class="chip"><?= e(t('school.role_' . $m['role'])) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    <div class="grid grid--3"><?php foreach ([['/teach/classes', 'users', 'q_classes'], ['/teach/assignments', 'clipboard', 'q_assignments'], ['/school/appraisal/cycles', 'award', 'q_cycles'],
        ['/school/staff-cpd', 'book', 'q_cpd'], ['/teach/resources', 'folder', 'q_resources']] as [$href, $ic, $k]): ?>
      <a class="nav-tile" href="<?= e($href) ?>"><span class="nav-tile__icon"><?= icon($ic) ?></span><span><strong><?= e(t('school.' . $k)) ?></strong></span></a><?php endforeach; ?></div>
  </section>
  <?php endforeach;
});
