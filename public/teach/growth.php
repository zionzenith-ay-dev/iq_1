<?php
/**
 * IQSkool — my growth (/teach/growth): CPD hours (all time and this year, recent activity), certificates, time saved by
 * IQSkool tools, and development goals from appraisal. Roles: teacher · Step 2.4 · ws_growth()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/growth', function (array $user): void {
    $g = ws_growth($user['id']);
    $hours = intdiv($g['time_saved'], 60); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.gr_title')) ?></h2><p class="muted"><?= e(t('teach.gr_lead')) ?></p>
    <div class="grid grid--4 stats">
      <div class="stat"><span class="stat__value"><?= e(rtrim(rtrim(number_format($g['cpd_hours'], 1), '0'), '.')) ?></span><span class="stat__label"><?= e(t('teach.gr_cpd_total')) ?></span></div>
      <div class="stat"><span class="stat__value"><?= e(rtrim(rtrim(number_format($g['cpd_year'], 1), '0'), '.')) ?></span><span class="stat__label"><?= e(t('teach.gr_cpd_year')) ?></span></div>
      <div class="stat"><span class="stat__value"><?= e((string) $g['certificates']) ?></span><span class="stat__label"><?= e(t('teach.gr_certificates')) ?></span></div>
      <div class="stat"><span class="stat__value"><?= e(t('teach.gr_time_value', ['h' => $hours, 'm' => $g['time_saved'] % 60])) ?></span><span class="stat__label"><?= e(t('teach.gr_time')) ?></span></div>
    </div>
    <p class="chips"><a class="btn btn--secondary btn--sm" href="/courses"><?= e(t('teach.gr_courses')) ?></a><a class="btn btn--ghost btn--sm" href="/teach/certificates"><?= e(t('teach.gr_certificates')) ?></a>
      <a class="btn btn--ghost btn--sm" href="/teach/events"><?= e(t('teach.ev_title')) ?></a><a class="btn btn--ghost btn--sm" href="/teach/mentoring"><?= e(t('teach.mt_title')) ?></a></p></section>
  <div class="grid grid--2">
    <section class="panel" aria-labelledby="gr-cpd"><h2 class="panel__title" id="gr-cpd"><?= e(t('teach.gr_recent')) ?></h2>
      <?php if ($g['cpd_recent'] === []): ?><p class="muted"><?= e(t('teach.gr_recent_none')) ?></p><?php else: ?><ul class="list-plain"><?php foreach ($g['cpd_recent'] as $r): ?>
        <li class="row-card"><span><strong><?= e($r['title']) ?></strong><br><small class="muted"><?= e(t('teach.gr_source_' . $r['source'])) ?> · <?= e(format_date((string) $r['occurred_on'])) ?></small></span><span><?= e(t('teach.gr_hours', ['h' => rtrim(rtrim((string) $r['hours'], '0'), '.')])) ?></span></li>
      <?php endforeach; ?></ul><?php endif; ?></section>
    <section class="panel" aria-labelledby="gr-time"><h2 class="panel__title" id="gr-time"><?= e(t('teach.gr_time_tools')) ?></h2>
      <?php if ($g['time_by_tool'] === []): ?><p class="muted"><?= e(t('teach.gr_time_none')) ?></p><?php else: ?><ul class="list-plain"><?php foreach ($g['time_by_tool'] as $r): ?>
        <li class="row-card"><span><?= e(t('teach.gr_tool_' . $r['tool'])) ?></span><span><?= e(t('teach.gr_minutes', ['n' => $r['minutes']])) ?></span></li>
      <?php endforeach; ?></ul><?php endif; ?>
      <p class="muted"><small><?= e(t('teach.gr_time_note')) ?></small></p></section>
  </div>
  <section class="panel" aria-labelledby="gr-goals"><h2 class="panel__title" id="gr-goals"><?= e(t('teach.gr_goals')) ?></h2>
    <?php if ($g['goals'] === []): ?><p class="muted"><?= e(t('teach.gr_goals_none')) ?> <a href="/teach/appraisal"><?= e(t('teach.home_appraisal')) ?></a></p><?php else: ?><ul class="list-plain"><?php foreach ($g['goals'] as $goal): ?>
      <li class="row-card"><span><?= e($goal['title']) ?></span><span class="chip"><?= e(t('teach.gr_goal_' . $goal['status'])) ?></span></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
<?php });
