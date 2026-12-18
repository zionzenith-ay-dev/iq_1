<?php
/**
 * IQSkool — Lesson plans (/teach/lesson-plans?id=&view=&from=): a structured template; start blank or from a StudyMate
 * topic (drafted from the reviewed lesson); edit, print, share in Resources, delete. Roles: teacher, tutor · Step 2.4
 * Spec: includes/ednet_resources_functions.php en_lp_from_topic()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/lesson-plans', function (array $user): void {
    $id = (string) ($_GET['id'] ?? '');
    $plan = $id !== '' ? en_lesson_plan($user['id'], $id) : null;
    if ($id !== '' && $plan === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('teach.lp_missing')) . '</p><a class="btn btn--secondary" href="/teach/lesson-plans">' . e(t('teach.lp_title')) . '</a></section>';
        return;
    }
    if ($plan !== null && isset($_GET['view'])) {
        echo '<section class="panel"><p class="eyebrow no-print"><a href="/teach/lesson-plans">' . e(t('teach.lp_title')) . '</a></p>';
        view('partials/lesson-plan-view', ['plan' => $plan, 'author' => null]);
        echo '</section>';
        return;
    }
    [$errors, $old] = form_state('lesson-plan');
    $draft = null;
    if ($plan === null && isset($_GET['from'])) {
        [$lv, $sj, $tp] = array_pad(explode('/', (string) $_GET['from'], 3), 3, '');
        $draft = en_lp_from_topic($lv, $sj, $tp);
    }
    $editing = $plan !== null || $draft !== null || isset($_GET['new']) || $errors !== [];
    if (!$editing) {
        $plans = en_lesson_plans_for($user['id']);
        $topics = class_assignable()['studymate']; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.lp_title')) ?></h2><p class="muted"><?= e(t('teach.lp_lead')) ?></p>
    <form class="form form--inline" method="get" action="/teach/lesson-plans">
      <div class="field"><label class="field__label" for="lp-from"><?= e(t('teach.lp_from_topic')) ?></label>
        <select class="field__input" id="lp-from" name="from"><?php foreach ($topics as $ref => $label): ?><option value="<?= e($ref) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('teach.lp_start')) ?></button>
        <a class="btn btn--secondary" href="/teach/lesson-plans?new=1"><?= e(t('teach.lp_blank')) ?></a></div></form>
    <p class="muted"><small><?= e(t('teach.lp_ai_note')) ?></small></p></section>
  <section class="panel" aria-labelledby="lp-mine"><h2 class="panel__title" id="lp-mine"><?= e(t('teach.lp_title')) ?></h2>
    <?php if ($plans === []): ?><p class="muted"><?= e(t('teach.lp_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($plans as $p): ?>
      <li class="row-card"><span><strong><?= e($p['topic']) ?></strong><br><small class="muted"><?= e(t('examprep.minutes', ['n' => $p['minutes']])) ?> · <?= e(format_date(substr((string) $p['updated_at'], 0, 10))) ?><?= $p['shared'] ? ' · ' . e(t('teach.lp_shared')) : '' ?></small></span>
        <span class="chips"><a class="btn btn--secondary btn--sm" href="/teach/lesson-plans?id=<?= e($p['id']) ?>&amp;view=1"><?= e(t('teach.lp_view')) ?></a>
          <a class="btn btn--primary btn--sm" href="/teach/lesson-plans?id=<?= e($p['id']) ?>"><?= e(t('teach.lp_edit')) ?></a></span></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
<?php
        return;
    }
    $v = $old !== [] ? $old : ($plan !== null ? ['topic' => $plan['topic'], 'minutes' => $plan['minutes'], 'class_level' => $plan['class_level'], 'subject' => $plan['subject']] + $plan['body']
        : ($draft !== null ? ['topic' => $draft['topic'], 'minutes' => $draft['minutes'], 'class_level' => $draft['class_level'], 'subject' => $draft['subject'], 'source' => $draft['source']] + $draft['body'] : ['minutes' => 40]));
    $levels = ['' => t('teach.lp_any')] + array_column(curriculum_levels(), 'name', 'code'); ?>
  <section class="panel"><p class="eyebrow"><a href="/teach/lesson-plans"><?= e(t('teach.lp_title')) ?></a></p>
    <h2 class="panel__title"><?= e($plan ? $plan['topic'] : t('teach.lp_new')) ?></h2>
    <?php if ($draft): ?><p class="alert alert--success" role="status"><?= e(t('teach.lp_drafted')) ?></p><?php endif; ?>
    <form class="form" method="post" action="/handlers/lesson-plan-save"><?= csrf_field() ?>
      <?php if ($plan): ?><input type="hidden" name="id" value="<?= e($plan['id']) ?>"><?php endif; ?>
      <?php if (!empty($v['source'])): ?><input type="hidden" name="source" value="<?= e($v['source']) ?>"><?php endif; ?>
      <?php view('partials/field', ['name' => 'topic', 'label' => t('teach.lp_topic'), 'errors' => $errors, 'old' => $v, 'required' => true]); ?>
      <div class="grid grid--3">
        <?php view('partials/field', ['name' => 'minutes', 'label' => t('teach.lp_minutes'), 'type' => 'number', 'errors' => $errors, 'old' => $v]); ?>
        <?php view('partials/field', ['name' => 'class_level', 'label' => t('teach.lp_level'), 'type' => 'select', 'errors' => $errors, 'old' => $v, 'options' => $levels]); ?>
        <?php view('partials/field', ['name' => 'subject', 'label' => t('teach.lp_subject'), 'errors' => $errors, 'old' => $v]); ?>
      </div>
      <?php foreach (EN_LP_SECTIONS as $sec): ?><?php view('partials/field', ['name' => $sec, 'label' => t('teach.lp_' . $sec), 'type' => 'textarea', 'errors' => $errors, 'old' => $v, 'required' => $sec === 'objectives']); ?><?php endforeach; ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit" name="action" value="save"><?= e(t('teach.lp_save')) ?></button>
        <?php if ($plan): ?>
          <button class="btn btn--secondary" type="submit" name="action" value="<?= $plan['shared'] ? 'unshare' : 'share' ?>"><?= e(t($plan['shared'] ? 'teach.lp_unshare' : 'teach.lp_share')) ?></button>
          <a class="btn btn--ghost" href="/teach/lesson-plans?id=<?= e($plan['id']) ?>&amp;view=1"><?= e(t('teach.lp_view')) ?></a>
          <button class="btn btn--ghost" type="submit" name="action" value="delete" formnovalidate data-confirm="<?= e(t('teach.lp_delete_confirm')) ?>"><?= e(t('teach.lp_delete')) ?></button>
        <?php endif; ?></div>
    </form></section>
<?php });
