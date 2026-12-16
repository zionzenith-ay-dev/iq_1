<?php
/**
 * IQSkool — My rewards (/learn/rewards): level and XP from learning activity, XP this week, badges earned and in progress,
 * and how XP is earned. Private to the learner and their adults — no public leaderboards (SG-05). Roles: learner · Step 1.4
 * Spec: includes/gamification_functions.php gm_rewards()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/learn/rewards', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $r = gm_rewards($profile);
    $lv = $r['level'];
    $how = ['xp_lesson' => 10, 'xp_item' => 2, 'xp_mastery' => 50, 'xp_review' => 15, 'xp_diagnostic' => 20, 'xp_module' => 30, 'xp_course' => 150,
            'xp_assignment' => 25, 'xp_mock' => 40, 'xp_puzzle' => 5]; ?>
  <?php if ($r['new'] !== []): ?><p class="alert alert--success" role="status"><?= e(t('learner.rewards_new', ['names' => implode(', ', $r['new'])])) ?></p><?php endif; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.rewards_title')) ?></h2>
    <div class="stats stats--small">
      <div class="stat"><p class="stat__label"><?= e(t('learner.stat_level')) ?></p><p class="stat__value"><?= e($lv['level']) ?></p></div>
      <div class="stat"><p class="stat__label">XP</p><p class="stat__value"><?= e(number_format($lv['xp'])) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('learner.rewards_week')) ?></p><p class="stat__value"><?= e(t('learner.rewards_xp', ['xp' => number_format((int) $r['week'])])) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('learner.rewards_badges')) ?></p><p class="stat__value"><?= e($r['earned']) ?></p></div>
    </div>
    <?= svg_progress($lv['pct'], $lv['to'] === null ? t('learner.rewards_max') : t('learner.rewards_next', ['n' => $lv['to'] - $lv['xp'], 'level' => $lv['level'] + 1])) ?>
    <p><small><?= e($lv['to'] === null ? t('learner.rewards_max') : t('learner.rewards_next', ['n' => $lv['to'] - $lv['xp'], 'level' => $lv['level'] + 1])) ?></small></p>
    <p class="muted"><small><?= e(t('learner.rewards_private')) ?></small></p></section>

  <section class="panel" aria-labelledby="rw-badges"><h2 class="panel__title" id="rw-badges"><?= e(t('learner.rewards_badges')) ?> <small class="muted"><?= e(t('learner.rewards_badges_count', ['n' => $r['earned'], 'total' => count($r['badges'])])) ?></small></h2>
    <ul class="grid grid--3 list-plain"><?php foreach ($r['badges'] as $b): $got = $b['earned_at'] !== null; ?>
      <li class="nav-tile<?= $got ? '' : ' is-locked' ?>"><span class="nav-tile__icon"><?= icon($got ? $b['icon'] : 'lock') ?></span>
        <span><strong><?= e($b['name']) ?></strong><small class="muted"><?= e($b['description']) ?><br>
          <?= e($got ? t('learner.rewards_earned_on', ['date' => format_date(substr((string) $b['earned_at'], 0, 10))]) : t('learner.rewards_progress', ['value' => $b['value'], 'threshold' => $b['threshold']])) ?></small></span></li>
    <?php endforeach; ?></ul></section>

  <section class="panel" aria-labelledby="rw-how"><h2 class="panel__title" id="rw-how"><?= e(t('learner.rewards_how')) ?></h2>
    <table class="table"><caption class="visually-hidden"><?= e(t('learner.rewards_how')) ?></caption>
      <thead><tr><th scope="col">&nbsp;</th><th scope="col" class="num">XP</th></tr></thead>
      <tbody><?php foreach ($how as $k => $xp): ?><tr><td><?= e(t('learner.' . $k)) ?></td><td class="num">+<?= e($xp) ?></td></tr><?php endforeach; ?></tbody></table></section>
<?php });
