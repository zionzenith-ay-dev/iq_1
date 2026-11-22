<?php
/**
 * IQSkool — one resource (/teach/resource?key=worksheet:<ref>|plan:<id>|res:<id>): what it is, open or print it, add it to
 * a collection. /teach/resource?contribute=1 shares your own worksheet, notes, scheme of work, rubric or question set
 * (reviewed before others see it; CC BY 4.0). Roles: teacher · Step 2.4 · includes/ednet_workspace_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/resource', function (array $user): void {
    $back = '<p class="eyebrow no-print"><a href="/teach/resources">' . e(t('teach.ws_back')) . '</a></p>';
    if (isset($_GET['contribute'])) {
        [$errors, $old] = form_state('resource-contribute');
        $kinds = [];
        foreach (WS_CONTRIB_KINDS as $k) {
            $kinds[$k] = t('teach.rc_kind_' . $k);
        }
        $levels = ['' => t('teach.lp_any')] + array_intersect_key(array_column(curriculum_levels(), 'name', 'code'), array_flip(CONNECT_LEVELS));
        $mine = ws_my_contributions($user['id']); ?>
  <section class="panel"><?= $back ?><h2 class="panel__title"><?= e(t('teach.rc_title')) ?></h2><p class="muted"><?= e(t('teach.rc_lead')) ?></p>
    <form class="form" method="post" action="/handlers/resource-contribute" novalidate><?= csrf_field() ?>
      <?php view('partials/field', ['name' => 'title', 'label' => t('teach.rc_name'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <div class="grid grid--3">
        <?php view('partials/field', ['name' => 'kind', 'label' => t('teach.res_kind'), 'type' => 'select', 'options' => $kinds, 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'class_level', 'label' => t('teach.lp_level'), 'type' => 'select', 'options' => $levels, 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'subject', 'label' => t('teach.rc_subject'), 'errors' => $errors, 'old' => $old]); ?>
      </div>
      <?php view('partials/field', ['name' => 'summary', 'label' => t('teach.rc_summary'), 'errors' => $errors, 'old' => $old]); ?>
      <?php view('partials/field', ['name' => 'body', 'label' => t('teach.rc_body'), 'type' => 'textarea', 'errors' => $errors, 'old' => $old, 'required' => true, 'hint' => t('teach.rc_body_hint')]); ?>
      <?php view('partials/form-field', ['name' => 'licence', 'label' => t('teach.rc_licence'), 'type' => 'checkbox', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('teach.rc_submit')) ?></button></p>
    </form></section>
  <section class="panel" aria-labelledby="rc-mine"><h2 class="panel__title" id="rc-mine"><?= e(t('teach.rc_mine')) ?></h2>
    <?php if ($mine === []): ?><p class="muted"><?= e(t('teach.rc_none')) ?></p><?php else: ?><ul class="list-plain"><?php foreach ($mine as $r): ?>
      <li class="row-card"><span><strong><?= e($r['title']) ?></strong><br><small class="muted"><?= e(t('teach.rc_kind_' . $r['kind'])) ?> · <?= e(t('teach.rc_status_' . $r['status'])) ?></small></span>
        <a class="btn btn--secondary btn--sm" href="/teach/resource?key=res:<?= e($r['id']) ?>"><?= e(t('teach.res_open')) ?></a></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
<?php
        return;
    }
    $key = (string) ($_GET['key'] ?? '');
    $res = ws_resource($user, $key);
    if ($res === null) {
        echo '<section class="panel">' . $back . '<p class="alert alert--warning">' . e(t('teach.lp_missing')) . '</p></section>';
        return;
    }
    $collections = ws_collections($user['id']); ?>
  <section class="panel"><?= $back ?>
    <p class="eyebrow"><?= e(t('teach.res_kind_' . ($res['type'] === 'res' ? 'contrib' : ($res['type'] === 'plan' ? 'lesson_plan' : 'worksheet')))) ?><?= $res['subject'] ? ' · ' . e((string) $res['subject']) : '' ?></p>
    <h2 class="panel__title"><?= e($res['title']) ?></h2>
    <?php if ($res['summary'] !== ''): ?><p class="lead"><?= e($res['summary']) ?></p><?php endif; ?>
    <p class="muted"><?= e(t('teach.res_by', ['name' => $res['author'] ?: 'IQSkool'])) ?></p>
    <?php if ($res['type'] === 'worksheet'): ?>
      <p><?= e(t('teach.res_questions', ['n' => count($res['worksheet']['topic']['practice'])])) ?></p>
      <p class="form-actions"><a class="btn btn--primary" href="/teach/resources?ws=<?= e(rawurlencode($res['ref'])) ?>"><?= e(t('teach.res_print_open')) ?></a>
        <a class="btn btn--secondary" href="/teach/ai/worksheet?level=<?= e($res['worksheet']['level']) ?>&amp;subject=<?= e($res['worksheet']['subject']['subject']) ?>"><?= e(t('teach.aw_title')) ?></a></p>
    <?php elseif ($res['type'] === 'plan'): ?>
      <?php view('partials/lesson-plan-view', ['plan' => $res['plan'], 'author' => $res['author']]); ?>
    <?php else: ?>
      <?php if ($res['status'] !== 'published'): ?><p class="alert alert--info" role="status"><?= e(t('teach.rc_status_' . $res['status'])) ?></p><?php endif; ?>
      <div class="prose resource-body"><?php foreach (preg_split('/\R{2,}/', $res['body']) ?: [] as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?></div>
      <p class="muted"><small><?= e(t('teach.rc_licence_note')) ?></small></p>
      <p class="form-actions no-print"><button class="btn btn--secondary btn--sm" type="button" data-print><?= e(t('teach.lp_print')) ?></button></p>
    <?php endif; ?>
  </section>
  <section class="panel no-print" aria-labelledby="res-col"><h2 class="panel__title" id="res-col"><?= e(t('teach.col_add')) ?></h2>
    <?php if ($collections !== []): ?>
    <form class="form form--inline" method="post" action="/handlers/collection-save"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="key" value="<?= e($key) ?>">
      <input type="hidden" name="return" value="/teach/resource?key=<?= e(rawurlencode($key)) ?>">
      <div class="field"><label for="col-id"><?= e(t('teach.col_choose')) ?></label>
        <select id="col-id" name="id"><?php foreach ($collections as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['name']) ?><?= in_array($key, $c['items'], true) ? ' ✓' : '' ?></option><?php endforeach; ?></select></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('teach.col_add_submit')) ?></button></div></form>
    <?php endif; ?>
    <form class="form form--inline" method="post" action="/handlers/collection-save"><?= csrf_field() ?><input type="hidden" name="action" value="create"><input type="hidden" name="key" value="<?= e($key) ?>">
      <input type="hidden" name="return" value="/teach/resource?key=<?= e(rawurlencode($key)) ?>">
      <div class="field"><label for="col-name"><?= e(t('teach.col_new')) ?></label><input id="col-name" name="name" maxlength="120" required></div>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('teach.col_create')) ?></button></div></form>
  </section>
<?php });
