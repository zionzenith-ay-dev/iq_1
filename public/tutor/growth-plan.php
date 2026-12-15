<?php
/**
 * IQSkool — growth plan (/tutor/growth-plan?sub=): the mentor's working plan for one mentee (PL-071). Strength
 * discovery across eight domains (scored 1–5 with evidence), interests and hopes, focus areas (academic, skills, talent,
 * career choices, course and field selection, study habits, character, wellbeing), then goals, the training needed,
 * opportunities to aim for and milestones, each with an area, a due date and a status. Families and the learner read it.
 * Roles: tutor · Step 4.x · docs/billing.md §9f
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/growth-plan', function (array $user): void {
    $sub = (string) ($_GET['sub'] ?? '');
    $plan = $sub !== '' ? dev_plan_for_tutor($user, $sub) : null;
    if ($plan === null) {
        view('partials/empty-state', ['text' => t('mentoring.err_not_found'), 'url' => '/tutor/mentoring#mentees', 'label' => t('mentoring.mentees')]);
        return;
    }
    $items = dev_plan_items($plan['id']);
    $areas = array_map(fn ($a) => $a['title'], t_list('mentoring.areas'));
    $scores = ['' => '—'] + array_map(fn ($l) => $l, t_list('mentoring.score_labels'));
    $topics = t_list('mentoring.areas'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mentoring.plan_for', ['name' => (string) $plan['learner_name']])) ?></h2>
    <p class="muted"><?= e($plan['programme']) ?> · <?= e(t('mentoring.audiences.' . $plan['audience'])) ?> · <?= e(t('mentoring.plan_statuses.' . $plan['status'])) ?></p>
    <p><?= e(t('mentoring.plan_lead')) ?></p>
    <p><a href="/tutor/mentoring#mentees"><?= e(t('mentoring.mentees')) ?></a></p></section>

  <section class="panel" id="profile"><h2 class="panel__title"><?= e(t('mentoring.discovery')) ?></h2><p class="muted"><?= e(t('mentoring.discovery_hint')) ?></p>
    <form class="form" method="post" action="/handlers/dev-plan"><?= csrf_field() ?><input type="hidden" name="action" value="profile"><input type="hidden" name="sub" value="<?= e($plan['subscription_id']) ?>">
      <div class="grid grid--2">
        <?php foreach (MENTORING_STRENGTHS as $k): $cur = (string) ($plan['strengths'][$k] ?? ''); ?>
        <div class="field"><label for="st-<?= e($k) ?>"><?= e(t('mentoring.strengths.' . $k . '.title')) ?> <small class="muted">— <?= e(t('mentoring.strengths.' . $k . '.text')) ?></small></label>
          <select id="st-<?= e($k) ?>" name="strength[<?= e($k) ?>]"><?php foreach ($scores as $v => $l): ?><option value="<?= e((string) $v) ?>"<?= (string) $v === $cur ? ' selected' : '' ?>><?= e($v === '' ? $l : $v . ' · ' . $l) ?></option><?php endforeach; ?></select></div>
        <?php endforeach; ?></div>
      <?php
        view('partials/field', ['name' => 'strengths_note', 'label' => t('mentoring.evidence'), 'type' => 'textarea', 'errors' => [], 'old' => $plan]);
        view('partials/field', ['name' => 'interests', 'label' => t('mentoring.interests'), 'errors' => [], 'old' => $plan]);
        view('partials/field', ['name' => 'aspirations', 'label' => t('mentoring.aspirations'), 'errors' => [], 'old' => $plan]);
      ?>
      <fieldset class="field"><legend><?= e(t('mentoring.focus_areas')) ?></legend>
        <?php foreach ($areas as $k => $label): ?><label class="check"><input type="checkbox" name="focus_areas[]" value="<?= e($k) ?>"<?= in_array($k, $plan['focus_areas'], true) ? ' checked' : '' ?>> <?= e($label) ?></label><?php endforeach; ?></fieldset>
      <?php view('partials/field', ['name' => 'status', 'label' => t('mentoring.plan_status'), 'type' => 'select', 'options' => t_list('mentoring.plan_statuses'), 'errors' => [], 'old' => $plan]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('mentoring.save_profile')) ?></button></form></section>

  <?php if ($plan['focus_areas'] !== []): ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mentoring.areas_title')) ?></h2>
    <div class="grid grid--2"><?php foreach ($plan['focus_areas'] as $a): ?>
      <div><h3><?= e($topics[$a]['title']) ?></h3><p class="muted"><?= e($topics[$a]['text']) ?></p><ul><?php foreach ($topics[$a]['topics'] as $tp): ?><li><?= e($tp) ?></li><?php endforeach; ?></ul></div>
    <?php endforeach; ?></div></section>
  <?php endif; ?>

  <section class="panel" id="add"><h2 class="panel__title"><?= e(t('mentoring.add_item')) ?></h2>
    <ul class="list-plain"><?php foreach (t_list('mentoring.kind_hints') as $k => $h): ?><li><small><strong><?= e(t('mentoring.kind_one.' . $k)) ?>:</strong> <?= e($h) ?></small></li><?php endforeach; ?></ul>
    <form class="form" method="post" action="/handlers/dev-plan"><?= csrf_field() ?><input type="hidden" name="action" value="item_add"><input type="hidden" name="sub" value="<?= e($plan['subscription_id']) ?>">
      <div class="grid grid--2"><?php
        view('partials/field', ['name' => 'kind', 'label' => t('mentoring.item_kind'), 'type' => 'select', 'options' => t_list('mentoring.kind_one'), 'errors' => [], 'old' => []]);
        view('partials/field', ['name' => 'area', 'label' => t('mentoring.item_area'), 'type' => 'select', 'options' => $areas, 'errors' => [], 'old' => ['area' => $plan['focus_areas'][0] ?? '']]);
      ?></div><?php
        view('partials/field', ['name' => 'title', 'label' => t('mentoring.item_title'), 'errors' => [], 'old' => [], 'required' => true]);
        view('partials/field', ['name' => 'detail', 'label' => t('mentoring.item_detail'), 'type' => 'textarea', 'errors' => [], 'old' => []]);
      ?><div class="grid grid--2"><?php
        view('partials/field', ['name' => 'provider', 'label' => t('mentoring.item_provider'), 'errors' => [], 'old' => []]);
        view('partials/field', ['name' => 'due_on', 'label' => t('mentoring.item_due'), 'type' => 'date', 'errors' => [], 'old' => []]);
      ?></div>
      <button class="btn btn--primary" type="submit"><?= e(t('mentoring.add_item')) ?></button></form></section>

  <?php view('partials/dev-plan', ['plan' => $plan, 'items' => $items, 'itemActions' => function (array $it): void { ?>
    <form class="inline-form" method="post" action="/handlers/dev-plan"><?= csrf_field() ?><input type="hidden" name="action" value="item_status"><input type="hidden" name="id" value="<?= e($it['id']) ?>"><input type="hidden" name="sub" value="<?= e((string) ($_GET['sub'] ?? '')) ?>">
      <label class="visually-hidden" for="is-<?= e($it['id']) ?>"><?= e(t('mentoring.mark')) ?></label>
      <select id="is-<?= e($it['id']) ?>" name="status"><?php foreach (t_list('mentoring.item_statuses') as $sk => $sl): ?><option value="<?= e($sk) ?>"<?= $sk === $it['status'] ? ' selected' : '' ?>><?= e($sl) ?></option><?php endforeach; ?></select>
      <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('mentoring.mark')) ?></button></form>
  <?php }]); ?>
<?php });
