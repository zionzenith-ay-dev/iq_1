<?php
/**
 * IQSkool — course catalogue (/courses?audience=&q=&show=&sort=): EdNet short courses for educators, parents, school leaders,
 * children's homes, special-needs carers and managers, with my progress and CPD hours. PL-075: a premium layout — "Continue
 * learning" with progress bars, audience tabs with counts, search / show / sort, course cards with an audience band,
 * hours, lessons, certificate, price or progress, and the courses still being written grouped at the end.
 * Roles: parent, teacher, tutor, school · Step 2.4 · content/ednet/cpd/
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/courses', function (array $user): void {
    $audience = in_array($_GET['audience'] ?? '', CPD_AUDIENCES, true) ? (string) $_GET['audience'] : 'all';
    $q = trim((string) ($_GET['q'] ?? ''));
    $show = in_array($_GET['show'] ?? '', ['mine', 'available', 'done'], true) ? (string) $_GET['show'] : 'all';
    $sort = in_array($_GET['sort'] ?? '', ['title', 'hours', 'price'], true) ? (string) $_GET['sort'] : 'featured';
    $mine = cpd_enrollments_for($user['id']);
    $catalog = cpd_catalog();
    $price = [];
    foreach ($catalog as $c) {
        $p = $c['status'] === 'published' ? billing_price('course.' . $c['slug'], 3) : null;
        $price[$c['slug']] = $p ? (int) $p['amount_minor'] : null;
    }
    $counts = ['all' => count($catalog)];
    foreach ($catalog as $c) {
        $counts[$c['audience']] = ($counts[$c['audience']] ?? 0) + 1;
    }
    $courses = array_values(array_filter($catalog, function (array $c) use ($audience, $q, $show, $mine): bool {
        $e = $mine[$c['slug']] ?? null;
        return ($audience === 'all' || $c['audience'] === $audience)
            && ($q === '' || str_contains(mb_strtolower($c['title'] . ' ' . $c['summary']), mb_strtolower($q)))
            && match ($show) { 'mine' => $e !== null && $e['status'] !== 'completed', 'done' => $e !== null && $e['status'] === 'completed', 'available' => $e === null && $c['status'] === 'published', default => true };
    }));
    usort($courses, match ($sort) {
        'title' => fn ($a, $b) => strcasecmp($a['title'], $b['title']),
        'hours' => fn ($a, $b) => [$a['status'] !== 'published', $a['hours']] <=> [$b['status'] !== 'published', $b['hours']],
        'price' => fn ($a, $b) => ($price[$a['slug']] ?? PHP_INT_MAX) <=> ($price[$b['slug']] ?? PHP_INT_MAX),
        default => fn ($a, $b) => [$a['status'] !== 'published', $a['sort']] <=> [$b['status'] !== 'published', $b['sort']],
    });
    $live = array_values(array_filter($courses, fn ($c) => $c['status'] === 'published'));
    $soon = array_values(array_filter($courses, fn ($c) => $c['status'] !== 'published'));
    $going = array_values(array_filter($catalog, fn ($c) => isset($mine[$c['slug']]) && $mine[$c['slug']]['status'] !== 'completed'));
    $icons = ['educators' => 'award', 'parents' => 'heart', 'school_leaders' => 'building', 'childrens_homes' => 'home', 'special_needs' => 'users', 'management' => 'trend'];
    $done = count(array_filter($mine, fn ($e) => $e['status'] === 'completed'));
    $base = ['audience' => $audience === 'all' ? '' : $audience, 'q' => $q, 'show' => $show === 'all' ? '' : $show, 'sort' => $sort === 'featured' ? '' : $sort];
    $url = function (array $over) use ($base): string {
        $qs = http_build_query(array_filter(array_merge($base, $over), 'strlen'));
        return '/courses' . ($qs !== '' ? '?' . $qs : '');
    }; ?>
  <section class="panel panel--hero">
    <div><h2 class="panel__title"><?= e(t('cpd.title')) ?></h2><p class="muted"><?= e(t('cpd.lead')) ?></p></div>
    <div class="stats stats--small hero-stats">
      <div class="stat"><p class="stat__label"><?= e(t('cpd.my_courses')) ?></p><p class="stat__value"><?= e(count($mine)) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('cpd.completed')) ?></p><p class="stat__value"><?= e($done) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('cpd.my_hours')) ?></p><p class="stat__value"><?= e(rtrim(rtrim(number_format(cpd_hours($user['id']), 1), '0'), '.')) ?></p></div>
    </div>
  </section>
  <?php if ($going !== []): ?>
  <section class="panel course-continue" aria-labelledby="h-continue"><h2 class="panel__title" id="h-continue"><?= icon('play') ?> <?= e(t('cpd.continue_title')) ?></h2>
    <ul class="course-continue__list">
      <?php foreach (array_slice($going, 0, 3) as $c): $pct = (int) $mine[$c['slug']]['progress_pct']; ?>
        <li class="course-continue__item"><span class="course-continue__icon" aria-hidden="true"><?= icon($icons[$c['audience']] ?? 'book') ?></span>
          <span class="course-continue__main"><strong><?= e($c['title']) ?></strong>
            <span class="meter" role="img" aria-label="<?= e(t('cpd.progress', ['n' => $pct])) ?>"><span class="meter__bar" style="width: <?= $pct ?>%"></span></span>
            <small class="muted"><?= e(t('cpd.progress', ['n' => $pct])) ?> · <?= e(t('cpd.modules', ['n' => count($c['modules'])])) ?></small></span>
          <a class="btn btn--primary btn--sm" href="/courses/course?slug=<?= e($c['slug']) ?>"><?= e(t('cpd.continue')) ?><span class="visually-hidden"> · <?= e($c['title']) ?></span></a></li>
      <?php endforeach; ?></ul></section>
  <?php endif; ?>
  <section class="panel" aria-labelledby="h-catalog"><h2 class="panel__title" id="h-catalog"><?= icon('library') ?> <?= e(t('cpd.catalog_title')) ?></h2>
  <nav class="tabs-nav" aria-label="<?= e(t('cpd.title')) ?>">
    <?php foreach (t_list('cpd.audiences') as $key => $label): ?>
      <a href="<?= e($url(['audience' => $key === 'all' ? '' : $key])) ?>"<?= $key === $audience ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span class="tabs-nav__count"><?= e($counts[$key] ?? 0) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <form class="list-toolbar" method="get" action="/courses" role="search">
    <?php if ($audience !== 'all'): ?><input type="hidden" name="audience" value="<?= e($audience) ?>"><?php endif; ?>
    <div class="field field--grow"><label class="field__label" for="cq"><?= e(t('cpd.search')) ?></label><input class="field__input" id="cq" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('cpd.search_hint')) ?>"></div>
    <div class="field"><label class="field__label" for="cshow"><?= e(t('cpd.show')) ?></label><select class="field__input" id="cshow" name="show">
      <?php foreach (['all', 'mine', 'available', 'done'] as $o): ?><option value="<?= e($o) ?>"<?= $o === $show ? ' selected' : '' ?>><?= e(t('cpd.show_' . $o)) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label class="field__label" for="csort"><?= e(t('cpd.sort')) ?></label><select class="field__input" id="csort" name="sort">
      <?php foreach (['featured', 'title', 'hours', 'price'] as $o): ?><option value="<?= e($o) ?>"<?= $o === $sort ? ' selected' : '' ?>><?= e(t('cpd.sort_' . $o)) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn--primary" type="submit"><?= icon('search') ?> <?= e(t('cpd.apply')) ?></button>
    <?php if ($q !== '' || $show !== 'all' || $sort !== 'featured'): ?><a class="btn btn--ghost" href="<?= e($url(['q' => '', 'show' => '', 'sort' => ''])) ?>"><?= e(t('cpd.clear')) ?></a><?php endif; ?>
  </form>
  <p class="list-toolbar__count"><?= e(t('cpd.count', ['n' => count($courses)])) ?></p>
  <?php if ($courses === []): ?><p class="muted"><?= e(t('cpd.none')) ?></p><?php endif; ?>
  <?php foreach (['live' => $live, 'soon' => $soon] as $grp => $list): if ($list === []) { continue; } ?>
    <?php if ($grp === 'soon'): ?><h3 class="data-list__group"><?= icon('clock') ?> <?= e(t('cpd.coming_soon')) ?> <span class="tabs-nav__count"><?= count($list) ?></span></h3><?php endif; ?>
    <ul class="course-grid<?= $grp === 'soon' ? ' course-grid--soon' : '' ?>">
    <?php foreach ($list as $c): $e = $mine[$c['slug']] ?? null; $pct = (int) ($e['progress_pct'] ?? 0); $from = $price[$c['slug']]; ?>
      <li class="course-card2 course-card2--<?= e($c['audience']) ?>">
        <div class="course-card2__band"><span class="course-card2__icon" aria-hidden="true"><?= icon($icons[$c['audience']] ?? 'book') ?></span><span class="course-card2__aud"><?= e(t('cpd.audiences.' . $c['audience'])) ?></span>
          <?php if ($c['status'] !== 'published'): ?><span class="course-card2__flag"><?= e(t('cpd.coming_soon')) ?></span>
          <?php elseif ($e && $e['status'] === 'completed'): ?><span class="course-card2__flag course-card2__flag--done"><?= icon('check') ?> <?= e(t('cpd.completed')) ?></span>
          <?php elseif ($e): ?><span class="course-card2__flag"><?= e(t('cpd.enrolled')) ?></span><?php endif; ?></div>
        <div class="course-card2__body">
          <h4 class="course-card2__title"><a href="/courses/course?slug=<?= e($c['slug']) ?>"><?= e($c['title']) ?></a></h4>
          <p class="course-card2__summary"><?= e($c['summary']) ?></p>
          <ul class="course-card2__meta">
            <li><?= icon('clock') ?> <?= e(t('cpd.hours', ['n' => $c['hours']])) ?></li>
            <?php if ($c['modules']): ?><li><?= icon('layers') ?> <?= e(t('cpd.modules', ['n' => count($c['modules'])])) ?></li><?php endif; ?>
            <li><?= icon('award') ?> <?= e(t('cpd.certificate')) ?></li>
          </ul>
        </div>
        <div class="course-card2__foot">
          <?php if ($e && $e['status'] !== 'completed'): ?><span class="course-card2__progress"><span class="meter" role="img" aria-label="<?= e(t('cpd.progress', ['n' => $pct])) ?>"><span class="meter__bar" style="width: <?= $pct ?>%"></span></span><small><?= e(t('cpd.progress', ['n' => $pct])) ?></small></span>
          <?php elseif ($from !== null && !$e): ?><span class="course-card2__price"><small><?= e(t('cpd.from')) ?></small> <strong><?= money_html($from) ?></strong> <small><?= e(t('cpd.for_3')) ?></small></span>
          <?php else: ?><span></span><?php endif; ?>
          <a class="btn btn--<?= $e && $e['status'] !== 'completed' ? 'primary' : 'secondary' ?> btn--sm" href="/courses/course?slug=<?= e($c['slug']) ?>"><?= e(t($e ? ($e['status'] === 'completed' ? 'cpd.review' : 'cpd.continue') : ($c['status'] === 'published' ? 'cpd.view' : 'cpd.preview'))) ?><span class="visually-hidden"> · <?= e($c['title']) ?></span></a>
        </div>
      </li>
    <?php endforeach; ?></ul>
  <?php endforeach; ?>
  </section>
<?php });
