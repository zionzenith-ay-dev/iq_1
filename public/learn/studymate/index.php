<?php
/** IQSkool — learner StudyMate subjects by level (/learn/studymate?level=): status, topics, mastery. Roles: learner · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate', function (array $user): void {
    $profile = current_learner_profile();
    $mine = sm_level_for_band($profile['band'] ?? null);
    $levels = curriculum_levels();
    $level = in_array($_GET['level'] ?? '', array_column($levels, 'code'), true) ? (string) $_GET['level'] : $mine;
    $plan = learner_plan($profile['id'] ?? null); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.sm_title')) ?></h2><p class="muted"><?= e(t('learner.sm_lead')) ?></p>
    <nav class="tabs-nav" aria-label="<?= e(t('learner.levels')) ?>"><?php foreach ($levels as $l): ?>
      <a href="/learn/studymate?level=<?= e($l['code']) ?>"<?= $l['code'] === $level ? ' aria-current="page"' : '' ?>><?= e($l['name']) ?><?= $l['code'] === $mine ? ' · ' . e(t('learner.your_level')) : '' ?></a><?php endforeach; ?></nav>
    <?php if ($plan['tier'] === 'free'): ?><p class="alert alert--warning"><?= e(t('learner.free_note')) ?></p><?php endif; ?>
    <div class="grid grid--3">
      <?php foreach (sm_subjects($level) as $s): $c = sm_subject($level, $s['code']); $pct = $profile && $c ? sm_subject_pct($c, sm_progress($profile['id'], $level, $s['code'])) : 0; ?>
        <a class="subject-card" href="<?= e(sm_url('subject', $level, $s['code'])) ?>">
          <span class="chips"><span class="chip <?= $s['status'] === 'full' ? 'chip--win' : 'chip--draw' ?>"><?= e(t('learner.status_' . $s['status'])) ?></span><span class="chip"><?= e(t('learner.topics_n', ['n' => $s['topics']])) ?></span></span>
          <h3><?= e($s['name']) ?></h3><p class="muted"><?= e($s['summary']) ?></p>
          <?php if ($s['exams']): ?><small class="muted"><?= e(t('learner.exams', ['list' => implode(', ', $s['exams'])])) ?></small><?php endif; ?>
          <?php if ($s['status'] === 'full'): ?><?= svg_progress($pct, t('learner.progress_label', ['pct' => $pct])) ?><small><?= e(t('learner.progress_label', ['pct' => $pct])) ?></small><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div></section>
<?php });
