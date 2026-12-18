<?php
/**
 * IQSkool — Parent home (/parent): each child's plan, this week's learning (minutes, streak, topics mastered) and anything
 * that needs the parent — missing consent, a plan ending soon, a locked sign-in. Roles: parent · Step 0.8
 * Spec: docs/roles.md §5 · includes/progress_functions.php report_study() · includes/billing_functions.php learner_plan()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent', function (array $user): void {
    $children = child_list_for_guardian($user['id']);
    $bands = config('bands');
    $alerts = [];
    $cards = [];
    foreach ($children as $c) {
        $plan = learner_plan($c['id']);
        $week = report_study($c, 7)['totals'];
        $cards[] = ['child' => $c, 'plan' => $plan, 'week' => $week];
        if (!authz_has_consent($c)) {
            $alerts[] = [t('parent.alert_consent', ['name' => $c['display_name']]), '/parent/children', t('parent.alert_consent_action')];
        }
        if ($plan['expires_at'] !== null && strtotime($plan['expires_at'] . ' UTC') < time() + 14 * 86400) {
            $alerts[] = [t('parent.alert_ending', ['name' => $c['display_name'], 'plan' => $plan['name'], 'date' => format_date(substr($plan['expires_at'], 0, 10))]),
                '/checkout?type=plan&code=' . rawurlencode($plan['product']) . '&months=3&learner[]=' . rawurlencode($c['id']), t('parent.alert_ending_action')];
        }
        if ($c['locked_until'] !== null && strtotime($c['locked_until'] . ' UTC') > time()) {
            $alerts[] = [t('parent.alert_locked', ['name' => $c['display_name']]), '/parent/children', t('parent.alert_locked_action')];
        }
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('parent.home_title')) ?></h2><p class="muted"><?= e(t('parent.home_lead')) ?></p>
    <?php if ($children === []): ?><p><?= e(t('parent.no_children')) ?></p><a class="btn btn--primary" href="/children/add"><?= e(t('parent.add_child')) ?></a><?php endif; ?></section>
  <?php if ($children !== []): ?>
  <section class="panel" aria-labelledby="ph-alerts"><h2 class="panel__title" id="ph-alerts"><?= e(t('parent.needs_you')) ?></h2>
    <?php if ($alerts === []): ?><p class="muted"><?= e(t('parent.alert_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($alerts as [$text, $href, $action]): ?><li class="row-card"><span><?= icon('alert') ?> <?= e($text) ?></span><a class="btn btn--primary btn--sm" href="<?= e($href) ?>"><?= e($action) ?></a></li><?php endforeach; ?></ul><?php endif; ?></section>
  <div class="grid grid--2">
    <?php foreach ($cards as ['child' => $c, 'plan' => $plan, 'week' => $w]): ?>
      <section class="panel" aria-labelledby="ph-<?= e($c['id']) ?>"><p class="eyebrow"><?= e(isset($bands[$c['band']]) ? t('bands.names.' . $c['band']) : '') ?></p>
        <h2 class="panel__title" id="ph-<?= e($c['id']) ?>"><?= e($c['display_name']) ?></h2>
        <p><span class="chip"><?= e(t('parent.plan', ['plan' => $plan['name']])) ?><?= $plan['expires_at'] ? ' · ' . e(t('parent.plan_until', ['date' => format_date(substr($plan['expires_at'], 0, 10))])) : '' ?></span></p>
        <div class="stats stats--small">
          <div class="stat"><p class="stat__label"><?= e(t('parent.this_week')) ?></p><p class="stat__value"><?= e(t('parent.minutes', ['n' => $w['minutes']])) ?></p></div>
          <div class="stat"><p class="stat__label"><?= e(t('learner.stat_streak')) ?></p><p class="stat__value"><?= e(t('learner.days', ['n' => $w['streak']])) ?></p></div>
          <div class="stat"><p class="stat__label"><?= e(t('learner.stat_mastered')) ?></p><p class="stat__value"><?= e($w['mastered']) ?></p></div>
        </div>
        <p class="form-actions"><a class="btn btn--secondary btn--sm" href="/parent/reports?learner=<?= e($c['id']) ?>"><?= e(t('parent.open_reports')) ?></a></p></section>
    <?php endforeach; ?></div>
  <?php endif; ?>
  <section class="panel" aria-labelledby="ph-quick"><h2 class="panel__title" id="ph-quick"><?= e(t('parent.quick')) ?></h2>
    <div class="grid grid--3"><?php foreach ([['/parent/children', 'users', 'q_children'], ['/parent/devices', 'device', 'q_devices'], ['/parent/reports', 'chart', 'q_reports'],
        ['/parent/tutors', 'user', 'q_tutors'], ['/parent/billing', 'wallet', 'q_billing'], ['/courses', 'book', 'q_courses']] as [$href, $ic, $k]): ?>
      <a class="nav-tile" href="<?= e($href) ?>"><span class="nav-tile__icon"><?= icon($ic) ?></span><span><strong><?= e(t('parent.' . $k)) ?></strong></span></a><?php endforeach; ?></div></section>
  <?php view('partials/report-concern', ['return' => '/parent', 'child' => false]); ?>
<?php });
