<?php
/**
 * IQSkool — the learner card in the dashboard's right sidebar on StudyMate and My Studybox pages (PL-080): name, age,
 * class and category, plan, this week's metrics, a basic/advanced/mastery tracker for all their subjects and their
 * Studybox (planned today, open targets, next reminder). Vars: $profile, $level
 */
declare(strict_types=1);

$plan = learner_plan($profile['id']);
$cat = t("pricingv2.level_names.$level");
$week = site_safe(fn () => report_study($profile, 7)['totals'], ['minutes' => 0, 'streak' => 0, 'accuracy' => null]);
$streak = (int) site_safe(fn () => report_study($profile, 60)['totals']['streak'], 0);
$sum = site_safe(fn () => sm_progress_summary($profile['id']), []);
$mastered = 0;
$topics = 0;
$basic = $adv = $mast = 0;
foreach (sm_subjects($level) as $s) {
    $c = sm_subject($level, $s['code']);
    if ($c === null || $s['status'] !== 'full') {
        continue;
    }
    $lv = sm_levels_pct($c['topics'], sm_progress($profile['id'], $level, $s['code']));
    $topics += $lv['n'];
    $basic += $lv['basic'] * $lv['n'];
    $adv += $lv['adv'] * $lv['n'];
    $mast += $lv['mastery'] * $lv['n'];
}
foreach ($sum as $row) {
    $mastered += $row['mastered'];   // every category, as on the parent's home page
}
$overall = ['basic' => $topics ? intdiv($basic, $topics) : 0, 'adv' => $topics ? intdiv($adv, $topics) : 0, 'mastery' => $topics ? intdiv($mast, $topics) : 0];
$box = site_safe(fn () => sb_counts($profile['id']), ['today' => 0, 'targets' => 0, 'reminder' => null]);
$initials = mb_strtoupper(mb_substr(trim((string) $profile['display_name']), 0, 1));
?>
<section class="rail-card rail-learner rail-learner--<?= e($level) ?>" aria-label="<?= e($profile['display_name']) ?>">
  <div class="rail-learner__head">
    <span class="rail-card__avatar" aria-hidden="true"><?= e($initials) ?></span>
    <div><strong><?= e((string) $profile['display_name']) ?></strong>
      <small><?= e(t('learner.card_age', ['n' => learner_age($profile)])) ?> · <?= e(sm_class_label($profile, $level)) ?></small></div>
  </div>
  <p class="rail-learner__cat"><?= e($cat) ?></p>
  <p class="rail-learner__plan"><span class="rail-plan rail-plan--<?= e($plan['tier']) ?>"><?= e($plan['name']) ?></span>
    <?php if ($plan['expires_at']): ?><small><?= e(t('learner.card_until', ['date' => format_date(substr((string) $plan['expires_at'], 0, 10))])) ?></small>
    <?php elseif ($plan['tier'] === 'free' && cart_can_shop()): ?><a href="/pricing-v2"><?= e(t('learner.card_upgrade')) ?></a><?php endif; ?></p>
</section>
<section class="rail-card">
  <h2 class="rail-card__title"><?= icon('activity') ?> <?= e(t('learner.card_metrics')) ?></h2>
  <dl class="rail-stats">
    <div><dt><?= e(t('learner.stat_streak')) ?></dt><dd><?= e(t('learner.days', ['n' => $streak])) ?></dd></div>
    <div><dt><?= e(t('learner.stat_minutes')) ?></dt><dd><?= (int) $week['minutes'] ?></dd></div>
    <div><dt><?= e(t('learner.stat_mastered')) ?></dt><dd><?= $mastered ?></dd></div>
    <div><dt><?= e(t('learner.stat_accuracy')) ?></dt><dd><?= $week['accuracy'] === null ? '—' : (int) $week['accuracy'] . '%' ?></dd></div>
  </dl>
</section>
<section class="rail-card">
  <h2 class="rail-card__title"><?= icon('trend') ?> <?= e(t('learner.card_tracker')) ?></h2>
  <ul class="rail-track">
    <?php foreach (['basic', 'adv', 'mastery'] as $k): ?>
      <li><span><?= e(t("learner.lv_$k")) ?><strong><?= $overall[$k] ?>%</strong></span><?= svg_meter($overall[$k], $k) ?></li>
    <?php endforeach; ?>
  </ul>
  <small class="muted"><?= e(t('learner.card_tracker_help', ['level' => $cat])) ?></small>
</section>
<section class="rail-card">
  <h2 class="rail-card__title"><?= icon('kanban') ?> <?= e(t('learner.card_studybox')) ?></h2>
  <ul class="rail-links">
    <li><?= icon('calendar') ?> <?= e(t('learner.card_today', ['n' => $box['today']])) ?></li>
    <li><?= icon('target') ?> <?= e(t('learner.card_targets', ['n' => $box['targets']])) ?></li>
    <?php if ($box['reminder'] !== null): ?><li><?= icon('bell') ?> <?= e($box['reminder']['title']) ?> · <?= e(substr((string) $box['reminder']['start_time'], 0, 5)) ?></li><?php endif; ?>
  </ul>
  <a class="btn btn--secondary btn--sm btn--block" href="/learn/studybox"><?= e(t('learner.card_open_box')) ?></a>
</section>
