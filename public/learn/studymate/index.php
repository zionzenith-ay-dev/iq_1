<?php
/**
 * IQSkool — learner StudyMate home (/learn/studymate?level=&stage=). PL-075: only the learner's own class category
 * (sm_learner_level(): the category their plan was bought for, else their age band) — the other categories show as
 * locked tabs. PL-080: a premium home themed for each category (Elementary, Junior Secondary, Senior Secondary,
 * A-Level) with the subjects as compact pills, each showing basic (lessons read), advanced (practised) and mastery
 * (mastered) progress in %; in Elementary the class group (Primary 1–2 …) narrows the numbers to its topics. The
 * right sidebar shows the learner's card: name, age, class, plan, this week's metrics and trackers.
 * Roles: learner · Step 1.2
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate', function (array $user): void {
    $profile = current_learner_profile();
    $mine = sm_learner_level($profile);
    $levels = curriculum_levels();
    $asked = in_array($_GET['level'] ?? '', array_column($levels, 'code'), true) ? (string) $_GET['level'] : $mine;
    $level = sm_level_open($profile, $asked) ? $asked : $mine;   // PL-075: other class categories are locked
    $plan = learner_plan($profile['id'] ?? null);
    $myStage = sm_stage_for($profile, $level);
    $stages = sm_stages($level);
    $stage = ($_GET['stage'] ?? '') === 'all' ? null : (sm_stage_param($level, isset($_GET['stage']) ? (string) $_GET['stage'] : null) ?? $myStage ?? ($stages[0] ?? null));
    $hero = t_list("learner.sm_hero.$level");
    $short = t_list('learner.lv_short');
    if ($profile !== null) {
        dashboard_rail(sm_learner_rail($profile, $level));
    } ?>
  <section class="sm-hero sm-hero--<?= e($level) ?>">
    <div class="sm-hero__text">
      <p class="sm-hero__tag"><?= icon('sparkle') ?> <?= e($hero['tag'] ?? '') ?></p>
      <h2 class="sm-hero__title"><?= e($profile ? t('learner.sm_hi', ['name' => $profile['display_name']]) : t('learner.sm_title')) ?></h2>
      <p class="sm-hero__line"><?= e($hero['line'] ?? t('learner.sm_lead')) ?></p>
    </div>
    <nav class="sm-levels" aria-label="<?= e(t('learner.levels')) ?>"><?php foreach ($levels as $l): if (sm_level_open($profile, $l['code'])): ?>
      <a href="/learn/studymate?level=<?= e($l['code']) ?>"<?= $l['code'] === $level ? ' aria-current="page"' : '' ?>><?= e(t("pricingv2.level_names.{$l['code']}")) ?><?= $l['code'] === $mine ? ' · ' . e(t('learner.your_level')) : '' ?></a>
      <?php else: ?><span class="sm-levels__locked" aria-disabled="true" title="<?= e(t('learner.level_not_yours')) ?>"><?= icon('lock') ?> <?= e(t("pricingv2.level_names.{$l['code']}")) ?><span class="visually-hidden"> · <?= e(t('learner.level_not_yours')) ?></span></span><?php endif; endforeach; ?></nav>
  </section>
  <?php if ($asked !== $level): ?><p class="alert alert--info"><?= icon('lock') ?> <?= e(t('learner.level_locked', ['level' => curriculum_level($asked)['name'] ?? $asked])) ?></p><?php endif; ?>
  <?php if ($plan['tier'] === 'free'): ?><p class="alert alert--warning"><?= e(t('learner.free_note')) ?></p><?php endif; ?>

  <section class="panel sm-subjects" aria-labelledby="sm-subjects-h">
    <div class="sm-subjects__head">
      <h2 class="panel__title" id="sm-subjects-h"><?= icon('book') ?> <?= e(t('learner.sm_your_subjects')) ?></h2>
      <?php if ($stages !== []): ?>
      <nav class="sm-stages" aria-label="<?= e(t('learner.stage_pick')) ?>"><?php foreach ($stages as $st): ?>
        <a href="/learn/studymate?level=<?= e($level) ?>&amp;stage=<?= e($st) ?>"<?= $st === $stage ? ' aria-current="page"' : '' ?>><?= e(sm_stage_label($st)) ?><?= $st === $myStage ? ' ★' : '' ?></a><?php endforeach; ?>
        <a href="/learn/studymate?level=<?= e($level) ?>&amp;stage=all"<?= $stage === null ? ' aria-current="page"' : '' ?>><?= e(t('learner.stage_whole')) ?></a></nav>
      <?php endif; ?>
    </div>
    <p class="muted sm-subjects__help"><?= e(t('learner.sm_pills_help')) ?></p>
    <ul class="sm-pills">
      <?php foreach (sm_subjects($level) as $s): $c = sm_subject($level, $s['code']);
        $full = $s['status'] === 'full' && $c !== null;
        $topics = $c === null ? [] : ($stage !== null ? (sm_topics_by_stage($c)[$stage] ?? []) : $c['topics']);
        $lv = $full && $profile ? sm_levels_pct(array_values($topics), sm_progress($profile['id'], $level, $s['code'])) : ['basic' => 0, 'adv' => 0, 'mastery' => 0, 'n' => count($topics)];
        $href = sm_url('subject', $level, $s['code']) . ($stage !== null ? '#stage-' . $stage : ''); ?>
        <li><a class="sm-pill<?= $full ? '' : ' sm-pill--outline' ?><?= $lv['mastery'] === 100 && $lv['n'] > 0 ? ' sm-pill--done' : '' ?>" href="<?= e($href) ?>"
               aria-label="<?= e($full ? t('learner.lv_aria', ['subject' => $s['name']] + $lv) : $s['name'] . ' · ' . t('learner.outline_only')) ?>">
          <span class="sm-pill__name"><?= e($s['name']) ?></span>
          <?php if ($full): ?>
            <span class="sm-pill__lv" aria-hidden="true">
              <?php foreach (['basic', 'adv', 'mastery'] as $k): ?><span class="sm-pill__row sm-pill__row--<?= $k ?>"><b><?= e($short[$k] ?? '') ?></b><?= svg_meter($lv[$k], $k) ?><i><?= $lv[$k] ?>%</i></span><?php endforeach; ?>
            </span>
          <?php else: ?><span class="sm-pill__outline"><?= e(t('learner.outline_only')) ?> · <?= e(t('learner.topics_n', ['n' => $s['topics']])) ?></span><?php endif; ?>
        </a></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($stage !== null): $gap = array_filter(sm_subjects($level), fn ($x) => $x['status'] === 'full'); if ($gap !== []): ?>
    <p class="sm-gap"><span class="sm-gap__label"><?= icon('target') ?> <?= e(t('learner.stage_gap_check')) ?> · <?= e(sm_stage_label($stage)) ?>:</span>
      <?php foreach ($gap as $g): ?><a class="sm-gap__link" href="/learn/studymate/diagnostic?level=<?= e(rawurlencode($level)) ?>&amp;subject=<?= e(rawurlencode($g['code'])) ?>&amp;stage=<?= e($stage) ?>"><?= e($g['name']) ?></a><?php endforeach; ?></p>
    <?php endif; endif; ?>
    <p class="sm-legend" aria-hidden="true"><?php foreach (['basic', 'adv', 'mastery'] as $k): ?><span class="sm-legend__item sm-legend__item--<?= $k ?>"><b><?= e($short[$k] ?? '') ?></b> <?= e(t("learner.lv_$k")) ?></span><?php endforeach; ?></p>
  </section>
<?php });
