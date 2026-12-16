<?php
/**
 * IQSkool — learner StudyMate subjects (/learn/studymate?stage=): status, topics, mastery; Elementary lists every subject per
 * class group. PL-075: only the learner's own class category (sm_learner_level(): the category their plan was bought for,
 * else their age band) — the other categories show as locked tabs. Roles: learner · Step 1.2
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
    $stage = ($_GET['stage'] ?? '') === 'all' ? null : (sm_stage_param($level, isset($_GET['stage']) ? (string) $_GET['stage'] : null) ?? $myStage ?? ($stages[0] ?? null)); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.sm_title')) ?></h2><p class="muted"><?= e(t('learner.sm_lead')) ?></p>
    <nav class="tabs-nav tabs-nav--levels" aria-label="<?= e(t('learner.levels')) ?>"><?php foreach ($levels as $l): if (sm_level_open($profile, $l['code'])): ?>
      <a href="/learn/studymate?level=<?= e($l['code']) ?>"<?= $l['code'] === $level ? ' aria-current="page"' : '' ?>><?= e($l['name']) ?><?= $l['code'] === $mine ? ' · ' . e(t('learner.your_level')) : '' ?></a>
      <?php else: ?><span class="tabs-nav__locked" aria-disabled="true" title="<?= e(t('learner.level_not_yours')) ?>"><?= icon('lock') ?> <?= e($l['name']) ?><span class="visually-hidden"> · <?= e(t('learner.level_not_yours')) ?></span></span><?php endif; endforeach; ?></nav>
    <?php if ($asked !== $level): ?><p class="alert alert--info"><?= icon('lock') ?> <?= e(t('learner.level_locked', ['level' => curriculum_level($asked)['name'] ?? $asked])) ?></p><?php endif; ?>
    <?php if ($stages !== []): ?>
    <nav class="tabs-nav" aria-label="<?= e(t('learner.stage_pick')) ?>"><?php foreach ($stages as $st): ?>
      <a href="/learn/studymate?level=<?= e($level) ?>&amp;stage=<?= e($st) ?>"<?= $st === $stage ? ' aria-current="page"' : '' ?>><?= e(sm_stage_label($st)) ?><?= $st === $myStage ? ' · ' . e(t('learner.stage_yours')) : '' ?></a><?php endforeach; ?>
      <a href="/learn/studymate?level=<?= e($level) ?>&amp;stage=all"<?= $stage === null ? ' aria-current="page"' : '' ?>><?= e(t('learner.stage_whole')) ?></a></nav>
    <?php if ($stage !== null): ?><p class="muted"><?= e(t('learner.stage_all_subjects', ['stage' => sm_stage_label($stage)])) ?></p><?php endif; ?>
    <?php endif; ?>
    <?php if ($plan['tier'] === 'free'): ?><p class="alert alert--warning"><?= e(t('learner.free_note')) ?></p><?php endif; ?>
    <div class="grid grid--3">
      <?php foreach (sm_subjects($level) as $s): $c = sm_subject($level, $s['code']); $progress = $profile && $c ? sm_progress($profile['id'], $level, $s['code']) : []; $pct = $c ? sm_subject_pct($c, $progress) : 0;
        if ($stage !== null && $c !== null):
          $group = sm_topics_by_stage($c)[$stage] ?? [];
          $done = 0;
          foreach ($group as $tp) {
              $done += ($progress[$tp['code']]['mastered_at'] ?? null) !== null ? 1 : 0;
          } ?>
        <div class="subject-card">
          <span class="chips"><span class="chip chip--win"><?= e(sm_stage_label($stage)) ?></span><span class="chip"><?= e(t('learner.topics_n', ['n' => count($group)])) ?></span></span>
          <h3><a href="<?= e(sm_url('subject', $level, $s['code'])) ?>#stage-<?= e($stage) ?>"><?= e($s['name']) ?></a></h3>
          <ul class="muted"><?php foreach ($group as $tp): ?><li><?= e($tp['title']) ?></li><?php endforeach; ?></ul>
          <small><?= e(t('learner.stage_mastered', ['done' => $done, 'n' => count($group)])) ?></small>
          <?php if ($s['status'] === 'full'): ?><a class="btn btn--secondary btn--sm" href="/learn/studymate/diagnostic?level=<?= e(rawurlencode($level)) ?>&amp;subject=<?= e(rawurlencode($s['code'])) ?>&amp;stage=<?= e($stage) ?>"><?= e(t('learner.stage_gap_check')) ?><span class="visually-hidden"> · <?= e($s['name']) ?></span></a><?php endif; ?>
        </div>
        <?php else: ?>
        <a class="subject-card" href="<?= e(sm_url('subject', $level, $s['code'])) ?>">
          <span class="chips"><span class="chip <?= $s['status'] === 'full' ? 'chip--win' : 'chip--draw' ?>"><?= e(t('learner.status_' . $s['status'])) ?></span><span class="chip"><?= e(t('learner.topics_n', ['n' => $s['topics']])) ?></span></span>
          <h3><?= e($s['name']) ?></h3><p class="muted"><?= e($s['summary']) ?></p>
          <?php if ($s['exams']): ?><small class="muted"><?= e(t('learner.exams', ['list' => implode(', ', $s['exams'])])) ?></small><?php endif; ?>
          <?php if ($s['status'] === 'full'): ?><?= svg_progress($pct, t('learner.progress_label', ['pct' => $pct])) ?><small><?= e(t('learner.progress_label', ['pct' => $pct])) ?></small><?php endif; ?>
        </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div></section>
<?php });
