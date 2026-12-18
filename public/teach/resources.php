<?php
/**
 * IQSkool — Resources (/teach/resources?q=&level=&subject=&kind=&sort=&page=&ws=&plan=): printable worksheets from every lesson
 * topic and lesson plans other educators shared; teachers can assign a worksheet's topic to a class. PL-075: the long list
 * is easy to work through — kind tabs with counts, search, level, subject and sort, rows grouped by subject, 30 a page.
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
    $f = ['q' => (string) ($_GET['q'] ?? ''), 'level' => (string) ($_GET['level'] ?? ''), 'kind' => in_array($_GET['kind'] ?? '', ['worksheet', 'lesson_plan'], true) ? (string) $_GET['kind'] : ''];
    $levels = array_column(curriculum_levels(), 'name', 'code');
    // PL-075: a long list made easy to scan — kind tabs with counts, search + level + subject + sort, rows grouped by
    // subject, and pages of RES_PAGE rows.
    $all = en_resource_library(['q' => $f['q'], 'level' => $f['level']]);
    $subjectOf = fn (array $r): string => (string) ($r['subject_name'] ?? '') !== '' ? (string) $r['subject_name'] : ((string) ($r['subject'] ?? '') !== '' ? (string) $r['subject'] : t('teach.res_other'));
    $subjects = array_unique(array_map($subjectOf, $all));
    sort($subjects);
    $subject = in_array($_GET['subject'] ?? '', $subjects, true) ? (string) $_GET['subject'] : '';
    $sort = in_array($_GET['sort'] ?? '', ['title', 'level', 'questions'], true) ? (string) $_GET['sort'] : 'subject';
    $inSubject = array_values(array_filter($all, fn (array $r): bool => $subject === '' || $subjectOf($r) === $subject));
    $counts = ['' => count($inSubject), 'worksheet' => 0, 'lesson_plan' => 0];
    foreach ($inSubject as $r) {
        $counts[$r['kind']] = ($counts[$r['kind']] ?? 0) + 1;
    }
    $rows = array_values(array_filter($inSubject, fn (array $r): bool => $f['kind'] === '' || $r['kind'] === $f['kind']));
    $levelPos = array_flip(array_keys($levels));
    usort($rows, match ($sort) {
        'title' => fn ($a, $b) => strcasecmp($a['title'], $b['title']),
        'level' => fn ($a, $b) => [($levelPos[$a['class_level']] ?? 99), $a['title']] <=> [($levelPos[$b['class_level']] ?? 99), $b['title']],
        'questions' => fn ($a, $b) => ((int) ($b['questions'] ?? 0)) <=> ((int) ($a['questions'] ?? 0)),
        default => fn ($a, $b) => [$subjectOf($a), ($levelPos[$a['class_level']] ?? 99)] <=> [$subjectOf($b), ($levelPos[$b['class_level']] ?? 99)],
    });
    $per = 30;
    $pages = max(1, (int) ceil(count($rows) / $per));
    $page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
    $shown = array_slice($rows, ($page - 1) * $per, $per);
    $base = ['q' => $f['q'], 'level' => $f['level'], 'subject' => $subject, 'kind' => $f['kind'], 'sort' => $sort === 'subject' ? '' : $sort];
    $query = function (array $over) use ($base): string {
        $qs = http_build_query(array_filter(array_merge($base, $over), 'strlen'));
        return '/teach/resources' . ($qs !== '' ? '?' . $qs : '');
    }; ?>
  <section class="panel"><h2 class="panel__title"><?= icon('folder') ?> <?= e(t('teach.res_title')) ?></h2><p class="muted"><?= e(t('teach.res_lead')) ?></p>
    <nav class="tabs-nav" aria-label="<?= e(t('teach.res_kind')) ?>"><?php foreach (['' => 'teach.res_kind_all', 'worksheet' => 'teach.res_kind_worksheet', 'lesson_plan' => 'teach.res_kind_lesson_plan'] as $k => $label): ?>
      <a href="<?= e($query(['kind' => $k, 'page' => ''])) ?>"<?= $f['kind'] === $k ? ' aria-current="page"' : '' ?>><?= e(t($label)) ?> <span class="tabs-nav__count"><?= e(number_format($counts[$k] ?? 0)) ?></span></a><?php endforeach; ?></nav>
    <form class="list-toolbar" method="get" action="/teach/resources" role="search">
      <?php if ($f['kind'] !== ''): ?><input type="hidden" name="kind" value="<?= e($f['kind']) ?>"><?php endif; ?>
      <div class="field field--grow"><label class="field__label" for="res-q"><?= e(t('teach.res_search')) ?></label><input class="field__input" id="res-q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(t('teach.res_search_hint')) ?>"></div>
      <div class="field"><label class="field__label" for="res-level"><?= e(t('teach.res_level')) ?></label><select class="field__input" id="res-level" name="level"><option value=""><?= e(t('teach.lp_any')) ?></option>
        <?php foreach ($levels as $code => $name): ?><option value="<?= e($code) ?>"<?= $f['level'] === $code ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label class="field__label" for="res-subject"><?= e(t('teach.res_subject')) ?></label><select class="field__input" id="res-subject" name="subject"><option value=""><?= e(t('teach.lp_any')) ?></option>
        <?php foreach ($subjects as $sj): ?><option value="<?= e($sj) ?>"<?= $subject === $sj ? ' selected' : '' ?>><?= e($sj) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label class="field__label" for="res-sort"><?= e(t('teach.res_sort')) ?></label><select class="field__input" id="res-sort" name="sort">
        <?php foreach (['subject', 'title', 'level', 'questions'] as $so): ?><option value="<?= e($so) ?>"<?= $sort === $so ? ' selected' : '' ?>><?= e(t('teach.res_sort_' . $so)) ?></option><?php endforeach; ?></select></div>
      <button class="btn btn--primary" type="submit"><?= icon('search') ?> <?= e(t('teach.res_filter')) ?></button>
      <?php if ($f['q'] !== '' || $f['level'] !== '' || $subject !== ''): ?><a class="btn btn--ghost" href="/teach/resources"><?= e(t('teach.res_clear')) ?></a><?php endif; ?>
    </form>
    <p class="list-toolbar__count" aria-live="polite"><?= e(t('teach.res_showing', ['from' => $rows === [] ? 0 : ($page - 1) * $per + 1, 'to' => ($page - 1) * $per + count($shown), 'n' => number_format(count($rows))])) ?></p>
    <?php if ($rows === []): ?><p class="muted"><?= e(t('teach.res_none')) ?></p><?php else:
      $group = null;
      foreach ($shown as $i => $r): $g = $subjectOf($r);
        if ($sort === 'subject' && $g !== $group): if ($group !== null): ?></ul><?php endif; $group = $g; ?>
        <h3 class="data-list__group"><?= icon('book') ?> <?= e($g) ?></h3><ul class="data-list">
        <?php elseif ($i === 0 && $sort !== 'subject'): ?><ul class="data-list"><?php endif; $ws = $r['kind'] === 'worksheet'; ?>
        <li class="data-list__row"><span class="data-list__icon" aria-hidden="true"><?= icon($ws ? 'file' : 'clipboard') ?></span>
          <span class="data-list__main"><strong><?= e($r['title']) ?></strong>
            <span class="data-list__meta"><span class="chip"><?= e(t('teach.res_kind_' . $r['kind'])) ?></span><?= $r['class_level'] ? '<span>' . e($levels[$r['class_level']] ?? $r['class_level']) . '</span>' : '' ?>
              <?= $sort !== 'subject' ? '<span>' . e($g) . '</span>' : '' ?><?= isset($r['questions']) ? '<span>' . e(t('teach.res_questions', ['n' => $r['questions']])) . '</span>' : '' ?><span><?= e(t('teach.res_by', ['name' => $r['author']])) ?></span></span></span>
          <span class="data-list__actions"><a class="btn btn--secondary btn--sm" href="/teach/resources?<?= $ws ? 'ws=' . e(rawurlencode($r['ref'])) : 'plan=' . e(rawurlencode($r['ref'])) ?>"><?= e(t('teach.res_open')) ?><span class="visually-hidden"> · <?= e($r['title']) ?></span></a></span></li>
      <?php endforeach; ?></ul>
      <?php view('partials/pagination', ['page' => $page, 'pages' => $pages, 'url' => $query([]), 'label' => t('teach.res_pages')]); ?>
    <?php endif; ?></section>
<?php });
