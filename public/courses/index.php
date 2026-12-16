<?php
/**
 * IQSkool — course catalogue (/courses?audience=…): EdNet short courses for educators, parents, school leaders,
 * children's homes, special-needs carers and managers, with my progress and CPD hours.
 * Roles: parent, teacher, tutor, school · Step 2.4 · content/ednet/cpd/
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/courses', function (array $user): void {
    $audience = in_array($_GET['audience'] ?? '', CPD_AUDIENCES, true) ? (string) $_GET['audience'] : 'all';
    $mine = cpd_enrollments_for($user['id']);
    $courses = array_filter(cpd_catalog(), fn ($c) => $audience === 'all' || $c['audience'] === $audience);
    usort($courses, fn ($a, $b) => [$a['status'] !== 'published', $a['sort']] <=> [$b['status'] !== 'published', $b['sort']]); ?>
  <section class="panel panel--hero">
    <div><h2 class="panel__title"><?= e(t('cpd.title')) ?></h2><p class="muted"><?= e(t('cpd.lead')) ?></p></div>
    <div class="stats stats--small hero-stats">
      <div class="stat"><p class="stat__label"><?= e(t('cpd.my_courses')) ?></p><p class="stat__value"><?= e(count($mine)) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('cpd.my_hours')) ?></p><p class="stat__value"><?= e(rtrim(rtrim(number_format(cpd_hours($user['id']), 1), '0'), '.')) ?></p></div>
    </div>
  </section>
  <nav class="tabs-nav" aria-label="<?= e(t('cpd.title')) ?>">
    <?php foreach (t_list('cpd.audiences') as $key => $label): ?>
      <a href="/courses<?= $key === 'all' ? '' : '?audience=' . e($key) ?>"<?= $key === $audience ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="nav-tiles course-tiles">
    <?php foreach ($courses as $c): $e = $mine[$c['slug']] ?? null; ?>
      <a class="nav-tile course-tile" href="/courses/course?slug=<?= e($c['slug']) ?>">
        <span class="nav-tile__icon"><?= icon(['educators' => 'award', 'parents' => 'heart', 'school_leaders' => 'building', 'childrens_homes' => 'home', 'special_needs' => 'users', 'management' => 'trend'][$c['audience']]) ?></span>
        <span><small class="muted"><?= e(t('cpd.audiences.' . $c['audience'])) ?></small><strong><?= e($c['title']) ?></strong><small class="muted"><?= e($c['summary']) ?></small>
          <small><?= e(t('cpd.hours', ['n' => $c['hours']])) ?><?= $c['modules'] ? ' · ' . e(t('cpd.modules', ['n' => count($c['modules'])])) : '' ?><?php $pr = billing_price('course.' . $c['slug'], 3); ?><?= $pr && $c['status'] === 'published' ? ' · ' . t_money('billing.from', ['amount' => (int) $pr['amount_minor']]) : '' ?></small>
          <?php if ($c['status'] !== 'published'): ?><span class="chip"><?= e(t('cpd.coming_soon')) ?></span>
          <?php elseif ($e && $e['status'] === 'completed'): ?><span class="chip chip--win"><?= e(t('cpd.completed')) ?></span>
          <?php elseif ($e): ?><span class="chip"><?= e(t('cpd.progress', ['n' => (int) $e['progress_pct']])) ?></span><?php endif; ?></span>
      </a>
    <?php endforeach; ?>
  </div>
<?php });
