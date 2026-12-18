<?php
/** Evidence, goals and observations for an appraisal (with add forms when $editable). Vars: $a, $editable, $courses (slug => title) */
declare(strict_types=1);
$evidence = appraisal_evidence($a['id']);
$goals = appraisal_goals($a['id']);
$observations = appraisal_observations($a['id']);
$indicators = ['' => '—'];
foreach (appraisal_indicator_codes($a['framework']) as $c) { $indicators[$c] = $c; }
?>
<section class="panel">
  <h2 class="panel__title"><?= icon('folder') ?> <?= e(t('appraisal.evidence')) ?></h2>
  <p class="muted"><?= e(t('appraisal.evidence_lead')) ?></p>
  <?php if ($evidence === []): ?><p class="muted"><?= e(t('appraisal.no_evidence')) ?></p><?php endif; ?>
  <ul class="list-plain"><?php foreach ($evidence as $ev): ?>
    <li class="row-card"><span><strong><?= e($ev['title']) ?></strong> <span class="chip"><?= e(t('appraisal.evidence_kinds.' . $ev['kind'])) ?></span><?= $ev['indicator_code'] ? ' <span class="chip">' . e($ev['indicator_code']) . '</span>' : '' ?><br>
      <small class="muted"><?= preg_match('#^https?://#', $ev['ref']) ? '<a href="' . e($ev['ref']) . '" rel="noopener noreferrer" target="_blank">' . e($ev['ref']) . '</a>' : e($ev['ref']) ?> · <?= e($ev['added_by_name']) ?></small></span></li>
  <?php endforeach; ?></ul>
  <?php if ($editable): ?>
    <form class="form inline-form" method="post" action="/handlers/appraisal-evidence-add"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($a['id']) ?>">
      <?php view('partials/field', ['name' => 'kind', 'label' => t('appraisal.kind'), 'type' => 'select', 'options' => t_list('appraisal.evidence_kinds'), 'errors' => [], 'old' => []]); ?>
      <?php view('partials/field', ['name' => 'title', 'label' => t('appraisal.ev_title'), 'errors' => [], 'old' => [], 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'ref', 'label' => t('appraisal.ev_ref'), 'errors' => [], 'old' => [], 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'indicator', 'label' => t('appraisal.indicator'), 'type' => 'select', 'options' => $indicators, 'errors' => [], 'old' => []]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('appraisal.add_evidence')) ?></button></form>
  <?php endif; ?>
</section>
<section class="panel">
  <h2 class="panel__title"><?= icon('target') ?> <?= e(t('appraisal.goals')) ?></h2>
  <p class="muted"><?= e(t('appraisal.goals_lead')) ?></p>
  <?php if ($goals === []): ?><p class="muted"><?= e(t('appraisal.no_goals')) ?></p><?php endif; ?>
  <ul class="list-plain"><?php foreach ($goals as $g): ?>
    <li class="row-card"><span><strong><?= e($g['title']) ?></strong><?= $g['success_measure'] ? '<br><small class="muted">' . e($g['success_measure']) . '</small>' : '' ?>
      <?php foreach ($g['courses'] as $slug): ?><br><a href="/courses/course?slug=<?= e($slug) ?>"><?= icon('award') ?> <?= e($courses[$slug] ?? $slug) ?></a><?php endforeach; ?></span>
      <span><span class="chip"><?= e(t('appraisal.goal_statuses.' . $g['status'])) ?></span><?= $g['due_on'] ? ' <small class="muted">' . e(format_date($g['due_on'])) . '</small>' : '' ?></span></li>
  <?php endforeach; ?></ul>
  <?php if ($editable): ?>
    <form class="form inline-form" method="post" action="/handlers/appraisal-goal-add"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($a['id']) ?>">
      <?php view('partials/field', ['name' => 'title', 'label' => t('appraisal.goal_title'), 'errors' => [], 'old' => [], 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'success_measure', 'label' => t('appraisal.goal_measure'), 'errors' => [], 'old' => []]); ?>
      <?php view('partials/field', ['name' => 'due_on', 'label' => t('appraisal.goal_due'), 'type' => 'date', 'errors' => [], 'old' => []]); ?>
      <?php view('partials/field', ['name' => 'course', 'label' => t('appraisal.goal_course'), 'type' => 'select', 'options' => ['' => '—'] + $courses, 'errors' => [], 'old' => []]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('appraisal.add_goal')) ?></button></form>
  <?php endif; ?>
</section>
<?php if ($a['cycle_kind'] === 'school'): ?>
<section class="panel">
  <h2 class="panel__title"><?= icon('eye') ?> <?= e(t('appraisal.observations')) ?></h2>
  <?php if ($observations === []): ?><p class="muted"><?= e(t('appraisal.no_observations')) ?></p><?php endif; ?>
  <?php foreach ($observations as $o): ?>
    <article class="row-card row-card--block">
      <p><strong><?= e(format_date($o['observed_at'])) ?></strong><?= $o['class_ref'] ? ' · ' . e($o['class_ref']) : '' ?> · <?= e($o['observer_name']) ?></p>
      <p class="chips"><?php foreach ($o['scores'] as $code => $v): ?><span class="chip"><?= e("$code: $v") ?></span> <?php endforeach; ?></p>
      <?php if ($o['strengths']): ?><p><strong><?= e(t('appraisal.strengths')) ?>:</strong> <?= nl2br(e($o['strengths'])) ?></p><?php endif; ?>
      <?php if ($o['next_steps']): ?><p><strong><?= e(t('appraisal.next_steps')) ?>:</strong> <?= nl2br(e($o['next_steps'])) ?></p><?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>
<?php endif; ?>
