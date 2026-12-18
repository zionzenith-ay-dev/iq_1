<?php
/**
 * IQSkool — StudyMate subject (/learn/studymate/subject?level=&subject=): outcomes, topics with status and next step.
 * Lessons start from the subject diary (PL-071): term by term, week by week, with a revision week and a test week per term.
 * Elementary topics are grouped by class group (Primary 1–2, 3–4, 5–6) with progress and a gap check for each group.
 * Roles: learner · Step 1.2
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/subject', function (array $user): void {
    $profile = current_learner_profile();
    $level = (string) ($_GET['level'] ?? '');
    $s = sm_subject($level, (string) ($_GET['subject'] ?? ''));
    if ($s === null || !sm_level_open($profile, $level)) {   // PL-075: only the learner's own class category
        echo '<section class="panel"><p class="alert alert--' . ($s === null ? 'warning">' . e(t('learner.topic_missing')) : 'info">' . e(t('learner.level_locked', ['level' => curriculum_level($level)['name'] ?? $level])))
            . '</p><a class="btn btn--secondary" href="/learn/studymate">' . e(t('learner.all_subjects')) . '</a></section>';
        return;
    }
    $progress = $profile ? sm_progress($profile['id'], $level, $s['subject']) : [];
    $quiz = $profile ? sm_quiz_results((string) $profile['id'], $level, $s['subject']) : [];
    $pct = sm_subject_pct($s, $progress);
    $next = sm_next_step($s, $progress, $profile);
    $isPaid = learner_has_tier($profile['id'] ?? null, 'pro');
    $upgrade = learner_upgrade_url($user, $profile, 'pro');
    $levelRow = curriculum_level($level);
    $stages = sm_stages($level);
    $dStage = $stages === [] ? null : (sm_stage_param($level, (string) ($_GET['stage'] ?? '')) ?? sm_stage_for($profile, $level) ?? $stages[0]);
    $diary = sm_diary($s, $dStage);
    $diaryNext = sm_diary_next($s, $diary, $progress, $profile);
    $base = sm_url('subject', $level, $s['subject']); ?>
  <section class="panel panel--hero">
    <div><p class="eyebrow"><a href="/learn/studymate?level=<?= e($level) ?>"><?= e($levelRow['name'] ?? $level) ?></a> · <?= e(t('learner.status_' . $s['status'])) ?></p>
      <h2 class="panel__title"><?= e($s['title']) ?></h2><p class="muted"><?= e($s['summary']) ?></p>
      <?php if ($s['exams']): ?><p><small class="muted"><?= e(t('learner.exams', ['list' => implode(', ', $s['exams'])])) ?></small></p><?php endif; ?></div>
    <?php if ($s['status'] === 'full'): ?><div class="hero-stats"><?= svg_progress($pct, t('learner.progress_label', ['pct' => $pct])) ?>
      <p><strong><?= e(t('learner.mastered_n', ['n' => count(array_filter($progress, fn ($p) => $p['mastered_at'] !== null)), 'total' => count($s['topics'])])) ?></strong></p>
      <?php if ($next): ?><a class="btn btn--primary" href="<?= e(sm_url($next['action'], $level, $s['subject'], $next['topic']['code'])) ?>"><?= e(t($next['action'] === 'lesson' ? 'learner.continue_lesson' : 'learner.continue_practice', ['topic' => $next['topic']['title']])) ?></a><?php endif; ?></div><?php endif; ?>
  </section>
  <?php if (!$isPaid): ?><p class="alert alert--info"><?= e(t('learner.free_note')) ?> <a href="<?= e($upgrade) ?>"><?= e(t('learner.upgrade')) ?></a></p><?php endif; ?>
  <section class="panel diary" id="diary"><h2 class="panel__title"><?= icon('calendar') ?> <?= e(t('learner.diary_title')) ?></h2>
    <p class="muted"><?= e(t('learner.diary_lead')) ?> <?= e(t('learner.diary_order_note')) ?></p>
    <?php if ($stages !== []): ?><nav class="diary__stages" aria-label="<?= e(t('learner.diary_stages')) ?>"><?php foreach ($stages as $st): ?>
      <a class="chip<?= $st === $dStage ? ' chip--pro' : '' ?>" href="<?= e($base . '&stage=' . $st . '#diary') ?>"<?= $st === $dStage ? ' aria-current="true"' : '' ?>><?= e(sm_stage_label($st)) ?></a> <?php endforeach; ?></nav><?php endif; ?>
    <div class="diary__terms">
    <?php foreach ($diary as $term => $weeks): if ($weeks === []) { continue; } ?>
      <div class="diary__term"><h3><?= e(t('learner.diary_term', ['n' => $term])) ?></h3>
        <ol class="list-plain">
        <?php foreach ($weeks as $w): ?>
          <?php if ($w['kind'] === 'topic'): $state = sm_diary_state($s, $w, $progress, $profile, $diaryNext); $tp = $w['topic']; ?>
          <li class="diary-week diary-week--<?= e($state) ?>"><span class="diary-week__no"><?= e(t('learner.diary_week', ['n' => $w['week']])) ?></span>
            <div class="diary-week__body"><strong><?= e($tp['title']) ?></strong><?php if (!empty($tp['summary'])): ?><br><small class="muted"><?= e(t('learner.diary_objective')) ?>: <?= e($tp['summary']) ?></small><?php endif; ?></div>
            <span class="diary-week__act"><span class="chip chip--<?= e(['done' => 'win', 'next' => 'pro', 'open' => 'free', 'waiting' => 'draw', 'locked' => 'draw', 'soon' => 'draw'][$state]) ?>"><?= in_array($state, ['locked', 'waiting'], true) ? icon('lock') . ' ' : '' ?><?= e(t('learner.diary_state_' . $state)) ?></span>
              <?php if (in_array($state, ['next', 'open', 'done'], true)): ?><a class="btn btn--<?= $state === 'next' ? 'primary' : 'secondary' ?> btn--sm" href="<?= e(sm_url('lesson', $level, $s['subject'], $tp['code'])) ?>"><?= e(t($state === 'done' ? 'learner.diary_revisit' : 'learner.diary_start')) ?></a><?php endif; ?></span></li>
          <?php else: ?>
          <li class="diary-week diary-week--<?= e($w['kind']) ?>"><span class="diary-week__no"><?= e(t('learner.diary_week', ['n' => $w['week']])) ?></span>
            <div class="diary-week__body"><strong><?= e(t('learner.diary_' . $w['kind'])) ?></strong><br><small class="muted"><?= e(t('learner.diary_' . $w['kind'] . '_text')) ?></small></div>
            <span class="diary-week__act"><?php if ($s['status'] === 'full' && $profile && $isPaid): ?><a class="btn btn--ghost btn--sm" href="<?= e($w['kind'] === 'revision' ? '/learn/studymate/review' : '/learn/studymate/diagnostic?level=' . rawurlencode($level) . '&subject=' . rawurlencode($s['subject']) . ($dStage ? '&stage=' . $dStage : '')) ?>"><?= e(t('learner.diary_' . $w['kind'] . '_cta')) ?></a><?php endif; ?></span></li>
          <?php endif; ?>
        <?php endforeach; ?></ol></div>
    <?php endforeach; ?></div></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.outcomes')) ?></h2>
    <ul class="feature-list"><?php foreach ($s['outcomes'] as $o): ?><li class="feature-list__item"><?= icon('check') ?><span><?= e($o) ?></span></li><?php endforeach; ?></ul>
    <?php if (!empty($s['note'])): ?><div class="callout"><h3><?= e(t('learner.outline_note')) ?></h3><p><?= e($s['note']) ?></p></div><?php endif; ?>
  </section>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.topics')) ?></h2>
    <?php $mine = sm_stage_for($profile, $level);
    foreach (sm_topics_by_stage($s) as $stage => $group): $stage = (string) $stage;
      if ($stage !== ''): $m = count(array_filter($group, fn ($tp) => ($progress[$tp['code']]['mastered_at'] ?? null) !== null)); ?>
      <div class="stage-head" id="stage-<?= e($stage) ?>"><h3><?= e(sm_stage_label($stage)) ?><?= $stage === $mine ? ' · ' . e(t('learner.stage_yours')) : '' ?></h3>
        <small class="muted"><?= e(t('learner.mastered_n', ['n' => $m, 'total' => count($group)])) ?></small>
        <?php if ($s['status'] === 'full' && $isPaid): ?><a class="btn btn--secondary btn--sm" href="/learn/studymate/diagnostic?level=<?= e(rawurlencode($level)) ?>&amp;subject=<?= e(rawurlencode($s['subject'])) ?>&amp;stage=<?= e($stage) ?>"><?= e(t('learner.stage_gap_check')) ?></a><?php endif; ?></div>
      <?php endif; ?>
    <ol class="list-plain" start="<?= e(array_key_first($group) + 1) ?>">
    <?php foreach ($group as $i => $tp): $p = $progress[$tp['code']] ?? null; $has = sm_topic_has_content($tp); $open = sm_can_open($profile, $i, $s); $inOrder = sm_order_ok($s, $i, $progress); ?>
      <li class="topic-row"><span class="topic-row__num<?= $p && $p['mastered_at'] ? ' is-met' : '' ?>"><?= $p && $p['mastered_at'] ? icon('check') : e($i + 1) ?></span>
        <div class="topic-row__body"><div><h3><?= e($tp['title']) ?></h3>
          <?php if (!empty($tp['summary'])): ?><small class="muted"><?= e($tp['summary']) ?><?= !empty($tp['minutes']) ? ' · ' . e(t('learner.topic_desc_minutes', ['n' => $tp['minutes']])) : '' ?></small><?php endif; ?></div>
          <div class="topic-row__actions">
          <?php if (!$has): ?><span class="chip chip--draw"><?= e(t('learner.topic_soon')) ?></span>
          <?php elseif (!$open): ?><span class="chip chip--pro"><?= icon('lock') ?> <?= e(t('learner.locked')) ?></span>
          <?php elseif (!$inOrder): ?><span class="chip chip--draw"><?= icon('lock') ?> <?= e(t('learner.diary_state_waiting')) ?></span>
          <?php else: ?>
            <span class="chip<?= $p && $p['mastered_at'] ? ' chip--win' : '' ?>"><?= e($p === null ? t('learner.topic_new') : ($p['mastered_at'] ? t('learner.topic_mastered') : ($p['best_pct'] !== null ? t('learner.topic_best', ['pct' => $p['best_pct']]) : t('learner.topic_read')))) ?></span>
            <a class="btn btn--secondary btn--sm" href="<?= e(sm_url('lesson', $level, $s['subject'], $tp['code'])) ?>"><?= e(t('learner.open_lesson')) ?></a>
            <a class="btn btn--primary btn--sm" href="<?= e(sm_url('practice', $level, $s['subject'], $tp['code'])) ?>"><?= e(t('learner.open_practice')) ?></a>
            <?php if (sm_topic_has_quiz($tp)): $qz = $quiz[$tp['code']] ?? null; ?><a class="btn btn--secondary btn--sm" href="<?= e(sm_url('quiz', $level, $s['subject'], $tp['code'])) ?>"><?= e($qz === null ? t('learner.open_quiz') : ($qz['passed_at'] ? t('learner.quiz_done') : t('learner.quiz_best', ['pct' => $qz['best_pct']]))) ?></a><?php endif; ?>
          <?php endif; ?></div></div></li>
    <?php endforeach; ?></ol>
    <?php endforeach; ?>
  </section>
  <?php view('partials/plan-includes', ['tier' => 'pro', 'kind' => 'subject', 'upgrade' => $upgrade, 'included' => $isPaid, 'coming' => $s['coming_later'] ?? []]); ?>
<?php });
