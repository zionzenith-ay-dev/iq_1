<?php
/**
 * IQSkool — Resources (/teach/resources?q=&level=&kind=&ws=&plan=): printable worksheets from every lesson topic and lesson
 * plans other educators shared; search and filter; teachers can assign a worksheet's topic to a class.
 * Roles: teacher, tutor · Step 2.4 · Spec: includes/ednet_resources_functions.php en_resource_library()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/resources', function (array $user): void {
    $back = '<p class="eyebrow no-print"><a href="/teach/resources">' . e(t('teach.ws_back')) . '</a></p>';
    if (isset($_GET['plan'])) {
        $plan = en_lesson_plan_view($user['id'], (string) $_GET['plan']);
        echo '<section class="panel">' . $back;
        $plan ? view('partials/lesson-plan-view', ['plan' => $plan, 'author' => $plan['author']]) : print('<p class="alert alert--warning">' . e(t('teach.lp_missing')) . '</p>');
        echo '</section>';
        return;
    }
    if (isset($_GET['ws'])) {
        $ws = en_worksheet((string) $_GET['ws']);
        if ($ws === null) {
            echo '<section class="panel">' . $back . '<p class="alert alert--warning">' . e(t('teach.lp_missing')) . '</p></section>';
            return;
        }
        $t = $ws['topic'];
        $classes = in_array('teacher', $user['roles'], true) ? classes_for($user['id']) : []; ?>
  <section class="panel worksheet"><?= $back ?>
    <p class="eyebrow"><?= e($ws['subject']['title']) ?></p><h2 class="panel__title"><?= e(t('teach.res_worksheet_title', ['topic' => $t['title']])) ?></h2>
    <p><?= e(t('teach.ws_name')) ?></p>
    <h3><?= e(t('teach.ws_key')) ?></h3><ul><?php foreach ($t['lesson']['key_points'] as $k): ?><li><?= e($k) ?></li><?php endforeach; ?></ul>
    <h3><?= e(t('teach.ws_questions')) ?></h3>
    <ol><?php foreach ($t['practice'] as $q): ?><li><p><?= e($q['q']) ?></p><ol type="a"><?php foreach ($q['options'] as $o): ?><li><?= e($o) ?></li><?php endforeach; ?></ol></li><?php endforeach; ?></ol>
    <div class="page-break"><h3><?= e(t('teach.ws_answers')) ?></h3>
      <ol><?php foreach ($t['practice'] as $q): ?><li><?= e(chr(97 + (int) $q['answer']) . ') ' . $q['options'][$q['answer']]) ?> — <?= e($q['explain']) ?></li><?php endforeach; ?></ol></div>
    <p class="form-actions no-print"><button class="btn btn--secondary btn--sm" type="button" data-print><?= e(t('teach.lp_print')) ?></button></p>
    <?php if ($classes !== []): ?>
      <form class="form form--inline no-print" method="post" action="/handlers/resource-assign"><?= csrf_field() ?><input type="hidden" name="ref" value="<?= e($ws['ref']) ?>">
        <div class="field"><label class="field__label" for="ra-class"><?= e(t('teach.res_assign_class')) ?></label>
          <select class="field__input" id="ra-class" name="class_id"><?php foreach ($classes as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-actions"><button class="btn btn--primary btn--sm" type="submit"><?= e(t('teach.res_assign')) ?></button></div></form>
    <?php endif; ?></section>
<?php
        return;
    }
    $f = ['q' => (string) ($_GET['q'] ?? ''), 'level' => (string) ($_GET['level'] ?? ''), 'kind' => (string) ($_GET['kind'] ?? '')];
    $rows = en_resource_library($f);
    $levels = array_column(curriculum_levels(), 'name', 'code'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.res_title')) ?></h2><p class="muted"><?= e(t('teach.res_lead')) ?></p>
    <form class="form form--inline" method="get" action="/teach/resources" role="search">
      <div class="field"><label class="field__label" for="res-q"><?= e(t('teach.res_search')) ?></label><input class="field__input" id="res-q" name="q" value="<?= e($f['q']) ?>"></div>
      <div class="field"><label class="field__label" for="res-level"><?= e(t('teach.res_level')) ?></label><select class="field__input" id="res-level" name="level"><option value=""><?= e(t('teach.lp_any')) ?></option>
        <?php foreach ($levels as $code => $name): ?><option value="<?= e($code) ?>"<?= $f['level'] === $code ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label class="field__label" for="res-kind"><?= e(t('teach.res_kind')) ?></label><select class="field__input" id="res-kind" name="kind"><option value=""><?= e(t('teach.lp_any')) ?></option>
        <?php foreach (['worksheet', 'lesson_plan'] as $k): ?><option value="<?= e($k) ?>"<?= $f['kind'] === $k ? ' selected' : '' ?>><?= e(t('teach.res_kind_' . $k)) ?></option><?php endforeach; ?></select></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('teach.res_filter')) ?></button></div></form>
    <p><small class="muted"><?= e(t('teach.res_count', ['n' => count($rows)])) ?></small></p>
    <?php if ($rows === []): ?><p><?= e(t('teach.res_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($rows as $r): ?>
      <li class="row-card"><span><strong><?= e($r['title']) ?></strong><br><small class="muted"><?= e(t('teach.res_kind_' . $r['kind'])) ?><?= $r['class_level'] ? ' · ' . e($levels[$r['class_level']] ?? $r['class_level']) : '' ?> · <?= e(t('teach.res_by', ['name' => $r['author']])) ?><?= isset($r['questions']) ? ' · ' . e(t('teach.res_questions', ['n' => $r['questions']])) : '' ?></small></span>
        <a class="btn btn--secondary btn--sm" href="/teach/resources?<?= $r['kind'] === 'worksheet' ? 'ws=' . e(rawurlencode($r['ref'])) : 'plan=' . e(rawurlencode($r['ref'])) ?>"><?= e(t('teach.res_open')) ?></a></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
<?php });
