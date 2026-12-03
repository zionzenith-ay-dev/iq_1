<?php
/**
 * IQSkool — My roadmaps (/learn/studymate/roadmap): one plan per subject (read the lesson, then master the practice),
 * built from a placement test or from the first topic; steps tick off from topic progress. Roles: learner (Pro) · Step 1.2
 * Spec: docs/ARCHITECTURE.md §8.1 · includes/studymate_functions.php sm_roadmaps()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/roadmap', function (array $user): void {
    $profile = current_learner_profile();
    $maps = $profile ? sm_roadmaps($profile) : [];
    $live = sm_live_subjects();
    $names = array_column(curriculum_levels(), 'name', 'code'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.roadmap_title')) ?></h2><p class="muted"><?= e(t('learner.roadmap_lead')) ?></p>
    <?php if ($maps === []): ?><p><?= e(t('learner.roadmap_none')) ?></p><?php endif; ?>
    <form class="form form--inline" method="post" action="/handlers/studymate-roadmap-create"><?= csrf_field() ?>
      <div class="field"><label class="field__label" for="rm-subject"><?= e(t('learner.roadmap_subject')) ?></label>
        <select class="field__input" id="rm-subject" name="subject" required>
          <?php foreach ($live as $lv => $subjects): ?><optgroup label="<?= e($names[$lv] ?? $lv) ?>">
            <?php foreach ($subjects as $code => $title): ?><option value="<?= e($lv . '/' . $code) ?>"><?= e($title) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
        </select></div>
      <div class="field"><label class="field__label" for="rm-stage"><?= e(t('learner.roadmap_stage')) ?></label>
        <select class="field__input" id="rm-stage" name="stage"><option value=""><?= e(t('learner.stage_whole')) ?></option>
          <?php foreach (SM_STAGES as $lv => $stages): ?><optgroup label="<?= e($names[$lv] ?? $lv) ?>"><?php foreach ($stages as $st): ?><option value="<?= e($st) ?>"><?= e(sm_stage_label($st)) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
        </select><small class="field__hint"><?= e(t('learner.roadmap_stage_hint')) ?></small></div>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('learner.roadmap_make')) ?></button>
        <a class="btn btn--secondary" href="/learn/studymate/diagnostic"><?= e(t('learner.diag_take')) ?></a></div>
    </form></section>
  <?php foreach ($maps as $m): ?>
  <section class="panel" aria-labelledby="rm-<?= e($m['id']) ?>">
    <p class="eyebrow"><?= e($names[$m['level']] ?? $m['level']) ?><?= $m['stage'] ? ' · ' . e(sm_stage_label($m['stage'])) : '' ?> · <?= e(t($m['source'] === 'diagnostic' ? ($m['stage'] ? 'learner.roadmap_from_gap' : 'learner.roadmap_from_diag') : 'learner.roadmap_from_subject')) ?></p>
    <h2 class="panel__title" id="rm-<?= e($m['id']) ?>"><a href="<?= e(sm_url('subject', $m['level'], $m['subject']['subject'])) ?>"><?= e($m['subject']['title']) ?></a></h2>
    <?= svg_progress($m['total'] ? (int) round(100 * $m['done'] / $m['total']) : 0, t('learner.roadmap_progress', ['done' => $m['done'], 'total' => $m['total']])) ?>
    <p><small><?= e(t('learner.roadmap_progress', ['done' => $m['done'], 'total' => $m['total']])) ?></small></p>
    <?php if ($m['next'] === null): ?><p class="alert alert--success" role="status"><?= e(t('learner.roadmap_done_all')) ?></p><?php endif; ?>
    <ol class="list-plain">
      <?php foreach ($m['steps'] as $n => $st): $label = t($st['kind'] === 'lesson' ? 'learner.step_lesson' : 'learner.step_practice', ['topic' => $st['topic']['title']]); ?>
        <li class="topic-row"><span class="topic-row__num<?= in_array($st['state'], ['done', 'skipped'], true) ? ' is-met' : '' ?>"><?= in_array($st['state'], ['done', 'skipped'], true) ? icon('check') : e($n + 1) ?></span>
          <div class="topic-row__body"><div><h3><?= e($label) ?></h3><small class="muted"><?= e(t('learner.topic_desc_minutes', ['n' => $st['topic']['minutes']])) ?></small>
            <?php if ($st['gap']): ?> <span class="chip chip--draw"><?= e(t('learner.gap_from', ['stage' => sm_stage_label($st['topic']['stage'])])) ?></span><?php endif; ?></div>
            <div class="topic-row__actions"><span class="chip<?= $st['state'] === 'done' || $st['state'] === 'skipped' ? ' chip--win' : ($st['state'] === 'next' ? ' chip--pro' : '') ?>"><?= e(t('learner.step_' . $st['state'])) ?></span>
              <?php if ($st['state'] === 'next' || $st['state'] === 'todo'): ?>
                <?php if ($st['open']): ?><a class="btn btn--<?= $st['state'] === 'next' ? 'primary' : 'secondary' ?> btn--sm" href="<?= e($st['url']) ?>"><?= e(t('learner.roadmap_open')) ?></a>
                <?php else: ?><span class="chip chip--draw"><?= e(t('learner.step_locked')) ?></span><?php endif; ?>
              <?php endif; ?></div></div></li>
      <?php endforeach; ?>
    </ol>
  </section>
  <?php endforeach;
});
